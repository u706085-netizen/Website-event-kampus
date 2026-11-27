<?php
// api/index.php - Unified REST API Gateway for E-Ticketing System

require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/jwt.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/middleware/auth.php';

// Muat konfigurasi environment (.env / OS env), timezone, dan JWT secret sejak awal request
Database::initEnv();

/**
 * Ekstrak pesan aturan bisnis yang bersih dari PDOException PostgreSQL (P0001 / RAISE EXCEPTION).
 */
function extractPgBusinessMessage(PDOException $e): string {
    $msg = $e->getMessage();
    if (preg_match('/ERROR:\s*(.+?)(?:\s*CONTEXT:|$)/s', $msg, $m)) {
        return trim($m[1]);
    }
    return $msg;
}

/**
 * BR-06: Pastikan panitia memiliki penugasan eksplisit di tabel event_committee.
 * Admin diizinkan mengakses seluruh event.
 */
function requireEventCommitteeAccess(PDO $db, array $user, int $eventId): void {
    if ($user['role'] === 'admin') {
        return;
    }
    $stmt = $db->prepare("SELECT 1 FROM event_committee WHERE event_id = :eid AND user_id = :uid LIMIT 1");
    $stmt->execute(['eid' => $eventId, 'uid' => $user['uid']]);
    if (!$stmt->fetchColumn()) {
        sendError("Akses ditolak. Anda tidak memiliki izin penugasan pada event ini (BR-06).", 403);
    }
}

// Parse Path & Method
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Normalisasi URL (mendukung penempatan di root /api atau localhost:8000/api)
$basePath = '/api';
$pos = strpos($requestUri, $basePath);
$path = ($pos !== false) ? substr($requestUri, $pos + strlen($basePath)) : $requestUri;
$path = '/' . trim($path, '/');

// -----------------------------------------------------------------------------
// ROUTE: Health Check
// -----------------------------------------------------------------------------
if ($path === '' || $path === '/' || $path === '/health') {
    sendSuccess("CampusPass IBI Kosgoro 1957 REST API is active", [
        'version' => '1.3.0',
        'database' => 'Supabase (PostgreSQL)',
        'timestamp' => date('c')
    ]);
}

// -----------------------------------------------------------------------------
// ROUTE: POST /api/auth/login
// -----------------------------------------------------------------------------
if ($path === '/auth/login' && $method === 'POST') {
    $body = getRequestBody();
    $identifier = trim($body['email_or_nim'] ?? '');
    $password = trim($body['password'] ?? '');

    if (empty($identifier) || empty($password)) {
        sendError("Email/NIM dan kata sandi wajib diisi.", 400);
    }

    $db = Database::getConnection();
    $stmt = $db->prepare("
        SELECT id, name, nim_nip, email, password_hash, role, prodi, is_active 
        FROM users 
        WHERE email = :id1 OR nim_nip = :id2
        LIMIT 1
    ");
    $stmt->execute(['id1' => $identifier, 'id2' => $identifier]);
    $user = $stmt->fetch();

    if (!$user) {
        sendError("Kredensial tidak valid. Akun dengan Email/NIM '{$identifier}' tidak ditemukan di database.", 401);
    }

    // Cek password hash bcrypt
    $isPasswordValid = password_verify($password, $user['password_hash']);

    // Kompatibilitas seed default: dukung 'password123' dan 'password'
    if (!$isPasswordValid) {
        if ($password === 'password123' && password_verify('password', $user['password_hash'])) {
            $isPasswordValid = true;
            // Otomatis sinkronkan hash di database ke password123
            try {
                $newHash = password_hash('password123', PASSWORD_BCRYPT);
                $db->prepare("UPDATE users SET password_hash = :nh WHERE id = :uid")->execute(['nh' => $newHash, 'uid' => $user['id']]);
            } catch (Exception $e) {}
        } elseif ($password === 'password' && password_verify('password123', $user['password_hash'])) {
            $isPasswordValid = true;
        }
    }

    if (!$isPasswordValid) {
        sendError("Kata sandi salah. Silakan coba gunakan 'password123' atau 'password'.", 401);
    }

    if (!$user['is_active']) {
        sendError("Akun Anda telah dinonaktifkan oleh administrator.", 403);
    }

    $payload = [
        'uid' => $user['id'],
        'name' => $user['name'],
        'role' => $user['role'],
        'nim_nip' => $user['nim_nip'],
        'prodi' => $user['prodi']
    ];
    $token = JWT::encode($payload);

    sendSuccess("Login berhasil", [
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'role' => $user['role'],
            'nim_nip' => $user['nim_nip'],
            'prodi' => $user['prodi']
        ]
    ]);
}

