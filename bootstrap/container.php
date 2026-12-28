<?php

/**
 * Bootstrap: Dependency Container
 *
 * สร้าง Container และลงทะเบียนบริการพื้นฐาน
 */

use App\Core\Container;
use App\Core\Database;
use App\Core\Logger;

$container = new Container();

// ลงทะเบียนบริการพื้นฐานเป็น Singleton
$container->singleton(
    Database::class,
    static function ($c) {
        return Database::getInstance();
    }
);

$container->singleton(
    Logger::class,
    static function ($c) {
        return new Logger();
    }
);
