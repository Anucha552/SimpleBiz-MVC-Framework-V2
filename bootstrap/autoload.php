<?php

/**
 * Bootstrap: Autoload
 *
 * หน้าที่:
 * - ตั้งค่า PHP Error Reporting
 * - เริ่ม Output Buffer
 * - กำหนด Security Headers ระดับเริ่มต้น
 * - เตรียม Bootstrap Failure Handler
 * - ตรวจสอบและโหลด Composer Autoloader
 */

// =====================================================
// 1. PHP Error Reporting
// =====================================================

error_reporting(E_ALL);
ini_set('display_errors', '0');

// =====================================================
// 2. Output Buffer
// =====================================================

if (!ob_get_level()) {
    ob_start();
}

// =====================================================
// 3. Security Headers
// =====================================================

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// =====================================================
// 4. Project Paths
// =====================================================

$basePath = dirname(__DIR__);

// =====================================================
// 5. Bootstrap Failure Handler
// =====================================================

$bootstrapFailure = static function (string $message): void {
    error_log('Application bootstrap failed: ' . $message);

    // ตรวจเฉพาะ path เพื่อให้ /api ที่มี query string ได้รับ JSON เช่นกัน
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $isApi = is_string($path) && ($path === '/api' || str_starts_with($path, '/api/'));

    if (!$isApi) {
        header('Content-Type: text/html; charset=UTF-8');
        return;
    }

    // ใช้ environment ของ process เพราะยังไม่สามารถพึ่งค่าใน .env ได้
    $env = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? '');
    $debug = getenv('APP_DEBUG') ?: ($_ENV['APP_DEBUG'] ?? $_SERVER['APP_DEBUG'] ?? '');
    $showDetails = $env === 'development'
        && in_array(strtolower((string) $debug), ['1', 'true', 'on', 'yes'], true);

    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');

    echo json_encode([
        'success' => false,
        'data' => null,
        'message' => $showDetails ? $message : 'Internal Server Error',
        'errors' => [],
    ], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);

    exit;
};

// =====================================================
// 6. Composer Autoload
// =====================================================

$autoloadPath = $basePath . '/vendor/autoload.php';
$composerAvailable = is_file($autoloadPath);

if ($composerAvailable) {
    require_once $autoloadPath;
}
