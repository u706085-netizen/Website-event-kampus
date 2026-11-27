<?php
/**
 * router.php - Unified Router untuk PHP Built-in Server (Lokal & Cloud PaaS)
 * Jalankan: php -S 0.0.0.0:8000 router.php
 */

$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$normalizedPath = '/' . ltrim($requestPath, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// 0. Handle CORS preflight (OPTIONS) — harus sebelum semua blok lainnya
if ($method === 'OPTIONS') {
    http_response_code(204);
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Content-Length: 0');
    exit;
}

// 1. Blokir akses publik langsung ke file konfigurasi, database, dokumentasi, & internal
$blockedPrefixes = [
    '/.env',
    '/.git',
    '/.htaccess',
    '/database',
    '/docs',
    '/tests',
    '/api/config',
    '/api/helpers',
    '/api/middleware',
    '/Dockerfile',
    '/.dockerignore',
    '/render.yaml',
    '/router.php',
];

foreach ($blockedPrefixes as $prefix) {
    if (stripos($normalizedPath, $prefix) === 0) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
        exit;
    }
}

if (preg_match('/\.(md|sql|example|log)$/i', $normalizedPath)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => 'Akses ke berkas internal ditolak.']);
    exit;
}

// 2. Endpoint diagnostik (dikendalikan APP_ENV di test_db.php)
if ($normalizedPath === '/api/test_db.php') {
    require __DIR__ . '/api/test_db.php';
    exit;
}

// 3. Teruskan seluruh request /api/* ke REST API Gateway
if ($normalizedPath === '/api' || str_starts_with($normalizedPath, '/api/')) {
    require __DIR__ . '/api/index.php';
    exit;
}

// 4. Default root ke index.html
if ($normalizedPath === '/') {
    $indexFile = __DIR__ . '/index.html';
    if (file_exists($indexFile)) {
        header('Content-Type: text/html; charset=UTF-8');
        readfile($indexFile);
        exit;
    }
}

// 5. Layani file statis (HTML, CSS, JS, PNG, dll) jika ada di disk
$targetFile = realpath(__DIR__ . $normalizedPath);
$rootDir = realpath(__DIR__);
if ($targetFile !== false && $rootDir !== false && str_starts_with($targetFile, $rootDir) && is_file($targetFile)) {
    return false;
}

// 6. 404 Fallback
http_response_code(404);
header('Content-Type: text/html; charset=UTF-8');
echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>404 Tidak Ditemukan</title></head><body style="font-family:sans-serif;text-align:center;padding:60px;"><h1>404 - Halaman Tidak Ditemukan</h1><p><a href="/">Kembali ke Beranda CampusPass</a></p></body></html>';

