<?php

/**
 * Bootstrap: Application Configuration
 *
 * ตรวจสอบค่าที่จำเป็นและตั้งค่าพื้นฐานของแอปพลิเคชัน
 *
 * หมายเหตุ:
 * ErrorHandler::configure() ถูกเรียกใน public/index.php
 * หลังจาก environment.php โหลด config แล้ว
 * 
 * @var array $config แอปพลิเคชันคอนฟิกูเรชัน
 */

// =====================================================
// 1. ตรวจสอบ APP_KEY ใน Production
// =====================================================

if (($config['env'] ?? 'development') === 'production') {
    $appKey = env('APP_KEY', '', 'string');

    if (!is_string($appKey) || strlen(trim($appKey)) < 16) {
        throw new RuntimeException('APP_KEY is missing or too short.');
    }
}

// =====================================================
// 2. ตั้งค่า Timezone
// =====================================================

date_default_timezone_set($config['timezone']);
