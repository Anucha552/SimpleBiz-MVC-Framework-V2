<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\ConsoleColor;

class HelpCommand extends BaseCommand
{
    public function name(): string
    {
        return 'help';
    }

    protected function execute(array $args): void
    {
        $target = $args[0] ?? null;
        $sections = $this->commands();

        if ($target !== null) {
            $this->printSingleCommand($target, $sections);
            return;
        }

        $this->printHeader();

        foreach ($sections as $group => $commands) {
            echo ConsoleColor::YELLOW . "━ {$group} ━\n" . ConsoleColor::RESET;

            foreach ($commands as $cmd => $meta) {
                $padded = str_pad($cmd, 38);
                echo '  ' . ConsoleColor::GREEN . $padded . ConsoleColor::RESET
                    . ConsoleColor::WHITE . $meta['summary'] . ConsoleColor::RESET . "\n";
            }
        }

    }

    private function printHeader(): void
    {
        echo ConsoleColor::CYAN . ConsoleColor::BOLD
            . "SimpleBiz MVC Framework - คู่มือการใช้งาน\n" . ConsoleColor::RESET;
        echo ConsoleColor::WHITE
            . "เฟรมเวิร์ก SimpleBiz สำหรับพัฒนาเว็บไซต์ที่ออกแบบมาสำหรับนักพัฒนาไทย\n\n" . ConsoleColor::RESET;
    }

    private function printSingleCommand(string $target, array $sections): void
    {
        foreach ($sections as $group => $commands) {
            foreach ($commands as $cmd => $meta) {
                $baseName = explode(' ', $cmd)[0];
                if ($baseName === $target || $cmd === $target) {
                    echo ConsoleColor::YELLOW . "[{$group}]\n" . ConsoleColor::RESET;
                    echo ConsoleColor::GREEN . "  {$cmd}\n" . ConsoleColor::RESET;
                    echo ConsoleColor::WHITE . "  {$meta['summary']}\n" . ConsoleColor::RESET;

                    foreach ($meta['details'] ?? [] as $line) {
                        echo "    - {$line}\n";
                    }

                    if (!empty($meta['warning'])) {
                        echo ConsoleColor::RED . "    [WARNING] {$meta['warning']}\n" . ConsoleColor::RESET;
                    }

                    foreach ($meta['examples'] ?? [] as $ex) {
                        echo ConsoleColor::CYAN . "    ตัวอย่าง: {$ex}\n" . ConsoleColor::RESET;
                    }
                    return;
                }
            }
        }

        echo ConsoleColor::RED . "ไม่พบคำสั่ง: {$target}\n" . ConsoleColor::RESET;
    }

