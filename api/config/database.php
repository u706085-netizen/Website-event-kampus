<?php
// api/config/database.php - Supabase PostgreSQL Connection

class Database {
    private static ?PDO $pdo = null;
    private static bool $envInitialized = false;

    public static function initEnv(): void {
        if (self::$envInitialized) {
            return;
        }
        self::loadEnv(__DIR__ . '/../../.env');
        $timezone = getenv('APP_TIMEZONE') ?: 'Asia/Jakarta';
        date_default_timezone_set($timezone);

        if (class_exists('JWT')) {
            $jwtSecret = getenv('JWT_SECRET');
            if ($jwtSecret !== false && $jwtSecret !== '') {
                JWT::setSecret($jwtSecret);
            }
            $jwtExpire = getenv('JWT_EXPIRE_HOURS');
            if ($jwtExpire !== false && is_numeric($jwtExpire)) {
                JWT::setExpiryHours((int)$jwtExpire);
            }
        }
        self::$envInitialized = true;
    }

    public static function getConnection(): PDO {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        self::initEnv();

        $host = getenv('DB_HOST') ?: '';
        $port = getenv('DB_PORT') ?: '5432';
        $dbname = getenv('DB_NAME') ?: 'postgres';
        $user = getenv('DB_USER') ?: 'postgres';
        $pass = getenv('DB_PASS') ?: (getenv('DB_PASSWORD') ?: '');

        // Dukungan DATABASE_URL (Render / Railway / Heroku / Supabase URI)
        $databaseUrl = getenv('DATABASE_URL');
        if ($host === '' && $databaseUrl) {
            $parsed = parse_url($databaseUrl);
            if ($parsed !== false) {
                $host = $parsed['host'] ?? $host;
                $port = isset($parsed['port']) ? (string)$parsed['port'] : $port;
                $dbname = isset($parsed['path']) ? ltrim($parsed['path'], '/') : $dbname;
                $user = isset($parsed['user']) ? urldecode($parsed['user']) : $user;
                $pass = isset($parsed['pass']) ? urldecode($parsed['pass']) : $pass;
            }
        }

        if ($host === '') {
            $host = 'db.xxxxxxxxxxxx.supabase.co';
        }

        $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode=require";

        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            return self::$pdo;
        } catch (PDOException $e) {
            // Provide informative message without leaking raw credentials
            $isDebug = getenv('APP_DEBUG') === 'true' && getenv('APP_ENV') !== 'production';
            http_response_code(500);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => 'Koneksi ke database Supabase gagal. Silakan periksa kredensial di konfigurasi environment.',
                'error_detail' => $isDebug ? $e->getMessage() : null
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    private static function loadEnv(string $filePath): void {
        if (!file_exists($filePath)) {
            return;
        }
        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value, " \t\n\r\0\x0B\"'");
                if (!getenv($key)) {
                    putenv("{$key}={$value}");
                    $_ENV[$key] = $value;
                }
            }
        }
    }
}

