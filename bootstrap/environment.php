<?php

/**
 * Bootstrap: Environment
 *
 * หน้าที่:
 * - ตรวจสอบไฟล์ .env
 * - โหลด Environment Variables
 * - โหลด config/app.php
 * 
 * @var string $basePath พาธหลักของโปรเจกต์
 * @var callable $bootstrapFailure ฟังก์ชันสำหรับจัดการความล้มเหลวในการบูตสแตรป
 */

// =====================================================
// 1. ตรวจสอบ .env
// =====================================================

$envPath = $basePath . '/.env';

if (!is_file($envPath)) {
    $bootstrapFailure('The .env file is missing.');

    http_response_code(500);
    require __DIR__ . '/views/setup-required-env.php';
    exit;
}

// =====================================================
// 2. โหลด Environment Variables
// =====================================================

// Prefer vlucas/phpdotenv (รองรับ quotes/spacing ได้ดีกว่า)
if (class_exists(\Dotenv\Dotenv::class)) {
    $dotenv = \Dotenv\Dotenv::createImmutable($basePath);
    $dotenv->safeLoad();
} else {
    // Fallback loader แบบง่าย (คงพฤติกรรมเดิม)
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            if (getenv($key) === false) {
                putenv("{$key}={$value}");
            }
        }
    }
}

// =====================================================
// 3. โหลด Application Configuration
// =====================================================

$config = require $basePath . '/config/app.php';
