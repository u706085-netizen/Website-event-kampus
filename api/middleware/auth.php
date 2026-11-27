<?php
// api/middleware/auth.php - Authentication & Role Authorization Middleware

require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/jwt.php';
require_once __DIR__ . '/../config/database.php';

function getBearerToken(): ?string {
    $headers = null;
    if (isset($_SERVER['Authorization'])) {
        $headers = trim($_SERVER['Authorization']);
    } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $headers = trim($_SERVER['HTTP_AUTHORIZATION']);
    } elseif (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        $requestHeaders = array_combine(array_map('ucwords', array_keys($requestHeaders)), array_values($requestHeaders));
        if (isset($requestHeaders['Authorization'])) {
            $headers = trim($requestHeaders['Authorization']);
        }
    }

    if (!empty($headers) && preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
        return $matches[1];
    }
    return null;
}

function requireAuth(): array {
    $token = getBearerToken();
    if (!$token) {
        sendError("Akses ditolak. Token otorisasi tidak ditemukan.", 401);
    }

    $payload = JWT::decode($token);
    if (!$payload || !isset($payload['uid'])) {
        sendError("Sesi Anda tidak valid atau telah kedaluwarsa. Silakan login kembali.", 401);
    }

    return $payload;
}

function requireRole(array|string $allowedRoles): array {
    $user = requireAuth();
    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];

    if (!in_array($user['role'], $roles, true)) {
        sendError("Akses dilarang. Anda tidak memiliki izin untuk mengakses resource ini.", 403);
    }

    return $user;
}

