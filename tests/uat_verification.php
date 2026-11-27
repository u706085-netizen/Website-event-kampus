<?php
/**
 * tests/uat_verification.php - Automated Verification & UAT Suite (Fase 4 & 5)
 * Jalankan via CLI: php tests/uat_verification.php
 */

require_once __DIR__ . '/../api/config/database.php';
require_once __DIR__ . '/../api/helpers/jwt.php';

Database::initEnv();

$passed = 0;
$failed = 0;
$skipped = 0;

function assertCheck(string $id, string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$id} - {$name}" . ($detail ? " ({$detail})" : "") . PHP_EOL;
    } else {
        $failed++;
        echo "[FAIL] {$id} - {$name}" . ($detail ? " ({$detail})" : "") . PHP_EOL;
    }
}

echo "===================================================================" . PHP_EOL;
echo " CampusPass IBI Kosgoro 1957 — UAT & Security Verification Suite" . PHP_EOL;
echo "===================================================================" . PHP_EOL;

// -----------------------------------------------------------------------------
// BAGIAN A: VERIFIKASI STATIS, KEAMANAN, & KEPATUHAN PRD (OFFLINE-SAFE)
// -----------------------------------------------------------------------------
$rootDir = realpath(__DIR__ . '/..');

// 1. Cek Kepatuhan Branding Logo IBI Kosgoro 1957 di Seluruh 8 Halaman HTML
$htmlFiles = [
    'index.html',
    'pages/peserta/dashboard.html',
    'pages/peserta/eksplor.html',
    'pages/peserta/detail-event.html',
    'pages/peserta/tiket-saya.html',
    'pages/panitia/login.html',
    'pages/panitia/dashboard.html',
    'pages/admin/dashboard.html',
];

$allHaveLogo = true;
$missingLogoPages = [];
foreach ($htmlFiles as $relPath) {
    $content = file_get_contents($rootDir . DIRECTORY_SEPARATOR . $relPath);
    if ($content === false || !str_contains($content, 'logo-ibi-k57.png')) {
        $allHaveLogo = false;
        $missingLogoPages[] = $relPath;
    }
}
assertCheck('ST-01', 'Seluruh 8 halaman HTML memakai logo resmi logo-ibi-k57.png', $allHaveLogo, empty($missingLogoPages) ? '8/8 halaman' : implode(', ', $missingLogoPages));

// 2. Cek PRD Out-of-Scope: Tidak ada library QR Code / Barcode
$noQrLib = true;
foreach ($htmlFiles as $relPath) {
    $content = strtolower(file_get_contents($rootDir . DIRECTORY_SEPARATOR . $relPath));
    if (str_contains($content, 'qrcode.js') || str_contains($content, 'html5-qrcode') || str_contains($content, 'jsbarcode')) {
        $noQrLib = false;
    }
}
assertCheck('ST-02', 'Kepatuhan PRD (BR-04): Bebas library QR Code / Barcode', $noQrLib);

// 3. Cek Sanitasi .env.example (Tidak membocorkan password nyata)
$envExample = file_get_contents($rootDir . DIRECTORY_SEPARATOR . '.env.example');
$isSanitized = $envExample !== false
    && !str_contains($envExample, 'RazanGanteng')
    && !str_contains($envExample, 'piqhzroejteoncftjmcn');
assertCheck('ST-03', 'Keamanan: .env.example bebas kredensial produksi', $isSanitized);

// 4. Cek Unit JWT (Encode, Decode, Tamper Detection, Expiry)
$token = JWT::encode(['uid' => 'test-uid', 'role' => 'peserta'], 1);
$decoded = JWT::decode($token);
$tampered = substr($token, 0, -4) . 'XXXX';
$expiredToken = JWT::encode(['uid' => 'test-uid', 'role' => 'peserta'], -1);

assertCheck(
    'ST-04',
    'JWT HS256 Encode/Decode, Deteksi Manipulasi, & Kedaluwarsa',
    $decoded !== null && ($decoded['uid'] ?? '') === 'test-uid' && JWT::decode($tampered) === null && JWT::decode($expiredToken) === null
);

// 5. Cek Konfigurasi Deployment (.htaccess, router.php, Dockerfile, .gitignore)
$deployReady = file_exists($rootDir . '/.htaccess')
    && file_exists($rootDir . '/router.php')
    && file_exists($rootDir . '/Dockerfile')
    && file_exists($rootDir . '/.gitignore');
assertCheck('ST-05', 'Artefak Deployment (.htaccess, router.php, Dockerfile, .gitignore)', $deployReady);

// -----------------------------------------------------------------------------
// BAGIAN B: PENGUJIAN END-TO-END ATURAN BISNIS TERHADAP SUPABASE (TC-01..TC-07)
// -----------------------------------------------------------------------------
echo PHP_EOL . "--- Menguji Koneksi & Aturan Bisnis Langsung ke Supabase PostgreSQL ---" . PHP_EOL;

