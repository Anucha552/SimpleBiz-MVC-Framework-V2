<?php

/**
 * SimpleBiz MVC Framework
 *
 * Front Controller
 *
 * หน้าที่:
 * - ควบคุมลำดับการ Bootstrap
 * - โหลดส่วนประกอบของแอปพลิเคชัน
 * - ส่งคำขอเข้าสู่ระบบ Router
 */

use App\Core\ErrorHandler;

// =====================================================
// 1. Bootstrap พื้นฐานและ Composer Autoload
// =====================================================

require_once dirname(__DIR__) . '/bootstrap/autoload.php';

// หากไม่มี Composer Dependencies ให้แสดงหน้า Setup Required
if (!$composerAvailable) {
    $bootstrapFailure('Composer dependencies are not installed.');

    http_response_code(500);
    require __DIR__ . '/../bootstrap/views/setup-required-composer.php';
    exit;
}

// =====================================================
// 2. ลงทะเบียน Error Handler
// =====================================================

// ต้องทำหลัง Composer Autoload และก่อนเริ่ม Session
require_once dirname(__DIR__) . '/bootstrap/error-handler.php';

// =====================================================
// 3. เริ่ม Session
// =====================================================

require_once dirname(__DIR__) . '/bootstrap/session.php';

// =====================================================
// 4. โหลด Environment และ Application Configuration
// =====================================================

require_once dirname(__DIR__) . '/bootstrap/environment.php';

// Configure หลังจากโหลด config แล้วเท่านั้น
ErrorHandler::configure(
    ($config['env'] ?? 'production') === 'production',
    (bool) ($config['debug'] ?? false)
);

// =====================================================
// 5. ตรวจสอบ Application Configuration
// =====================================================

require_once dirname(__DIR__) . '/bootstrap/application-config.php';

// =====================================================
// 6. เตรียม Database
// =====================================================

require_once dirname(__DIR__) . '/bootstrap/database.php';

// =====================================================
// 7. เตรียม Dependency Container
// =====================================================

require_once dirname(__DIR__) . '/bootstrap/container.php';

// =====================================================
// 8. เตรียม Router และโหลด Routes / Modules
// =====================================================

require_once dirname(__DIR__) . '/bootstrap/router.php';

// =====================================================
// 9. ประมวลผล Global Middleware และ Dispatch
// =====================================================

require_once dirname(__DIR__) . '/bootstrap/middleware.php';

// =====================================================
// 10. Flush Output Buffer
// =====================================================

// ErrorHandler อาจล้าง Buffer และ exit ไปแล้วในกรณีเกิดข้อผิดพลาด
if (ob_get_level()) {
    @ob_end_flush();
}
