<?php

/**
 * Bootstrap: Router
 *
 * หน้าที่:
 * - สร้าง Router พร้อม Dependency Container
 * - โหลด Route Cache เมื่อมีและมีรูปแบบถูกต้อง
 * - โหลด Web/API Routes เมื่อไม่มี Cache หรือ Cache ไม่ถูกต้อง
 * - ลงทะเบียน Modules ที่เปิดใช้งาน
 * 
 * @var string $basePath 
 */

use App\Core\Router;
use App\Core\ModuleManager;

$router = new Router($container);

// =====================================================
// 1. โหลด Route Cache
// =====================================================

$routesCacheFile = $basePath . '/storage/cache/routes/routes_cached.php';

if (is_file($routesCacheFile)) {
    $cachedRoutes = require $routesCacheFile;

    if (
        is_array($cachedRoutes)
        && isset($cachedRoutes['routes'])
        && is_array($cachedRoutes['routes'])
    ) {
        $router->setRoutes($cachedRoutes['routes']);
    } else {
        require $basePath . '/routes/web.php';
        require $basePath . '/routes/api.php';
    }
} else {
    require $basePath . '/routes/web.php';
    require $basePath . '/routes/api.php';
}

// =====================================================
// 2. โหลด Modules
// =====================================================

(new ModuleManager())->registerEnabled($router);
