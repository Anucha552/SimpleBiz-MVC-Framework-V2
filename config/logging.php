<?php
/**
 * config/logging.php
 *
 * จุดประสงค์: จัดการการตั้งค่าที่เกี่ยวข้องกับระบบการบันทึก (Logging) เช่น ขนาดสูงสุดของไฟล์บันทึก จำนวนวันที่จะเก็บบันทึก และระดับรายละเอียดของข้อมูลที่บันทึก
 *
 * ตัวอย่างการใช้งาน:
 * ```php
 * $maxLogSize = config('logging.max_log_size');
 * ```
 */

require_once __DIR__ . '/env.php';

$env = env('APP_ENV', 'development', 'string');
$enabled = env('LOG_ENABLED', true, 'bool');
$detailed = env('LOG_DETAILED', false, 'bool');
$requestBody = env('LOG_REQUEST_BODY', false, 'bool');
$requestIncoming = env('LOG_REQUEST_INCOMING', true, 'bool');
$requestCompletedSuccess = env('LOG_REQUEST_COMPLETED_SUCCESS', true, 'bool');
$viewInfo = env('LOG_VIEW_INFO', true, 'bool');
if ($env === 'production') {
    $detailed = false;
    $requestBody = false;
    $requestIncoming = false;
    $viewInfo = false;
}

return [
    'enabled' => $enabled,
    'max_log_size' => env('MAX_LOG_SIZE', 0, 'int'),
    'retention_days' => env('LOG_RETENTION_DAYS', 7, 'int'),
    'detailed' => $detailed,
    'request_body' => $requestBody,
    'request_incoming' => $requestIncoming,
    'request_completed_success' => $requestCompletedSuccess,
    'view_info' => $viewInfo,
];
