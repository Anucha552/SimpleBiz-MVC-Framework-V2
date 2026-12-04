<?php
/**
 * จุดเริ่มต้นของแอปพลิเคชัน
 * 
 * จุดประสงค์: Front controller - คำขอทั้งหมดไหลผ่านไฟล์นี้
 * 
 * หน้าที่รับผิดชอบ:
 * 1. โหลด dependencies (Composer autoloader)
 * 2. โหลดตัวแปรสภาพแวดล้อม
 * 3. ตั้งค่าการรายงานข้อผิดพลาดตามสภาพแวดล้อม
 * 4. เริ่ม session
 * 5. สร้าง router และโหลด routes
 * 6. ส่งคำขอไปยัง controller ที่เหมาะสม
 * 
 * วิธีการทำงาน:
 * - Web server (Apache/Nginx) เปลี่ยนเส้นทางคำขอทั้งหมดมาที่นี่
 * - Router จับคู่ URL กับ controller
 * - Controller จัดการคำขอและส่งคืนการตอบกลับ
 * 
 * ความปลอดภัย:
 * - มีเพียงไฟล์นี้เท่านั้นที่ควรอยู่ในโฟลเดอร์ public
 * - ไฟล์อื่นๆ ทั้งหมดอยู่นอก web root (ได้รับการปกป้อง)
 * - การแสดงข้อผิดพลาดถูกปิดในสภาพแวดล้อมจริง
 */

// รายงาน error ทุกระดับให้ handler บันทึกหรือจัดการ โดยไม่ให้ PHP แสดงรายละเอียดโดยตรง
error_reporting(E_ALL);
ini_set('display_errors', '0');

// เก็บ output ไว้เพื่อให้ ErrorHandler ล้างก่อนส่งหน้า error ได้
if (!ob_get_level()) {
    ob_start();
}

