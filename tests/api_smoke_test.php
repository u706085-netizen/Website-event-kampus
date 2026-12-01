<?php
/**
 * tests/api_smoke_test.php - HTTP REST API & Role Guard Smoke Test
 * Menguji endpoint api/index.php lewat HTTP lokal + Supabase.
 */

$port = 8000;
$baseUrl = "http://127.0.0.1:{$port}";

function httpCall(string $url, string $method = 'GET', ?array $body = null, ?string $token = null): array {
    $ch = curl_init($url);
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($token) {
        $headers[] = "Authorization: Bearer {$token}";
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 10,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'json' => json_decode((string)$raw, true), 'raw' => $raw];
}

$passed = 0;
$failed = 0;
function checkApi(string $name, int $expectedCode, array $res, ?callable $extraCheck = null): void {
    global $passed, $failed;
    $ok = ($res['code'] === $expectedCode) && ($extraCheck === null || $extraCheck($res['json']));
    if ($ok) {
        $passed++;
        echo "[PASS] {$name} (HTTP {$res['code']})" . PHP_EOL;
    } else {
        $failed++;
        echo "[FAIL] {$name} (Expected {$expectedCode}, got {$res['code']}: " . substr((string)$res['raw'], 0, 160) . ")" . PHP_EOL;
    }
}

echo "=== HTTP REST API Smoke Test (against {$baseUrl}) ===" . PHP_EOL;

$health = httpCall("{$baseUrl}/api/health");
checkApi('GET /api/health', 200, $health, fn($j) => ($j['success'] ?? false) === true);

$loginPeserta = httpCall("{$baseUrl}/api/auth/login", 'POST', ['email_or_nim' => '2110512034', 'password' => 'password123']);
checkApi('POST /api/auth/login (Peserta)', 200, $loginPeserta, fn($j) => !empty($j['data']['token']));
$tokPeserta = $loginPeserta['json']['data']['token'] ?? '';

$loginPanitia = httpCall("{$baseUrl}/api/auth/login", 'POST', ['email_or_nim' => 'PAN-FASILKOM', 'password' => 'password123']);
checkApi('POST /api/auth/login (Panitia)', 200, $loginPanitia, fn($j) => !empty($j['data']['token']));
$tokPanitia = $loginPanitia['json']['data']['token'] ?? '';

$loginAdmin = httpCall("{$baseUrl}/api/auth/login", 'POST', ['email_or_nim' => 'ADM-K57', 'password' => 'password123']);
checkApi('POST /api/auth/login (Admin)', 200, $loginAdmin, fn($j) => !empty($j['data']['token']));
$tokAdmin = $loginAdmin['json']['data']['token'] ?? '';

checkApi('GET /api/events (Public)', 200, httpCall("{$baseUrl}/api/events"), fn($j) => count($j['data'] ?? []) > 0);
checkApi('GET /api/events/101', 200, httpCall("{$baseUrl}/api/events/101"), fn($j) => ($j['data']['id'] ?? 0) == 101);
checkApi('GET /api/user/tickets (Peserta)', 200, httpCall("{$baseUrl}/api/user/tickets", 'GET', null, $tokPeserta));
checkApi('GET /api/user/tickets (Panitia -> 403)', 403, httpCall("{$baseUrl}/api/user/tickets", 'GET', null, $tokPanitia));
checkApi('GET /api/gate/events (Panitia)', 200, httpCall("{$baseUrl}/api/gate/events", 'GET', null, $tokPanitia));
checkApi('GET /api/gate/events/101/attendances (Panitia Sah -> 200)', 200, httpCall("{$baseUrl}/api/gate/events/101/attendances", 'GET', null, $tokPanitia));
checkApi('GET /api/gate/events/102/attendances (Panitia Asing BR-06 -> 403)', 403, httpCall("{$baseUrl}/api/gate/events/102/attendances", 'GET', null, $tokPanitia));
checkApi('PATCH /api/events/102/status (Panitia Asing BR-06 -> 403)', 403, httpCall("{$baseUrl}/api/events/102/status", 'PATCH', ['status' => 'off'], $tokPanitia));
checkApi('GET /api/admin/overview (Peserta -> 403)', 403, httpCall("{$baseUrl}/api/admin/overview", 'GET', null, $tokPeserta));
checkApi('GET /api/admin/overview (Admin -> 200)', 200, httpCall("{$baseUrl}/api/admin/overview", 'GET', null, $tokAdmin), fn($j) => isset($j['data']['kpi']['active_events']));

echo "=== SUMMARY: PASS={$passed}, FAIL={$failed} ===" . PHP_EOL;
exit($failed > 0 ? 1 : 0);