    /**
     * @return array<string, array<string, array{
     *     summary: string,
     *     details?: list<string>,
     *     examples?: list<string>,
     *     warning?: string
     * }>>
     */
    private function commands(): array
    {
        return [
            'ตรวจสอบระบบ' => [
                'check' => [
                    'summary' => 'ตรวจสอบความพร้อมของระบบและสภาพแวดล้อม',
                    'details' => [
                        'PHP version และ extensions',
                        'Composer dependencies',
                        'ไฟล์และโฟลเดอร์จำเป็น',
                        'Permissions ของ storage/',
                        'Configuration files (.env)',
                    ],
                    'examples' => ['php console check (แนะนำหลัง git clone ครั้งแรก)'],
                ],
            ],
            'ตั้งค่าและคอนฟิก' => [
                'setup' => [
                    'summary' => 'ตั้งค่าโปรเจค',
                    'details' => [
                        'เปลี่ยนชื่อโปรเจค', 
                        'สร้าง .env และ APP_KEY', 
                        'ตั้งค่า DB', 
                        'จัดการ Git'
                    ],
                    'examples' => ['php console setup'],
                ],
                'serve' => [
                    'summary' => 'เริ่มเซิร์ฟเวอร์เพื่อพัฒนา (default: localhost:8000)',
                    'examples' => [
                        'php console serve', 
                        'php console serve [host] [port]'
                    ],
                ],
                'key:generate' => [
                    'summary' => 'สร้าง APP_KEY ใหม่สำหรับเข้ารหัสใน .env',
                    'examples' => [
                        'php console key:generate',
                        'php console k:g'
                    ],
                ],
            ],
            'จัดการฐานข้อมูล' => [
                'db:show' => [
                    'summary' => 'แสดงรายการตารางในฐานข้อมูล',
                    'examples' => ['php console db:show', 'php console d:s'],
                ],
                'db:table <table_name>' => [
                    'summary' => 'แสดงโครงสร้างตาราง (columns, indexes, relations)',
                    'examples' => ['php console db:table users', 'php console d:t users'],
                ],
            ],
            'Database Migrations' => [
                'migrate [--path=module]' => [
                    'summary' => 'รัน migrations ทั้งหมดหรือเฉพาะ module',
                    'examples' => [
                        'php console migrate', 
                        'php console migrate --path=core'
                    ],
                ],
                'migrate:rollback [n]' => [
                    'summary' => 'ย้อนกลับ migration ตามจำนวน batch',
                    'examples' => [
                        'php console migrate:rollback', 
                        'php console migrate:rollback 3',
                        'php console m:r',
                        'php console m:r 3'
                    ],
                ],
                'migrate:batch' => [
                    'summary' => 'แสดงรายการ batch migrations ที่มีอยู่',
                    'examples' => ['php console migrate:batch', 'php console m:b'],
                ],
                'migrate:fresh' => [
                    'summary' => 'ลบตารางทั้งหมดและรัน migrations ใหม่',
                    'warning' => 'จะลบข้อมูลทั้งหมด!',
                    'examples' => ['php console migrate:fresh', 'php console m:f'],
                ],
                'migrate:reset' => [
                    'summary' => 'Rollback migrations ทั้งหมด',
                    'examples' => ['php console migrate:reset', 'php console migrate:reset --force', 'php console m:reset', 'php console m:reset --force'],
                ],
                'migrate:refresh [--seed]' => [
                    'summary' => 'Reset และ migrate ใหม่ทั้งหมด',
                    'examples' => ['php console migrate:refresh', 'php console migrate:refresh --seed', 'php console m:refresh', 'php console m:refresh --seed'],
                ],
                'migrate:status' => [
                    'summary' => 'แสดงสถานะ migrations (รันแล้ว/ยังไม่รัน)', 
                    'examples' => ['php console migrate:status', 'php console m:s']
                ],
                'migrate:create <name> [module]' => [
                    'summary' => 'สร้างไฟล์ migration ใหม่',
                    'examples' => [
                        'php console migrate:create create_posts_table',
                        'php console migrate:create create_posts_table blog',
                        'php console m:c create_posts_table',
                        'php console m:c create_posts_table blog',
                    ],
                ],
                'migrate:modules' => [
                    'summary' => 'แสดงรายการ migration modules ที่มี',
                    'examples' => ['php console migrate:modules', 'php console m:modules']
                ],
            ],
            'Database Seeding' => [
                'seed [SeederName]' => [
                    'summary' => 'รัน seeders เพื่อเพิ่มข้อมูลตัวอย่าง',
                    'examples' => ['php console seed', 'php console seed UserSeeder'],
                ],
                'seed:show' => [
                    'summary' => 'แสดงรายการ seeder ที่มีอยู่',
                    'examples' => ['php console seed:show', 'php console s:show']
                ],
            ],
            'สร้างโค้ดอัตโนมัติ' => [
                'make:controller <name>' => [
                    'summary' => 'สร้าง Controller class ใหม่',
                    'examples' => [
                        'php console make:controller UserController',
                        'php console m:controller UserController'
                    ]
                ],
                'make:model <name>' => [
                    'summary' => 'สร้าง Model class ใหม่',
                    'examples' => ['php console make:model User', 'php console m:model User']
                ],
                'make:middleware <name>' => [
                    'summary' => 'สร้าง Middleware class ใหม่',
                    'examples' => ['php console make:middleware AuthMiddleware', 'php console m:middleware AuthMiddleware']
                ],
                'make:seeder <name>' => [
                    'summary' => 'สร้าง Seeder class ใหม่',
                    'examples' => ['php console make:seeder UserSeeder', 'php console m:seeder UserSeeder']
                ],
                'make:test <name> [--unit|--feature]' => [
                    'summary' => 'สร้าง Test class ใหม่',
                    'examples' => [
                        'php console make:test StringHelperTest --unit',
                        'php console make:test UserRegistrationTest --feature',
                        'php console m:test StringHelperTest --unit',
                        'php console m:test UserRegistrationTest --feature'
                    ],
                ],
            ],
            'Routes, Cache และ Optimization' => [
                'route:list' => [
                    'summary' => 'แสดงรายการ routes ทั้งหมด',
                    'examples' => ['php console route:list', 'php console r:list']
                ],
                'cache:clear' => [
                    'summary' => 'ลบ cache ทั้งหมด',
                    'examples' => ['php console cache:clear', 'php console c:clear']
                ],
                'cache:clear-expired' => [
                    'summary' => 'ลบ cache ที่หมดอายุเท่านั้น',
                    'examples' => ['php console cache:clear-expired', 'php console c:clear-expired']
                ],
                'cache:warm' => [
                    'summary' => 'เตรียม cache ล่วงหน้า (routes + config)',
                    'examples' => ['php console cache:warm', 'php console c:warm']
                ],
                'config:cache' => [
                    'summary' => 'Cache configuration files',
                    'examples' => ['php console config:cache', 'php console c:config']
                ],
                'optimize' => [
                    'summary' => 'เพิ่มประสิทธิภาพสำหรับ production (clear + route cache + flags)',
                    'examples' => ['php console optimize']
                ],
                'optimize:clear' => [
                    'summary' => 'ลบ optimization caches (กลับสู่ dev mode)',
                    'examples' => ['php console optimize:clear', 'php console o:clear']
                ],
            ],
            'Logs และ Maintenance' => [
                'log:clear' => [
                    'summary' => 'ลบไฟล์ log ทั้งหมด หรือระบุโฟลเดอร์/ชื่อ/pattern',
                    'examples' => [
                        'php console log:clear',
                        'php console log:clear --force app.log 2026-01-20.log',
                        "php console log:clear test '*.log'",
                        'php console l:clear',
                    ],
                ],
                'log:prune' => [
                    'summary' => 'ลบไฟล์ log เก่าตาม LOG_RETENTION_DAYS (แบบวันปฏิทิน)',
                    'examples' => [
                        'php console log:prune', 
                        'php console log:prune test',
                        'php console l:prune test'
                    ],
                ],
                'log:show' => [
                    'summary' => 'แสดงรายการไฟล์ในโฟลเดอร์ logs',
                    'examples' => ['php console log:show', 'php console log:show test', 'php console l:show'],
                ],
                'log:tail [lines] [filename]' => [
                    'summary' => 'แสดง log บรรทัดล่าสุด (default: 50)',
                    'examples' => ['php console log:tail', 'php console log:tail 100', 'php console log:tail 200 app.log', 'php console l:tail'],
                ],
                'down' => ['summary' => 'เปิด Maintenance Mode'],
                'up' => ['summary' => 'ปิด Maintenance Mode'],
            ],
            'Testing' => [
                'test [options]' => [
                    'summary' => 'รัน PHPUnit tests ทั้งหมด',
                    'examples' => ['php console test', 'php console test --filter TestName'],
                ],
                'test:unit' => [
                    'summary' => 'รัน Unit tests อย่างเดียว (เร็ว, ไม่ต้องการ DB)',
                    'examples' => ['php console test:unit', 'php console t:u'],
                ],
                'test:feature' => [
                    'summary' => 'รัน Feature tests อย่างเดียว (ทดสอบระบบเต็มรูปแบบ)',
                    'examples' => ['php console test:feature', 'php console t:f'],
                ],
            ],
        ];
    }
}