// กำหนด security headers พื้นฐานตั้งแต่ bootstrap เผื่อเกิด error ก่อน middleware ทำงาน
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// จัดการกรณีเริ่มแอปไม่ได้ก่อนที่ autoloader หรือ .env จะพร้อมใช้งาน
$bootstrapFailure = static function (string $message): void {
    error_log('Application bootstrap failed: ' . $message);

    // ใช้ environment ของ process เพราะยังไม่สามารถพึ่งค่าใน .env ได้
    $env = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? '');
    $debug = getenv('APP_DEBUG') ?: ($_ENV['APP_DEBUG'] ?? $_SERVER['APP_DEBUG'] ?? '');
    $showDetails = $env === 'development' && in_array(strtolower((string) $debug), ['1', 'true', 'on', 'yes'], true);

    // ตรวจเฉพาะ path เพื่อให้ /api ที่มี query string ได้รับ JSON เช่นกัน
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $isApi = is_string($path) && ($path === '/api' || str_starts_with($path, '/api/'));

    // API ตอบ JSON ส่วนเว็บที่ไม่เปิด development debug แสดงข้อความทั่วไป
    // เว็บใน development debug จะทำงานต่อเพื่อแสดงคำแนะนำการติดตั้งด้านล่าง
    if ($isApi || !$showDetails) {
        http_response_code(500);
        if ($isApi) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'data' => null,
                'message' => $showDetails ? $message : 'Internal Server Error',
                'errors' => [],
            ], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } else {
            header('Content-Type: text/html; charset=UTF-8');
            echo <<<'HTML'
<!doctype html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 - เกิดข้อผิดพลาด</title>
    <style>
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f3f5f9;
            color: #172033;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            text-align: center;
        }
        main { width: 100%; max-width: 860px; }
        .badge {
            display: inline-block;
            color: #a32135;
            background: #fde9ec;
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .04em;
        }
        h1 { margin: 20px 0 8px; font-size: 32px; }
        .intro { color: #59667a; margin: 0 0 24px; }
        .card { background: #fff; border: 1px solid #dfe4ec; border-radius: 12px; overflow: hidden; }
        .card-heading { padding: 20px 24px; border-bottom: 1px solid #e8ebf0; }
        .card-heading h2 { margin: 0; font-size: 18px; }
        .error-copy { padding: 20px 24px; line-height: 1.6; overflow-wrap: anywhere; }
        .error-copy p { margin: 0; }
        .note { color: #59667a; font-size: 14px; line-height: 1.6; margin-top: 24px; }
        a { color: #2755a3; }
        @media (max-width: 480px) {
            h1 { font-size: 26px; }
            .card-heading, .error-copy { padding: 16px; }
        }
    </style>
</head>
<body>
    <main>
        <span class="badge">HTTP 500</span>
        <h1>เกิดข้อผิดพลาดในระบบ</h1>
        <p class="intro">ไม่สามารถดำเนินการตามคำขอได้</p>
        <section class="card" aria-labelledby="error-heading">
            <div class="card-heading"><h2 id="error-heading">รายละเอียด</h2></div>
            <div class="error-copy">
                <p>ขออภัย เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้ง</p>
            </div>
        </section>
        <p class="note"><a href="/">กลับหน้าแรก</a></p>
    </main>
</body>
</html>
HTML;
        }
        exit;
    }
};

// เส้นทางไปยัง Composer autoloader
$autoloadPath = __DIR__ . '/../vendor/autoload.php';

// ตรวจสอบว่า Composer dependencies ถูกติดตั้งแล้วหรือไม่
if (!file_exists($autoloadPath)) {
    $bootstrapFailure('Composer dependencies are not installed.');
    // แสดงข้อความแนะนำที่เป็นมิตรสำหรับนักพัฒนา
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="icon" type="image/png" href="assets/img/logo/logo.png">
        <title>Setup Required - SimpleBiz MVC Framework</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                background: #667eea;
                color: #333;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .container {
                background: white;
                border-radius: 12px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                max-width: 600px;
                width: 100%;
                padding: 40px;
            }
            h1 {
                color: #667eea;
                margin-bottom: 10px;
                font-size: 28px;
                text-align: center;
            }
            .error {
                background: #fff3cd;
                border-left: 4px solid #ffc107;
                padding: 20px;
                margin: 25px 0;
                border-radius: 4px;
            }
            .error-title {
                font-weight: bold;
                color: #856404;
                margin-bottom: 10px;
                font-size: 16px;
            }
            .error-message {
                color: #856404;
                line-height: 1.6;
                margin-bottom: 15px;
            }
            .command {
                background: #2d2d2d;
                color: #f8f8f2;
                padding: 12px 16px;
                border-radius: 4px;
                font-family: "Courier New", Courier, monospace;
                margin-top: 10px;
                font-size: 14px;
            }
            a {
                color: #667eea;
                text-decoration: none;
                font-weight: 500;
            }
            a:hover {
                text-decoration: underline;
            }
        </style>
    </head>
    <body>
        <div class="container">
            
            <h1>Setup Required</h1>
            
            <div class="error">
                <div class="error-title">Composer Dependencies ยังไม่ได้ติดตั้ง</div>
                <div class="error-message">
                    ไม่พบไฟล์ <strong>vendor/autoload.php</strong><br>
                    กรุณารันคำสั่ง
                </div>
                <div class="command">php console setup</div>
                <div style="color: #856404; font-size: 13px; margin-top: 8px;">
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// โหลด Composer autoloader
require_once $autoloadPath;

// ลงทะเบียน handler ก่อนเริ่ม session และโหลด config หรือฐานข้อมูล เพื่อดัก error ช่วง bootstrap
App\Core\ErrorHandler::register();

// เริ่ม session ด้วยค่าเริ่มต้นที่ปลอดภัย (หลังจากโหลด autoloader แล้ว)
App\Core\Session::start();

// ตรวจสอบไฟล์ .env
$envPath = __DIR__ . '/../.env';
if (!file_exists($envPath)) {
    $bootstrapFailure('The .env file is missing.');
    // แสดงหน้าแจ้งเตือนไฟล์ .env ไม่มี
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="icon" type="image/png" href="assets/img/logo/logo.png">
        <title>Setup Required - SimpleBiz MVC Framework</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                background: #667eea;
                color: #333;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .container {
                background: white;
                border-radius: 12px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                max-width: 600px;
                width: 100%;
                padding: 40px;
            }
            h1 {
                color: #667eea;
                margin-bottom: 10px;
                font-size: 28px;
                text-align: center;
            }
            .error {
                background: #fff3cd;
                border-left: 4px solid #ffc107;
                padding: 20px;
                margin: 25px 0;
                border-radius: 4px;
            }
            .error-title {
                font-weight: bold;
                color: #856404;
                margin-bottom: 10px;
                font-size: 16px;
            }
            .error-message {
                color: #856404;
                line-height: 1.6;
                margin-bottom: 15px;
            }
            .command {
                background: #2d2d2d;
                color: #f8f8f2;
                padding: 12px 16px;
                border-radius: 4px;
                font-family: "Courier New", Courier, monospace;
                margin-top: 10px;
                font-size: 14px;
            }
            a {
                color: #667eea;
                text-decoration: none;
                font-weight: 500;
            }
            a:hover {
                text-decoration: underline;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Setup Required</h1>
            
            <div class="error">
                <div class="error-title">ไม่พบไฟล์ .env</div>
                <div class="error-message">
                    ไฟล์ <strong>.env</strong> ยังไม่ได้สร้าง<br>
                    กรุณารันคำสั่ง
                </div>
                <div class="command">php console setup</div>
                <div style="color: #856404; font-size: 13px; margin-top: 8px;">
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// โหลดตัวแปรสภาพแวดล้อมจากไฟล์ .env
if (file_exists($envPath)) {
    // Prefer vlucas/phpdotenv (รองรับ quotes/spacing ได้ดีกว่า)
    if (class_exists(\Dotenv\Dotenv::class)) { 
        $dotenv = \Dotenv\Dotenv::createImmutable(dirname(__DIR__));
        $dotenv->safeLoad(); // โหลดตัวแปรสภาพแวดล้อม (ถ้ามี)
    } else {
        // Fallback loader แบบง่าย
        $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) {
                continue;
            }

            if (strpos($line, '=') !== false) {
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);

                if (!getenv($key)) {
                    putenv("{$key}={$value}");
                }
            }
        }
    }
}

