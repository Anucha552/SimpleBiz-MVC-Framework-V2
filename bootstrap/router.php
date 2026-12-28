
<?php

/**
 * Bootstrap: Router
 *
 * หน้าที่:
 * - สร้าง Router พร้อม Dependency Container
 * - โหลด Routes ตาม APP_MODE (web, api, hybrid)
 * - ใช้ Route Cache เฉพาะโหมด Hybrid
 * - โหลด Routes ปกติเมื่อไม่มี Cache หรือ Cache ไม่ถูกต้อง
 * - ลงทะเบียน Modules ที่เปิดใช้งาน
 *
 * @var string $basePath
 */

use App\Core\Router;
use App\Core\Config;
use App\Core\ModuleManager;
use App\Core\Request;

// =====================================================
// 1. สร้าง Router
// =====================================================

$router = new Router($container);

// =====================================================
// 2. อ่าน APP_MODE
// =====================================================

$appMode = Config::get('app.mode', 'hybrid');

// ตรวจสอบว่าเป็นโหมดที่รองรับหรือไม่
if (!in_array($appMode, ['web', 'api', 'hybrid'], true)) {
    throw new RuntimeException(
        "Invalid APP_MODE: {$appMode}. Allowed values: web, api, hybrid."
    );
}

// =====================================================
// 3. กำหนดไฟล์ Routes ตาม APP_MODE
// =====================================================

$routeFiles = [];

switch ($appMode) {
    case 'web':
        // โหลดเฉพาะ Web Routes
        $routeFiles = [
            $basePath . '/routes/web.php',
        ];
        break;

    case 'api':
        // โหลดเฉพาะ API Routes
        $routeFiles = [
            $basePath . '/routes/api.php',
        ];
        break;

    case 'hybrid':
        // Hybrid รองรับทั้ง Web และ API
        $routeFiles = [
            $basePath . '/routes/web.php',
            $basePath . '/routes/api.php',
        ];
        break;
}


// =====================================================
// 4. โหลด Route Cache
// =====================================================

$routesCacheFile = $basePath . '/storage/cache/routes/routes_cached.php';

$loadedFromCache = false;

// ตรวจสอบสถานะ Cache
error_log('[Route Cache] APP_MODE: ' . $appMode);
error_log('[Route Cache] Cache File: ' . $routesCacheFile);
error_log(
    '[Route Cache] File Exists: '
    . (is_file($routesCacheFile) ? 'YES' : 'NO')
);

if (is_file($routesCacheFile)) {

    try {
        $cachedRoutes = require $routesCacheFile;

        if (
            is_array($cachedRoutes)
            && isset($cachedRoutes['routes'])
            && is_array($cachedRoutes['routes'])
        ) {
            $allRoutes = $cachedRoutes['routes'];
            $filteredRoutes = [];

            foreach ($allRoutes as $method => $routes) {

                if (!is_array($routes)) {
                    continue;
                }

                $filteredRoutes[$method] = [];

                foreach ($routes as $path => $route) {

                    // ตรวจสอบประเภท Route ผ่าน Request Core
                    $isApiRoute = Request::isApiUri($path);

                    // เลือก Route ตาม APP_MODE
                    $shouldLoad = match ($appMode) {
                        'web' => !$isApiRoute,
                        'api' => $isApiRoute,
                        'hybrid' => true,
                    };

                    if ($shouldLoad) {
                        $filteredRoutes[$method][$path] = $route;
                    }
                }
            }

            // โหลด Routes เข้า Router
            $router->setRoutes($filteredRoutes);

            $loadedFromCache = true;

            error_log('[Route Cache] Loaded from cache: YES');
        } else {
            error_log('[Route Cache] Invalid cache structure.');
        }

    } catch (\Throwable $e) {

        error_log(
            '[Route Cache] Failed to load: '
            . $e->getMessage()
        );
    }
}

// แสดงสถานะสุดท้าย
error_log(
    '[Route Cache] Final Status: '
    . ($loadedFromCache ? 'CACHE' : 'NORMAL')
);

// =====================================================
// 5. โหลด Routes ปกติเมื่อไม่ได้ใช้ Cache
// =====================================================

if (!$loadedFromCache) {

    foreach ($routeFiles as $routeFile) {

        if (is_file($routeFile)) {

            require $routeFile;

            error_log('[Route] Loaded file: ' . $routeFile);

        } else {

            error_log('[Route] File not found: ' . $routeFile);
        }
    }
}

// =====================================================
// 6. โหลด Modules
// =====================================================

(new ModuleManager())->registerEnabled($router);
