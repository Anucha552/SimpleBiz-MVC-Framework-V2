<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\ConsoleColor;
use App\Core\Config;

class CheckCommand extends BaseCommand
{
    public function name(): string
    {
        return 'check';
    }

    protected function execute(array $args): void
    {
        echo ConsoleColor::CYAN . ConsoleColor::BOLD . "[CHECK] SimpleBiz Framework - ตรวจสอบสภาพแวดล้อม\n" . ConsoleColor::RESET;
        echo ConsoleColor::WHITE . "กำลังตรวจสอบความพร้อมของระบบ...\n" . ConsoleColor::RESET;
        echo "\n";

        $passed = 0;
        $failed = 0;
        $warnings = 0;

        echo ConsoleColor::YELLOW . "━━━ PHP Environment ━━━\n" . ConsoleColor::RESET;
        $phpVersion = PHP_VERSION;
        $requiredVersion = '8.0.0';
        if (version_compare($phpVersion, $requiredVersion, '>=')) {
            $this->success("PHP Version: {$phpVersion} (ต้องการ >= {$requiredVersion})");
            $passed++;
        } else {
            $this->error("PHP Version: {$phpVersion} (ต้องการ >= {$requiredVersion})");
            $failed++;
        }

        $requiredExtensions = [
            'pdo',
            'mbstring',
            'json',
            'openssl',
            'fileinfo'
        ];
        $optionalExtensions = [
            'curl',
            'gd',
            'zip'
        ];

        $driver = Config::get('database.connection', 'mysql');

        $driverExtensions = [
            'mysql' => 'pdo_mysql',
            'sqlite' => 'pdo_sqlite',
        ];

        if (!isset($driverExtensions[$driver])) {
            $this->error("ไดรเวอร์ฐานข้อมูลที่ไม่รองรับ: {$driver}");
            $failed++;
        } else {
            $extension = $driverExtensions[$driver];

            if (extension_loaded($extension)) {
                $this->success("Database Extension: {$extension}");
                $passed++;
            } else {
                $this->error("Database Extension: {$extension} (จำเป็น)");
                $failed++;
            }
        }

        echo "\n";
        foreach ($requiredExtensions as $ext) {
            if (extension_loaded($ext)) {
                $this->success("Extension: {$ext}");
                $passed++;
            } else {
                $this->error("Extension: {$ext} (จำเป็น)");
                $failed++;
            }
        }

        foreach ($optionalExtensions as $ext) {
            if (extension_loaded($ext)) {
                $this->success("Extension: {$ext} (แนะนำ)");
                $passed++;
            } else {
                $this->warning("Extension: {$ext} (แนะนำ - ไม่บังคับ)");
                $warnings++;
            }
        }

        echo "\n" . ConsoleColor::YELLOW . "━━━ Dependencies ━━━\n" . ConsoleColor::RESET;
        if (file_exists($this->path('vendor/autoload.php'))) {
            $this->success("Composer dependencies: ติดตั้งแล้ว");
            $passed++;
        } else {
            $this->error("Composer dependencies: ยังไม่ติดตั้ง");
            $this->info("  กรุณารัน: composer install");
            $failed++;
        }

        if (file_exists($this->path('composer.json'))) {
            $this->success("composer.json: พบแล้ว");
            $passed++;
        } else {
            $this->error("composer.json: ไม่พบ");
            $failed++;
        }

        echo "\n" . ConsoleColor::YELLOW . "━━━ Files & Directories ━━━\n" . ConsoleColor::RESET;

        $requiredDirs = [
            'app' => 'โฟลเดอร์ Application',
            'config' => 'โฟลเดอร์ Configuration',
            'database' => 'โฟลเดอร์ Database',
            'public' => 'โฟลเดอร์ Public',
            'routes' => 'โฟลเดอร์ Routes',
            'storage' => 'โฟลเดอร์ Storage',
        ];

        foreach ($requiredDirs as $dir => $desc) {
            if (is_dir($this->path($dir))) {
                $this->success("{$desc} ({$dir}/)");
                $passed++;
            } else {
                $this->error("{$desc} ({$dir}/) - ไม่พบ");
                $failed++;
            }
        }

        echo "\n" . ConsoleColor::YELLOW . "━━━ Permissions ━━━\n" . ConsoleColor::RESET;

        $writableDirs = ['storage', 'storage/cache', 'storage/logs'];
        foreach ($writableDirs as $dir) {
            $path = $this->path($dir);

            if (!is_dir($path)) {
                $this->error("{$dir}/ - ไม่พบโฟลเดอร์");
                $this->info("  กรุณาสร้างโฟลเดอร์ {$dir}");
                $failed++;
                continue;
            }

            if (is_writable($path)) {
                $this->success("{$dir}/ - เขียนได้");
                $passed++;
            } else {
                $this->error("{$dir}/ - เขียนไม่ได้");
                $this->info("  ตรวจสอบสิทธิ์การเขียนไฟล์ของ {$dir}");
                $failed++;
            }
        }

        echo "\n" . ConsoleColor::YELLOW . "━━━ Runtime Checks ━━━\n" . ConsoleColor::RESET;

        $storagePath = $this->path('storage');

        if (is_dir($storagePath) && is_writable($storagePath)) {
            $storageCheckPath = tempnam($storagePath, '.check_write_');

            if ($storageCheckPath !== false) {
                try {
                    $storagePayload = 'check:' . microtime(true);

                    $written = file_put_contents($storageCheckPath, $storagePayload);
                    $readBack = $written !== false
                        ? file_get_contents($storageCheckPath)
                        : false;

                    if ($written === strlen($storagePayload) && $readBack === $storagePayload) {
                        $this->success("storage/ - อ่าน/เขียนได้");
                        $passed++;
                    } else {
                        $this->error("storage/ - อ่าน/เขียนไม่ได้");
                        $failed++;
                    }
                } finally {
                    @unlink($storageCheckPath);
                }
            } else {
                $this->error("storage/ - ไม่สามารถสร้างไฟล์ทดสอบได้");
                $failed++;
            }
        } else {
            $this->error("storage/ - ไม่สามารถเข้าถึงได้");
            $failed++;
        }

        echo "\n" . ConsoleColor::YELLOW . "━━━ Configuration ━━━\n" . ConsoleColor::RESET;

        if (file_exists($this->path('.env'))) {
            $this->success(".env: พบแล้ว");
            $passed++;

            $appKey = Config::get('auth.app_key', 'your-secret-key');

            // ตรวจสอบค่า APP_KEY
            // โดยตรวจสอบว่า APP_KEY เป็นสตริง มีความยาวอย่างน้อย 16 ตัวอักษร และไม่ใช่ค่าเริ่มต้น 'your-secret-key'
            if (
                is_string($appKey) &&
                strlen(trim($appKey)) >= 16 &&
                trim($appKey) !== 'your-secret-key'
            ) {
                $this->success('APP_KEY: ตั้งค่าแล้ว');
                $passed++;
            } else {
                $this->warning('APP_KEY: ยังไม่ได้ตั้งค่าหรือไม่ถูกต้อง');
                $warnings++;
            }
        } else {
            $this->warning(".env: ไม่พบ");
            $this->info("  รัน: php console setup หรือ copy .env.example");
            $warnings++;
        }

        if (file_exists($this->path('.env.example'))) {
            $this->success(".env.example: พบแล้ว");
            $passed++;
        } else {
            $this->warning(".env.example: ไม่พบ");
            $warnings++;
        }

        
        if (file_exists($this->path('.env'))) {
            echo "\n" . ConsoleColor::YELLOW . "━━━ Database ━━━\n" . ConsoleColor::RESET;

            try {
                // อ่านค่าฐานข้อมูลจาก Config
                $driver = Config::get('database.connection', 'mysql');
                $host = Config::get('database.host', '127.0.0.1');
                $port = Config::get('database.port', '3306');
                $database = Config::get('database.database', '');

                // ตรวจสอบค่าการตั้งค่าพื้นฐาน
                if (
                    !is_string($driver) ||
                    !in_array($driver, ['mysql', 'sqlite'], true) ||
                    !is_string($database) ||
                    trim($database) === ''
                ) {
                    $this->warning("Database Config: การตั้งค่าไม่ถูกต้องหรือไม่ครบถ้วน");
                    $warnings++;
                } else {
                    $this->info("Database Config: พบการตั้งค่า");
                    $this->info("  Driver: {$driver}");

                    if ($driver === 'mysql') {
                        $this->info("  Host: {$host}");
                        $this->info("  Port: {$port}");
                        $this->info("  Database: {$database}");
                    } else {
                        $this->info("  Database Path: {$database}");
                    }

                    $passed++;

                    // ตรวจสอบ Extension ก่อนเชื่อมต่อจริง
                    $driverExtensions = [
                        'mysql' => 'pdo_mysql',
                        'sqlite' => 'pdo_sqlite',
                    ];

                    $extension = $driverExtensions[$driver];

                    if (!extension_loaded($extension)) {
                        $this->error("Database Connection: ไม่สามารถตรวจสอบได้ เนื่องจากไม่มี {$extension}");
                        $failed++;
                    } elseif ($this->checkDatabaseConnection()) {
                        $this->success("Database Connection: เชื่อมต่อได้จริง");
                        $passed++;
                    } else {
                        $this->error("Database Connection: เชื่อมต่อไม่ได้");
                        $failed++;
                    }
                }
            } catch (\Throwable $e) {
                $this->warning("Database Config: ไม่สามารถอ่านการตั้งค่าได้");
                $warnings++;
            }
        }

        echo "\n" . ConsoleColor::YELLOW . "━━━ Routes ━━━\n" . ConsoleColor::RESET;
        if (file_exists($this->path('routes/web.php'))) {
            $this->success("routes/web.php: พบแล้ว");
            $passed++;
        } else {
            $this->error("routes/web.php: ไม่พบ");
            $failed++;
        }

        if (file_exists($this->path('routes/api.php'))) {
            $this->success("routes/api.php: พบแล้ว");
            $passed++;
        } else {
            $this->warning("routes/api.php: ไม่พบ (ไม่บังคับ)");
            $warnings++;
        }

        echo "\n" . ConsoleColor::CYAN . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n" . ConsoleColor::RESET;
        echo ConsoleColor::BOLD . "สรุปผลการตรวจสอบ:\n" . ConsoleColor::RESET;
        echo ConsoleColor::GREEN . "  [OK] ผ่าน: {$passed} รายการ\n" . ConsoleColor::RESET;
        if ($warnings > 0) {
            echo ConsoleColor::YELLOW . "  [!] คำเตือน: {$warnings} รายการ\n" . ConsoleColor::RESET;
        }
        if ($failed > 0) {
            echo ConsoleColor::RED . "  [X] ล้มเหลว: {$failed} รายการ\n" . ConsoleColor::RESET;
        }
        echo "\n";

        if ($failed > 0) {
            echo ConsoleColor::RED . "[ERROR] ระบบยังไม่พร้อมใช้งาน\n" . ConsoleColor::RESET;
            echo ConsoleColor::WHITE . "กรุณาแก้ไขปัญหาที่พบก่อนเริ่มใช้งาน\n" . ConsoleColor::RESET;
            exit(1);
        }

        if ($warnings > 0) {
            echo ConsoleColor::YELLOW . "[WARNING] ระบบพร้อมใช้งาน แต่มีข้อแนะนำบางอย่าง\n" . ConsoleColor::RESET;
            echo ConsoleColor::WHITE . "แนะนำให้แก้ไขตามคำเตือนเพื่อประสิทธิภาพสูงสุด\n" . ConsoleColor::RESET;
            return;
        }

        echo ConsoleColor::GREEN . "[READY] ระบบพร้อมใช้งานทั้งหมด!\n" . ConsoleColor::RESET;
    }
}
