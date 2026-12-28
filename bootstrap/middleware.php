<?php

/**
 * Bootstrap: Global Middleware
 *
 * หน้าที่:
 * - สร้าง Request
 * - กำหนด Global Middleware
 * - เพิ่ม CORS / Rate Limit สำหรับ API
 * - เรียก Middleware ตามลำดับ
 * - Dispatch Request ไปยัง Router
 */

use App\Core\ErrorHandler;
use App\Core\Request;
use App\Core\Response;

use App\Middleware\Systems\LoggingMiddleware;
use App\Middleware\Systems\MaintenanceMiddleware;
use App\Middleware\Systems\SecurityHeadersMiddleware;
use App\Middleware\Systems\CorsMiddleware;
use App\Middleware\Systems\RateLimitMiddleware;

// =====================================================
// 1. สร้าง Request
// =====================================================

$request = new Request();

// ให้ ErrorHandler นำ response headers ที่ middleware กำหนดไว้
// ไปใช้เมื่อตอบ Unhandled Error
ErrorHandler::setRequest($request);

// =====================================================
// 2. กำหนด Global Middleware
// =====================================================

// ลำดับ: Logging → Maintenance → SecurityHeaders
$globalMiddleware = [
    LoggingMiddleware::class,
    MaintenanceMiddleware::class,
    SecurityHeadersMiddleware::class,
];

// =====================================================
// 3. เพิ่ม Middleware สำหรับ API
// =====================================================

$uri = $_SERVER['REQUEST_URI'] ?? '';
$isApiRequest = Request::isApiUri($uri);

if ($isApiRequest) {
    // CORS และ RateLimit ทำงานหลัง Logging
    // และก่อน Maintenance / SecurityHeaders
    array_splice($globalMiddleware, 1, 0, [
        CorsMiddleware::class,
        RateLimitMiddleware::class,
    ]);
}

// =====================================================
// 4. Execute Global Middleware
// =====================================================

$executedGlobalMiddleware = [];

foreach ($globalMiddleware as $middlewareClass) {
    $middleware = new $middlewareClass();

    $result = $middleware->handle($request);

    if ($result instanceof Response) {
        $executedGlobalMiddleware[] = $middleware;

        // เรียก after hooks ย้อนลำดับ
        for ($i = count($executedGlobalMiddleware) - 1; $i >= 0; $i--) {
            $candidate = $executedGlobalMiddleware[$i];

            if (method_exists($candidate, 'after')) {
                $afterResult = $candidate->after($request, $result);

                if ($afterResult instanceof Response) {
                    $result = $afterResult;
                } elseif (is_string($afterResult) && $afterResult !== '') {
                    $result = Response::html($afterResult);
                }
            }
        }

        $result->withHeaders($request->getResponseHeaders(), false)->send();
        exit;
    }

    if ($result === false) {
        $executedGlobalMiddleware[] = $middleware;

        // เรียก after hooks ย้อนลำดับ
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

// =====================================================
// 5. Dispatch Request
// =====================================================

// ข้อผิดพลาดจะถูกจัดการโดย Global Error Handler
$router->dispatch($request);

// =====================================================
// 6. เรียก Global Middleware After Hooks
// =====================================================

// คงพฤติกรรมเดิม: ส่ง null ให้ after hooks หลัง Router dispatch
if (!empty($executedGlobalMiddleware)) {
    for ($i = count($executedGlobalMiddleware) - 1; $i >= 0; $i--) {
        $candidate = $executedGlobalMiddleware[$i];

        if (method_exists($candidate, 'after')) {
            $candidate->after($request, null);
        }
    }
}
