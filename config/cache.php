
<?php

/**
 * Application Cache Configuration
 *
 * กำหนดค่าการจัดเก็บ File Cache ของระบบ
 */

require_once __DIR__ . '/env.php';

$cacheDirectory = trim(env('CACHE_DIRECTORY', 'storage/cache', 'string'));

if ($cacheDirectory === '') {
    $cacheDirectory = 'storage/cache';
}

$maxTotalBytes = env('CACHE_MAX_TOTAL_BYTES');

return [
    /*
    |--------------------------------------------------------------------------
    | Cache Directory
    |--------------------------------------------------------------------------
    */
    'directory' => $cacheDirectory,

    /*
    |--------------------------------------------------------------------------
    | Cache Limits
    |--------------------------------------------------------------------------
    */
    'max_files' => max(0, env('CACHE_MAX_FILES', 100, 'int')),

    // null = ไม่จำกัดขนาด
    'max_total_bytes' => ($maxTotalBytes === null || $maxTotalBytes === '')
        ? null
        : max(0, (int) $maxTotalBytes),
];