// โหลดการตั้งค่าแอปพลิเคชัน
$config = require __DIR__ . '/../config/app.php';
// กำหนดโหมดของ handler หลังโหลด config; production จะไม่แสดงรายละเอียด debug
App\Core\ErrorHandler::configure(
    ($config['env'] ?? 'production') === 'production',
    (bool) ($config['debug'] ?? false)
);

// ตรวจสอบว่า APP_KEY ถูกตั้งค่าใน production
if (($config['env'] ?? 'development') === 'production') {
    $appKey = env('APP_KEY', '', 'string');
    if (!is_string($appKey) || strlen(trim($appKey)) < 16) {
        // ให้ global handler บันทึก error แทนการแสดงรายละเอียดแก่ผู้ใช้
        throw new RuntimeException('APP_KEY is missing or too short.');
    }
}

// ตั้งค่า timezone
date_default_timezone_set($config['timezone']);

// สร้างการเชื่อมต่อฐานข้อมูล Model
App\Core\Model::setConnection(
    App\Core\Database::getInstance()
);

// สร้าง Container และลงทะเบียน binding พื้นฐาน แล้วสร้าง router โดยส่ง Container เข้าไป
$container = new App\Core\Container();

// ลงทะเบียนบริการพื้นฐานเป็น singleton เพื่อให้ใช้ร่วมกันได้ทั่วแอป
$container->singleton(App\Core\Database::class, function($c) { return App\Core\Database::getInstance(); });
$container->singleton(App\Core\Logger::class, function($c) { return new App\Core\Logger(); });

// สร้าง router instance พร้อม Container เพื่อให้ Router สามารถ resolve controllers/middleware ผ่าน DI
$router = new App\Core\Router($container);

// โหลดการกำหนด route (ใช้ cache ถ้ามี)
$routesCacheFile = __DIR__ . '/../storage/cache/routes/routes_cached.php';

