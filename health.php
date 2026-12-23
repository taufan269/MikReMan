<?php
// Health check sederhana, tanpa data sensitif.
// Akses: /health.php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$configDir = __DIR__ . '/config';

$checks = [
    'php' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'curl' => extension_loaded('curl'),
    'openssl' => extension_loaded('openssl'),
    'json' => extension_loaded('json'),
    'config_dir_writable' => is_dir($configDir) ? is_writable($configDir) : is_writable(__DIR__),
    'session_start' => session_start(),
];
session_write_close();

$ok = true;
foreach (['php', 'curl', 'openssl', 'json', 'config_dir_writable', 'session_start'] as $key) {
    if (!$checks[$key]) {
        $ok = false;
    }
}

http_response_code($ok ? 200 : 503);

echo json_encode([
    'status' => $ok ? 'ok' : 'error',
    'app' => 'MikReMan',
    'php_version' => PHP_VERSION,
    'checks' => $checks,
], JSON_PRETTY_PRINT);