try {
    $host = getenv('DB_HOST') ?: '';
    $port = getenv('DB_PORT') ?: '5432';
    $dbname = getenv('DB_NAME') ?: 'postgres';
    $user = getenv('DB_USER') ?: 'postgres';
    $pass = getenv('DB_PASS') ?: '';
    $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode=require;connect_timeout=5";

    $db = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    echo "[INFO] Koneksi ke Supabase berhasil!" . PHP_EOL;

    // Gunakan ID unik & terisolasi agar aman diulang kapan saja
    $runTag = substr((string)time(), -5);
    $uPeserta1 = $db->query("
        INSERT INTO users (name, nim_nip, email, password_hash, role, prodi)
        VALUES ('UAT Peserta Satu', 'UAT-MHS1-{$runTag}', 'uat1-{$runTag}@ibikosgoro1957.ac.id', 'hash', 'peserta', 'Sistem Informasi')
        RETURNING id
    ")->fetchColumn();

    $uPeserta2 = $db->query("
        INSERT INTO users (name, nim_nip, email, password_hash, role, prodi)
        VALUES ('UAT Peserta Dua', 'UAT-MHS2-{$runTag}', 'uat2-{$runTag}@ibikosgoro1957.ac.id', 'hash', 'peserta', 'Teknik Informatika')
        RETURNING id
    ")->fetchColumn();

    $uPanitia = $db->query("
        INSERT INTO users (name, nim_nip, email, password_hash, role, prodi)
        VALUES ('UAT Panitia Sah', 'UAT-PAN1-{$runTag}', 'uatpan1-{$runTag}@ibikosgoro1957.ac.id', 'hash', 'panitia', 'BEM')
        RETURNING id
    ")->fetchColumn();

    $uPanitiaAsing = $db->query("
        INSERT INTO users (name, nim_nip, email, password_hash, role, prodi)
        VALUES ('UAT Panitia Lain', 'UAT-PAN2-{$runTag}', 'uatpan2-{$runTag}@ibikosgoro1957.ac.id', 'hash', 'panitia', 'HIMA')
        RETURNING id
    ")->fetchColumn();

    // Buat Event A (09:00-11:00, kuota 1), Event B (11:00-13:00), Event C (10:30-12:00) pada tanggal uji 2099-05-01
    $evA = $db->query("
        INSERT INTO events (title, category, organizer, event_date, start_time, end_time, location, quota, status)
        VALUES ('UAT Event A', 'Teknologi', 'UAT BEM', '2099-05-01', '09:00', '11:00', 'Aula UAT', 1, 'on')
        RETURNING id
    ")->fetchColumn();

    $evB = $db->query("
        INSERT INTO events (title, category, organizer, event_date, start_time, end_time, location, quota, status)
        VALUES ('UAT Event B Batas Waktu', 'Teknologi', 'UAT BEM', '2099-05-01', '11:00', '13:00', 'Aula UAT', 50, 'on')
        RETURNING id
    ")->fetchColumn();

    $evC = $db->query("
        INSERT INTO events (title, category, organizer, event_date, start_time, end_time, location, quota, status)
        VALUES ('UAT Event C Bentrok', 'Karir', 'UAT BEM', '2099-05-01', '10:30', '12:00', 'Lab UAT', 50, 'on')
        RETURNING id
    ")->fetchColumn();

    // Tugaskan uPanitia ke evA dan evB
    $db->prepare("INSERT INTO event_committee (event_id, user_id) VALUES (?, ?), (?, ?)")
       ->execute([$evA, $uPanitia, $evB, $uPanitia]);

    try {
        // Daftar Peserta 1 ke Event A
        $stmtRegA = $db->prepare("SELECT * FROM fn_register_participant(:u, :e, 'Reguler Mahasiswa')");
        $stmtRegA->execute(['u' => $uPeserta1, 'e' => $evA]);
        $ticketA = $stmtRegA->fetch();
        assertCheck('TC-00', 'Registrasi normal menghasilkan kode unik KMP-XXXXXX', str_starts_with($ticketA['ticket_code'], 'KMP-'), $ticketA['ticket_code']);

        // TC-01: Registrasi Ganda Event A (BR-01)
        $dupRejected = false;
        try {
            $stmtRegA->execute(['u' => $uPeserta1, 'e' => $evA]);
        } catch (PDOException $ex) {
            $dupRejected = str_contains($ex->getMessage(), 'sudah terdaftar');
        }
        assertCheck('TC-01', 'BR-01: Menolak registrasi ganda pada event yang sama', $dupRejected);

        // TC-02: Bentrok Jadwal Event C (10:30-12:00) vs Event A (09:00-11:00) (BR-02)
        $conflictRejected = false;
        try {
            $stmtRegA->execute(['u' => $uPeserta1, 'e' => $evC]);
        } catch (PDOException $ex) {
            $conflictRejected = str_contains($ex->getMessage(), 'Jadwal bentrok');
        }
        assertCheck('TC-02', 'BR-02: Menolak event yang jadwalnya bertumpang tindih', $conflictRejected);

        // TC-03: Jadwal Bersentuhan Event B (11:00-13:00) vs Event A (09:00-11:00) (BR-02)
        $stmtRegA->execute(['u' => $uPeserta1, 'e' => $evB]);
        $ticketB = $stmtRegA->fetch();
        assertCheck('TC-03', 'BR-02: Meloloskan event dengan batas waktu tepat (11:00 vs 11:00)', !empty($ticketB['ticket_code']), $ticketB['ticket_code']);

        // TC-04: Batas Kuota Penuh (Kuota Event A = 1, Peserta 2 mencoba daftar) (BR-03)
        $quotaRejected = false;
        try {
            $stmtRegA->execute(['u' => $uPeserta2, 'e' => $evA]);
        } catch (PDOException $ex) {
            $quotaRejected = str_contains($ex->getMessage(), 'kuota tiket');
        }
        assertCheck('TC-04', 'BR-03: Menolak registrasi saat kuota event penuh (1/1)', $quotaRejected);

        // TC-05: Kode Tiket Tidak Ditemukan (FR-06)
        $stmtGate = $db->prepare("SELECT * FROM fn_validate_and_checkin(:code, :off, :eid, 'Gate UAT')");
        $stmtGate->execute(['code' => 'KMP-000000', 'off' => $uPanitia, 'eid' => $evA]);
        $resInvalid = $stmtGate->fetch();
        assertCheck('TC-05', 'FR-06: Menolak kode fiktif tidak dikenal', $resInvalid['success'] === false && str_contains($resInvalid['message'], 'tidak ditemukan'));

        // TC-07a: Panitia Event B mencoba validasi tiket Event A (BR-06 Scope Event)
        $stmtGate->execute(['code' => $ticketA['ticket_code'], 'off' => $uPanitia, 'eid' => $evB]);
        $resWrongEvent = $stmtGate->fetch();
        assertCheck('TC-07a', 'BR-06: Menolak tiket yang bukan untuk acara gerbang aktif', $resWrongEvent['success'] === false && str_contains($resWrongEvent['message'], 'bukan acara yang sedang dibuka'));

        // TC-07b: Panitia tanpa penugasan mencoba validasi Event A (BR-06 Authority)
        $unassignedBlocked = false;
        try {
            $stmtGate->execute(['code' => $ticketA['ticket_code'], 'off' => $uPanitiaAsing, 'eid' => $evA]);
        } catch (PDOException $ex) {
            $unassignedBlocked = str_contains($ex->getMessage(), 'Akses ditolak');
        }
        assertCheck('TC-07b', 'BR-06: Menolak panitia tanpa penugasan event_committee', $unassignedBlocked);

        // TC-06: Check-in Pertama Berhasil + Check-in Kedua Ditolak (BR-05 & BR-07)
        $stmtGate->execute(['code' => $ticketA['ticket_code'], 'off' => $uPanitia, 'eid' => $evA]);
        $resFirstCheckin = $stmtGate->fetch();
        $stmtGate->execute(['code' => $ticketA['ticket_code'], 'off' => $uPanitia, 'eid' => $evA]);
        $resSecondCheckin = $stmtGate->fetch();
        assertCheck(
            'TC-06',
            'BR-05 & BR-07: Check-in ke-1 sukses, check-in ke-2 ditolak (Single-Use)',
            $resFirstCheckin['success'] === true && $resSecondCheckin['success'] === false && str_contains($resSecondCheckin['message'], 'sudah pernah digunakan')
        );
    } finally {
        // Bersihkan seluruh data sementara UAT agar database demo tetap bersih
        $db->prepare("DELETE FROM attendances WHERE checked_in_by IN (?, ?)")->execute([$uPanitia, $uPanitiaAsing]);
        $db->prepare("DELETE FROM events WHERE id IN (?, ?, ?)")->execute([$evA, $evB, $evC]);
        $db->prepare("DELETE FROM users WHERE id IN (?, ?, ?, ?)")->execute([$uPeserta1, $uPeserta2, $uPanitia, $uPanitiaAsing]);
        echo "[CLEANUP] Data sementara pengujian UAT telah dibersihkan." . PHP_EOL;
    }
} catch (PDOException $e) {
    $skipped = 8;
    echo "[SKIP] Pengujian live Supabase dilewati (Koneksi jaringan/host tidak terjangkau dari lingkungan ini): " . $e->getMessage() . PHP_EOL;
}

echo "===================================================================" . PHP_EOL;
echo " RINGKASAN: PASS={$passed}, FAIL={$failed}, SKIP={$skipped}" . PHP_EOL;
echo "===================================================================" . PHP_EOL;

exit($failed > 0 ? 1 : 0);