if (is_file($routesCacheFile)) {
    $cachedRoutes = require $routesCacheFile;

    if (is_array($cachedRoutes) && isset($cachedRoutes['routes']) && is_array($cachedRoutes['routes'])) {
        $router->setRoutes($cachedRoutes['routes']);
    } else {
        require __DIR__ . '/../routes/web.php';
        require __DIR__ . '/../routes/api.php';
    }
} else {
    require __DIR__ . '/../routes/web.php';
    require __DIR__ . '/../routes/api.php';
}

// โหลด modules (ส่วนเสริม)
(new App\Core\ModuleManager())->registerEnabled($router);

// ===== Global middleware (ก่อน routing) =====
$request = new App\Core\Request();
// ให้ handler นำ response headers ที่ middleware กำหนดไว้ไปใช้เมื่อตอบ unhandled error
App\Core\ErrorHandler::setRequest($request);

// กำหนด middleware ทั่วไป (ลำดับ: Logging → Maintenance → SecurityHeaders)
// (ใช้กับทุกคำขอ)
$globalMiddleware = [
    App\Middleware\Systems\LoggingMiddleware::class, // บันทึกคำขอเข้า (บันทึกทุกคำขอก่อนการบล็อค)
    App\Middleware\Systems\MaintenanceMiddleware::class, // ตรวจสอบสถานะการปิดปรับปรุงระบบ
    App\Middleware\Systems\SecurityHeadersMiddleware::class, // ตั้งค่า HTTP security headers
];

// ตรวจ path ของคำขอเพื่อเพิ่ม middleware เฉพาะ API โดยไม่ให้ query string กระทบผลตรวจ
$uri = $_SERVER['REQUEST_URI'] ?? '';
$isApiRequest = App\Core\Request::isApiUri($uri);

// ตรวจสอบถ้าเป็นคำขอ API
if ($isApiRequest) {
    // API defaults middleware: ให้ CORS/RateLimit ทำงานหลังจาก Logging แต่ก่อน Maintenance/Security
    array_splice($globalMiddleware, 1, 0, [
        App\Middleware\Systems\CorsMiddleware::class, // ตั้งค่า CORS สำหรับ API (preflight handling)
        App\Middleware\Systems\RateLimitMiddleware::class, // จำกัดอัตราคำขอ API
    ]);
}

// เรียกใช้ global middleware
$executedGlobalMiddleware = [];
foreach ($globalMiddleware as $middlewareClass) {
    $middleware = new $middlewareClass();

    $result = $middleware->handle($request);

    if ($result instanceof App\Core\Response) {
        $executedGlobalMiddleware[] = $middleware;

        for ($i = count($executedGlobalMiddleware) - 1; $i >= 0; $i--) {
            $candidate = $executedGlobalMiddleware[$i];
            if (method_exists($candidate, 'after')) {
                $afterResult = $candidate->after($request, $result);
                if ($afterResult instanceof App\Core\Response) {
                    $result = $afterResult;
                } elseif (is_string($afterResult) && $afterResult !== '') {
                    $result = App\Core\Response::html($afterResult);
                }
            }
        }

        $result->withHeaders($request->getResponseHeaders(), false)->send();
        exit;
    }

    if ($result === false) {
        $executedGlobalMiddleware[] = $middleware;

        for ($i = count($executedGlobalMiddleware) - 1; $i >= 0; $i--) {
            $candidate = $executedGlobalMiddleware[$i];
            if (method_exists($candidate, 'after')) {
                $candidate->after($request, null);
            }
        }
        exit;
    }

    $executedGlobalMiddleware[] = $middleware;
}

// ส่งคำขอ (ข้อผิดพลาดจะถูกจัดการโดย global handlers)
$router->dispatch($request);

// เรียก after hook ของ global middleware (ย้อนลำดับ)
if (!empty($executedGlobalMiddleware)) {
    for ($i = count($executedGlobalMiddleware) - 1; $i >= 0; $i--) {
        $candidate = $executedGlobalMiddleware[$i];
        if (method_exists($candidate, 'after')) {
            $candidate->after($request, null);
        }
    }
}

// ปิด/flush output buffer ถ้าทำงานปกติ (ErrorHandler จะเคลียร์บัฟเฟอร์แล้ว exit)
if (ob_get_level()) {
    @ob_end_flush();
}