// -----------------------------------------------------------------------------
// ROUTE: POST /api/auth/register
// -----------------------------------------------------------------------------
if ($path === '/auth/register' && $method === 'POST') {
    $body = getRequestBody();
    $name = trim($body['name'] ?? '');
    $nim = trim($body['nim_nip'] ?? '');
    $email = trim($body['email'] ?? '');
    $password = trim($body['password'] ?? '');
    $prodi = trim($body['prodi'] ?? 'Sistem Informasi');

    if (empty($name) || empty($nim) || empty($email) || empty($password)) {
        sendError("Seluruh kolom pendaftaran (Nama, NIM, Email, Kata Sandi) wajib diisi.", 400);
    }

    if (strlen($password) < 8) {
        sendError("Kata sandi minimal 8 karakter.", 400);
    }

    $db = Database::getConnection();
    
    // Cek duplikasi
    $check = $db->prepare("SELECT id FROM users WHERE email = :email OR nim_nip = :nim LIMIT 1");
    $check->execute(['email' => $email, 'nim' => $nim]);
    if ($check->fetch()) {
        sendError("Email atau NIM sudah terdaftar dalam sistem.", 409);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $insert = $db->prepare("
        INSERT INTO users (name, nim_nip, email, password_hash, role, prodi)
        VALUES (:name, :nim, :email, :hash, 'peserta', :prodi)
        RETURNING id, name, nim_nip, email, role, prodi
    ");
    $insert->execute([
        'name' => $name,
        'nim' => $nim,
        'email' => $email,
        'hash' => $hash,
        'prodi' => $prodi
    ]);
    $newUser = $insert->fetch();

    $token = JWT::encode([
        'uid' => $newUser['id'],
        'name' => $newUser['name'],
        'role' => $newUser['role'],
        'nim_nip' => $newUser['nim_nip'],
        'prodi' => $newUser['prodi']
    ]);

    sendSuccess("Akun mahasiswa berhasil didaftarkan.", [
        'token' => $token,
        'user' => $newUser
    ], 201);
}

// -----------------------------------------------------------------------------
// ROUTE: GET /api/events (Daftar Event Aktif Publik / Peserta)
// -----------------------------------------------------------------------------
if ($path === '/events' && $method === 'GET') {
    $category = $_GET['category'] ?? '';
    $q = trim($_GET['q'] ?? '');

    $db = Database::getConnection();
    $sql = "
        SELECT 
            id, title, category, organizer, event_date, 
            TO_CHAR(start_time, 'HH24:MI') as start_time,
            TO_CHAR(end_time, 'HH24:MI') as end_time,
            location, quota, registered_count,
            (quota - registered_count) as remaining_seats,
            skk_points, banner_url, description, status
        FROM events 
        WHERE status = 'on'
    ";
    $params = [];

    if (!empty($category) && $category !== 'ALL') {
        $sql .= " AND category = :category";
        $params['category'] = $category;
    }

    if (!empty($q)) {
        $sql .= " AND (LOWER(title) LIKE :q OR LOWER(organizer) LIKE :q OR LOWER(location) LIKE :q)";
        $params['q'] = '%' . strtolower($q) . '%';
    }

    $sql .= " ORDER BY event_date ASC, start_time ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll();

    sendSuccess("Daftar event aktif", $events);
}

// -----------------------------------------------------------------------------
// ROUTE: POST /api/events (Buat / Ajukan Event Baru)
// -----------------------------------------------------------------------------
if ($path === '/events' && $method === 'POST') {
    $user = requireRole(['panitia', 'admin']);
    $body = getRequestBody();

    $title = trim($body['title'] ?? '');
    $category = trim($body['category'] ?? 'Teknologi');
    $organizer = trim($body['organizer'] ?? 'BEM IBI Kosgoro 1957');
    $date = trim($body['event_date'] ?? '');
    $start = trim($body['start_time'] ?? '');
    $end = trim($body['end_time'] ?? '');
    $location = trim($body['location'] ?? '');
    $quota = (int)($body['quota'] ?? 100);
    $skk = trim($body['skk_points'] ?? '+2 Poin SKK');
    $desc = trim($body['description'] ?? '');
    $banner = trim($body['banner_url'] ?? 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&q=80&w=900');

    if (empty($title) || empty($date) || empty($start) || empty($end) || empty($location) || $quota <= 0) {
        sendError("Seluruh kolom wajib diisi dengan benar.", 400);
    }

    // Admin langsung 'on', Panitia berstatus 'pending'
    $initialStatus = ($user['role'] === 'admin') ? 'on' : 'pending';

    $db = Database::getConnection();
    $stmt = $db->prepare("
        INSERT INTO events (title, category, organizer, event_date, start_time, end_time, location, quota, skk_points, banner_url, description, status, created_by)
        VALUES (:title, :cat, :org, :edate, :start, :end, :loc, :quota, :skk, :banner, :desc, :status, :created_by)
        RETURNING id, title, status, quota
    ");
    $stmt->execute([
        'title' => $title,
        'cat' => $category,
        'org' => $organizer,
        'edate' => $date,
        'start' => $start,
        'end' => $end,
        'loc' => $location,
        'quota' => $quota,
        'skk' => $skk,
        'banner' => $banner,
        'desc' => $desc,
        'status' => $initialStatus,
        'created_by' => $user['uid']
    ]);
    $newEvent = $stmt->fetch();

    // Jika pembuatnya panitia, otomatis masukkan ke event_committee
    if ($user['role'] === 'panitia') {
        $cStmt = $db->prepare("INSERT INTO event_committee (event_id, user_id) VALUES (:eid, :uid) ON CONFLICT DO NOTHING");
        $cStmt->execute(['eid' => $newEvent['id'], 'uid' => $user['uid']]);
    }

    sendSuccess("Event berhasil diajukan (Status: {$initialStatus})", $newEvent, 201);
}

// -----------------------------------------------------------------------------
// ROUTE: PATCH /api/events/{id}/status (Ubah Status Event: PENDING -> ON / Tutup OFF)
// -----------------------------------------------------------------------------
if (preg_match('#^/events/(\d+)/status$#', $path, $matches) && $method === 'PATCH') {
    $user = requireRole(['panitia', 'admin']);
    $eventId = (int)$matches[1];
    $body = getRequestBody();
    $newStatus = trim($body['status'] ?? '');

    if (!in_array($newStatus, ['pending', 'on', 'off'], true)) {
        sendError("Status tidak valid. Harus pending, on, atau off.", 400);
    }

    $db = Database::getConnection();
    
    // Panitia hanya boleh mengubah ke OFF untuk event yang ditugaskan kepadanya (BR-06)
    if ($user['role'] === 'panitia') {
        if ($newStatus !== 'off') {
            sendError("Hanya Administrator Kemahasiswaan yang berhak menyetujui atau mengaktifkan event menjadi ON.", 403);
        }
        requireEventCommitteeAccess($db, $user, $eventId);
    }

    $stmt = $db->prepare("UPDATE events SET status = :st, updated_at = NOW() WHERE id = :id RETURNING id, title, status");
    $stmt->execute(['st' => $newStatus, 'id' => $eventId]);
    $res = $stmt->fetch();

    if (!$res) {
        sendError("Event tidak ditemukan.", 404);
    }

    sendSuccess("Status event berhasil diperbarui menjadi {$newStatus}", $res);
}

// -----------------------------------------------------------------------------
// ROUTE: GET /api/events/{id}
// -----------------------------------------------------------------------------
if (preg_match('#^/events/(\d+)$#', $path, $matches) && $method === 'GET') {
    $eventId = (int)$matches[1];
    $db = Database::getConnection();
    $stmt = $db->prepare("
        SELECT 
            id, title, category, organizer, event_date, 
            TO_CHAR(start_time, 'HH24:MI') as start_time,
            TO_CHAR(end_time, 'HH24:MI') as end_time,
            location, quota, registered_count,
            (quota - registered_count) as remaining_seats,
            skk_points, banner_url, description, status
        FROM events 
        WHERE id = :id
    ");
    $stmt->execute(['id' => $eventId]);
    $event = $stmt->fetch();

    if (!$event) {
        sendError("Event tidak ditemukan.", 404);
    }

    sendSuccess("Detail event", $event);
}

// -----------------------------------------------------------------------------
// ROUTE: POST /api/events/{id}/register (BR-01, BR-02, BR-03, BR-04)
// -----------------------------------------------------------------------------
if (preg_match('#^/events/(\d+)/register$#', $path, $matches) && $method === 'POST') {
    $user = requireRole('peserta');
    $eventId = (int)$matches[1];
    $body = getRequestBody();
    $tier = trim($body['category_tier'] ?? 'Reguler Mahasiswa');

    $db = Database::getConnection();

    try {
        // Panggil Stored Function PostgreSQL yang mengeksekusi atomisitas & business rules
        $stmt = $db->prepare("SELECT * FROM fn_register_participant(:uid, :eid, :tier)");
        $stmt->execute([
            'uid' => $user['uid'],
            'eid' => $eventId,
            'tier' => $tier
        ]);
        $result = $stmt->fetch();

        sendSuccess("Tiket berhasil diklaim!", [
            'registration_id' => $result['registration_id'],
            'ticket_id' => $result['ticket_id'],
            'ticket_code' => $result['ticket_code'],
            'event_title' => $result['event_title'],
            'registered_at' => $result['registered_at']
        ], 201);
    } catch (PDOException $e) {
        $msg = extractPgBusinessMessage($e);
        if (str_contains($msg, 'Jadwal bentrok')) {
            sendError($msg, 409);
        } elseif (str_contains($msg, 'kuota tiket')) {
            sendError($msg, 409);
        } elseif (str_contains($msg, 'sudah terdaftar')) {
            sendError($msg, 409);
        } else {
            sendError($msg, 400);
        }
    }
}

// -----------------------------------------------------------------------------
// ROUTE: GET /api/user/tickets (Tiket Saya)
// -----------------------------------------------------------------------------
if ($path === '/user/tickets' && $method === 'GET') {
    $user = requireRole('peserta');
    $db = Database::getConnection();

    $stmt = $db->prepare("
        SELECT 
            t.id AS ticket_id,
            t.ticket_code,
            t.status AS ticket_status,
            e.id AS event_id,
            e.title AS event_title,
            e.organizer,
            e.category,
            e.event_date,
            TO_CHAR(e.start_time, 'HH24:MI') as start_time,
            TO_CHAR(e.end_time, 'HH24:MI') as end_time,
            e.location,
            r.category_tier,
            a.checked_in_at,
            u_officer.name AS checked_in_by
        FROM tickets t
        JOIN registrations r ON t.registration_id = r.id
        JOIN events e ON r.event_id = e.id
        LEFT JOIN attendances a ON t.id = a.ticket_id
        LEFT JOIN users u_officer ON a.checked_in_by = u_officer.id
        WHERE r.user_id = :uid AND t.status != 'cancelled'
        ORDER BY e.event_date DESC, e.start_time DESC
    ");
    $stmt->execute(['uid' => $user['uid']]);
    $tickets = $stmt->fetchAll();

    sendSuccess("Daftar tiket saya", $tickets);
}

// -----------------------------------------------------------------------------
// ROUTE: POST /api/tickets/{id}/cancel (Pembatalan Tiket oleh Peserta)
// -----------------------------------------------------------------------------
if (preg_match('#^/tickets/(\d+)/cancel$#', $path, $matches) && $method === 'POST') {
    $user = requireRole('peserta');
    $ticketId = (int)$matches[1];
    $db = Database::getConnection();

    // Pastikan tiket milik user dan belum check-in
    $stmt = $db->prepare("
        SELECT t.id, t.status, r.event_id, r.user_id 
        FROM tickets t
        JOIN registrations r ON t.registration_id = r.id
        WHERE t.id = :tid
    ");
    $stmt->execute(['tid' => $ticketId]);
    $t = $stmt->fetch();

    if (!$t || $t['user_id'] !== $user['uid']) {
        sendError("Tiket tidak ditemukan atau bukan milik Anda.", 404);
    }

    if ($t['status'] === 'used') {
        sendError("Tiket yang sudah digunakan check-in tidak dapat dibatalkan.", 409);
    }

    $db->beginTransaction();
    try {
        $db->prepare("UPDATE tickets SET status = 'cancelled', updated_at = NOW() WHERE id = :tid")->execute(['tid' => $ticketId]);
        $db->prepare("UPDATE registrations SET status = 'cancelled', cancelled_at = NOW() WHERE id = (SELECT registration_id FROM tickets WHERE id = :tid)")->execute(['tid' => $ticketId]);
        $db->prepare("UPDATE events SET registered_count = GREATEST(0, registered_count - 1), updated_at = NOW() WHERE id = :eid")->execute(['eid' => $t['event_id']]);
        $db->commit();
        sendSuccess("Pendaftaran tiket berhasil dibatalkan dan kuota dikembalikan.");
    } catch (Exception $e) {
        $db->rollBack();
        sendError("Gagal membatalkan tiket: " . $e->getMessage(), 500);
    }
}

// -----------------------------------------------------------------------------
// ROUTE: GET /api/gate/events (Event yang Ditugaskan ke Panitia - BR-06)
// -----------------------------------------------------------------------------
if ($path === '/gate/events' && $method === 'GET') {
    $user = requireRole(['panitia', 'admin']);
    $db = Database::getConnection();

    if ($user['role'] === 'admin') {
        // Admin dapat melihat seluruh event (Prioritas: ON -> Tanggal terdekat)
        $stmt = $db->query("
            SELECT id, title, category, organizer, event_date, 
                   TO_CHAR(start_time, 'HH24:MI') as start_time,
                   TO_CHAR(end_time, 'HH24:MI') as end_time,
                   location, quota, registered_count, status, banner_url, description
            FROM events 
            ORDER BY CASE WHEN status = 'on' THEN 1 WHEN status = 'pending' THEN 2 ELSE 3 END, event_date ASC, start_time ASC
        ");
    } else {
        // Panitia hanya melihat event yang ditugaskan kepadanya (BR-06)
        $stmt = $db->prepare("
            SELECT e.id, e.title, e.category, e.organizer, e.event_date, 
                   TO_CHAR(e.start_time, 'HH24:MI') as start_time,
                   TO_CHAR(e.end_time, 'HH24:MI') as end_time,
                   e.location, e.quota, e.registered_count, e.status, e.banner_url, e.description
            FROM events e
            JOIN event_committee ec ON e.id = ec.event_id
            WHERE ec.user_id = :uid
            ORDER BY CASE WHEN e.status = 'on' THEN 1 WHEN e.status = 'pending' THEN 2 ELSE 3 END, e.event_date ASC, e.start_time ASC
        ");
        $stmt->execute(['uid' => $user['uid']]);
    }
    $events = $stmt->fetchAll();

    sendSuccess("Daftar event penugasan", $events);
}

// -----------------------------------------------------------------------------
// ROUTE: GET /api/gate/events/{id}/attendances (Log & Manifest Peserta Event)
// -----------------------------------------------------------------------------
if (preg_match('#^/gate/events/(\d+)/attendances$#', $path, $matches) && $method === 'GET') {
    $user = requireRole(['panitia', 'admin']);
    $eventId = (int)$matches[1];
    $db = Database::getConnection();

    // BR-06: Pastikan panitia hanya bisa melihat manifest event penugasannya
    requireEventCommitteeAccess($db, $user, $eventId);

    $stmt = $db->prepare("
        SELECT 
            t.ticket_code,
            u.name as participant_name,
            u.nim_nip as participant_nim,
            u.prodi,
            r.category_tier,
            t.status as ticket_status,
            a.checked_in_at,
            a.gate_name,
            u_officer.name as officer_name
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        JOIN tickets t ON r.id = t.registration_id
        LEFT JOIN attendances a ON t.id = a.ticket_id
        LEFT JOIN users u_officer ON a.checked_in_by = u_officer.id
        WHERE r.event_id = :eid AND r.status = 'confirmed'
        ORDER BY a.checked_in_at DESC NULLS LAST, t.id DESC
    ");
    $stmt->execute(['eid' => $eventId]);
    $list = $stmt->fetchAll();

    sendSuccess("Manifest kehadiran event", $list);
}

// -----------------------------------------------------------------------------
// ROUTE: POST /api/gate/checkin (Validasi Gerbang & Presensi - BR-05, BR-06, BR-07)
// -----------------------------------------------------------------------------
if ($path === '/gate/checkin' && $method === 'POST') {
    $officer = requireRole(['panitia', 'admin']);
    $body = getRequestBody();
    $code = trim($body['ticket_code'] ?? '');
    $eventId = (int)($body['event_id'] ?? 0);
    $gateName = trim($body['gate_name'] ?? 'Gate Utama');

    if (empty($code) || $eventId <= 0) {
        sendError("Kode tiket dan ID event wajib disertakan.", 400);
    }

    $db = Database::getConnection();

    try {
        $stmt = $db->prepare("SELECT * FROM fn_validate_and_checkin(:code, :officer_id, :event_id, :gate)");
        $stmt->execute([
            'code' => $code,
            'officer_id' => $officer['uid'],
            'event_id' => $eventId,
            'gate' => $gateName
        ]);
        $res = $stmt->fetch();

        if (!$res['success']) {
            $targetEventId = null;
            if (!empty($res['event_title'])) {
                $targetStmt = $db->prepare("SELECT id FROM events WHERE title = :t LIMIT 1");
                $targetStmt->execute(['t' => $res['event_title']]);
                $targetEventId = (int)$targetStmt->fetchColumn() ?: null;
            }

            sendError($res['message'], 409, [
                'participant_name' => $res['participant_name'],
                'event_title' => $res['event_title'],
                'target_event_id' => $targetEventId
            ]);
        }

        sendSuccess($res['message'], [
            'ticket_code' => $code,
            'participant_name' => $res['participant_name'],
            'participant_nim' => $res['participant_nim'],
            'event_title' => $res['event_title'],
            'checked_in_time' => $res['checked_in_time']
        ]);
    } catch (PDOException $e) {
        $msg = extractPgBusinessMessage($e);
        $status = str_contains($msg, 'Akses ditolak') ? 403 : 400;
        sendError($msg, $status);
    }
}

// -----------------------------------------------------------------------------
// ROUTE: GET /api/admin/overview (KPI Dashboard Kemahasiswaan)
// -----------------------------------------------------------------------------
if ($path === '/admin/overview' && $method === 'GET') {
    $user = requireRole('admin');
    $db = Database::getConnection();

    $activeEvents = $db->query("SELECT COUNT(*) FROM events WHERE status = 'on'")->fetchColumn();
    $pendingEvents = $db->query("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn();
    $totalRegistrations = $db->query("SELECT COUNT(*) FROM registrations WHERE status = 'confirmed'")->fetchColumn();
    $checkedInTotal = $db->query("SELECT COUNT(*) FROM attendances")->fetchColumn();

    $events = $db->query("
        SELECT id, title, category, organizer, event_date, location, quota, registered_count, status
        FROM events 
        ORDER BY event_date DESC
    ")->fetchAll();

    $recentAttendances = $db->query("
        SELECT a.checked_in_at, a.gate_name, t.ticket_code, u.name as participant_name, e.title as event_title, u_off.name as officer_name
        FROM attendances a
        JOIN tickets t ON a.ticket_id = t.id
        JOIN registrations r ON t.registration_id = r.id
        JOIN users u ON r.user_id = u.id
        JOIN events e ON r.event_id = e.id
        JOIN users u_off ON a.checked_in_by = u_off.id
        ORDER BY a.checked_in_at DESC
        LIMIT 15
    ")->fetchAll();

    sendSuccess("Dashboard overview kemahasiswaan", [
        'kpi' => [
            'active_events' => (int)$activeEvents,
            'pending_events' => (int)$pendingEvents,
            'total_registrations' => (int)$totalRegistrations,
            'checked_in_total' => (int)$checkedInTotal
        ],
        'events' => $events,
        'recent_logs' => $recentAttendances
    ]);
}

// Fallback Route Not Found
sendError("Endpoint '{$path}' dengan method '{$method}' tidak ditemukan.", 404);
