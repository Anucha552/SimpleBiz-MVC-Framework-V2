<?php

/**
 * class Config
 *
 * จุดประสงค์:
 * จัดการการโหลด อ่าน และแก้ไขค่าการตั้งค่าจากไฟล์
 * Configuration ภายในแอปพลิเคชัน
 *
 * คุณสมบัติ:
 * - Lazy Loading
 * - In-Memory Configuration Cache
 * - Dot Notation
 * - Configuration Management
 *
 * ตัวอย่าง:
 * Config::get('database.host');
 * Config::get('app.name', 'SimpleBiz');
 * Config::all();
 */

namespace App\Core;

require_once __DIR__ . '/../../config/env.php';

class Config
{
    /**
     * เก็บค่าการตั้งค่าที่โหลดแล้ว
     *
     * @var array<string, mixed>|null
     */
    private static ?array $config = null;

    /**
     * โหลด Configuration ทั้งหมดจากไฟล์ config/*.php
     *
     * @return void
     */
    public static function load(): void
    {
        if (self::$config === null) {
            self::$config = [];
        }

        $root = dirname(__DIR__, 2);
        $configDir = $root . '/config';

        if (!is_dir($configDir)) {
            return;
        }

        $files = glob($configDir . '/*.php') ?: [];

        foreach ($files as $file) {
            $group = basename($file, '.php');

            // ไม่โหลดไฟล์ Helper เป็น Configuration Group
            if ($group === 'env') {
                continue;
            }

            self::loadGroup($group);
        }
    }

    /**
     * โหลด Configuration เฉพาะกลุ่ม
     *
     * @param string $group ชื่อกลุ่ม Configuration
     * @return void
     */
    private static function loadGroup(string $group): void
    {
        if (self::$config === null) {
            self::$config = [];
        }

        if (array_key_exists($group, self::$config)) {
            return;
        }

        $root = dirname(__DIR__, 2);
        $path = $root . '/config/' . $group . '.php';

        if (!is_file($path)) {
            return;
        }

        $value = require $path;

        self::$config[$group] = $value;
    }

    /**
     * อ่านค่าการตั้งค่าจาก Configuration
     *
     * รองรับ Dot Notation เช่น database.host
     *
     * @param string|array|null $key
     * @param mixed $default
     * @return mixed
     */
    public static function get($key = null, $default = null)
    {
        if ($key === null || $key === '') {
            return self::all();
        }

        $segments = is_array($key)
            ? $key
            : explode('.', (string) $key);

        if (empty($segments)) {
            return $default;
        }

        $group = array_shift($segments);

        if (!is_string($group) || $group === '') {
            return $default;
        }

        self::loadGroup($group);

        if (!array_key_exists($group, self::$config ?? [])) {
            return $default;
        }

        $value = self::$config[$group];

        foreach ($segments as $segment) {
            if (
                !is_array($value) ||
                !array_key_exists($segment, $value)
            ) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * คืนค่า Configuration ทั้งหมด
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        self::load();

        return self::$config ?? [];
    }

    /**
     * ตรวจสอบว่ามี Configuration Key หรือไม่
     *
     * @param string|array $key
     * @return bool
     */
    public static function has($key): bool
    {
        $missing = new \stdClass();

        return self::get($key, $missing) !== $missing;
    }

    /**
     * กำหนดหรือแก้ไขค่า Configuration
     *
     * @param string|array $key
     * @param mixed $value
     * @return void
     */
    public static function set($key, $value): void
    {
        $segments = is_array($key)
            ? $key
            : explode('.', (string) $key);

        if (empty($segments)) {
            return;
        }

        $group = array_shift($segments);

        if (!is_string($group) || $group === '') {
            return;
        }

        self::loadGroup($group);

        if (empty($segments)) {
            self::$config[$group] = $value;
            return;
        }

        if (!isset(self::$config[$group]) || !is_array(self::$config[$group])) {
            self::$config[$group] = [];
        }

        $current = &self::$config[$group];

        foreach ($segments as $index => $segment) {
            if ($index === array_key_last($segments)) {
                $current[$segment] = $value;
                break;
            }

            if (!isset($current[$segment]) || !is_array($current[$segment])) {
                $current[$segment] = [];
            }

            $current = &$current[$segment];
        }

        unset($current);
    }

    /**
     * ล้าง Configuration ที่เก็บไว้ในหน่วยความจำ
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$config = null;
    }
}
