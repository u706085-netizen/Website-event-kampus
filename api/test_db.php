<?php
// api/test_db.php - Skrip Pengecekan Koneksi Database Supabase (PostgreSQL)

header('Content-Type: text/html; charset=UTF-8');
require_once __DIR__ . '/config/database.php';
Database::initEnv();

if (getenv('APP_ENV') === 'production' && getenv('APP_DEBUG') !== 'true') {
    http_response_code(403);
    echo "Diagnostik database dinonaktifkan pada mode produksi.";
    exit;
}

echo "<!DOCTYPE html><html><head><title>Tes Koneksi Supabase</title>";
echo "<style>body{font-family:sans-serif;padding:30px;background:#f8fafc;color:#0f172a;}";
echo ".card{background:#fff;padding:24px;border-radius:12px;border:1px solid #e2e8f0;max-width:600px;margin:auto;}";
echo ".badge{display:inline-block;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:bold;}";
echo ".success{background:#ecfdf5;color:#047857;} .error{background:#fef2f2;color:#b91c1c;}";
echo "pre{background:#f1f5f9;padding:12px;border-radius:8px;font-size:13px;overflow-x:auto;}";
echo "</style></head><body><div class='card'>";

echo "<h2>🛠️ Pengecekan Koneksi Supabase (PHP PDO)</h2>";

// 1. Cek Ekstensi PDO PGSQL
if (!extension_loaded('pdo_pgsql')) {
    echo "<p><span class='badge error'>✕ GAGAL</span> Ekstensi <code>pdo_pgsql</code> belum aktif di PHP Anda.</p>";
    echo "<p><strong>Solusi:</strong> Buka file <code>php.ini</code>, cari baris <code>;extension=pdo_pgsql</code>, lalu hapus tanda titik koma (<code>;</code>) dan restart web server (Apache/PHP).</p>";
    echo "</div></body></html>";
    exit;
} else {
    echo "<p><span class='badge success'>✓ OK</span> Ekstensi <code>pdo_pgsql</code> aktif di PHP.</p>";
}

// 2. Cek File .env
$envFile = __DIR__ . '/../.env';
if (!file_exists($envFile)) {
    echo "<p><span class='badge error'>✕ GAGAL</span> File <code>.env</code> belum ditemukan di root folder.</p>";
    echo "<p><strong>Solusi:</strong> Salin file <code>.env.example</code> menjadi <code>.env</code> lalu isi kredensial Supabase Anda.</p>";
    echo "</div></body></html>";
    exit;
} else {
    echo "<p><span class='badge success'>✓ OK</span> File <code>.env</code> ditemukan.</p>";
}

// 3. Coba Koneksi ke Supabase
try {
    $db = Database::getConnection();
    echo "<p><span class='badge success'>✓ BERHASIL</span> Terhubung ke database Supabase!</p>";

    // Hitung tabel yang ada
    $stmt = $db->query("
        SELECT table_name 
        FROM information_schema.tables 
        WHERE table_schema = 'public' 
        ORDER BY table_name
    ");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo "<p><strong>Tabel yang terdeteksi di Supabase:</strong></p>";
    if (empty($tables)) {
        echo "<p class='error'>Belum ada tabel yang terdeteksi. Pastikan Anda sudah menjalankan script <code>database/supabase_schema.sql</code> di SQL Editor Supabase.</p>";
    } else {
        echo "<ul>";
        foreach ($tables as $t) {
            echo "<li><code>{$t}</code></li>";
        }
        echo "</ul>";
    }

    // Hitung sample data event
    if (in_array('events', $tables)) {
        $evCount = $db->query("SELECT COUNT(*) FROM events")->fetchColumn();
        echo "<p>Total agenda event: <strong>{$evCount} acara</strong>.</p>";
    }

} catch (Exception $e) {
    echo "<p><span class='badge error'>✕ GAGAL KONEKSI</span></p>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<p><strong>Tips Periksa:</strong></p>";
    echo "<ol>";
    echo "<li>Pastikan <code>DB_HOST</code> sudah benar (misal: <code>db.xxxx.supabase.co</code> atau host dari connection pooler).</li>";
    echo "<li>Pastikan <code>DB_PASS</code> adalah kata sandi database saat Anda pertama kali membuat project di Supabase.</li>";
    echo "<li>Jika menggunakan jaringan dengan firewall ketat, coba gunakan port <code>6543</code> (Session Pooler) atau <code>5432</code>.</li>";
    echo "</ol>";
}

echo "</div></body></html>";

