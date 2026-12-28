<?php

/**
 * คลาสนี้ใช้จัดการโมดูลในแอปพลิเคชัน
 * 
 * จุดประสงค์: ดึงรายชื่อโมดูลที่เปิดใช้งานและลงทะเบียนโมดูลเหล่านั้น
 */

namespace App\Core;

use RuntimeException;

final class ModuleManager
{
    /**
     * ดึงรายชื่อ Module ที่เปิดใช้งาน
     *
     * @return array
     */
    public function enabledModules(): array
    {
        $configPath = __DIR__ . '/../../config/modules.php';

        if (!file_exists($configPath)) {
            return [];
        }

        $modules = require $configPath;

        if (!is_array($modules)) {
            return [];
        }

        $normalized = [];

        foreach ($modules as $moduleClass) {
            if (is_string($moduleClass) && $moduleClass !== '') {
                $normalized[] = $moduleClass;
            }
        }

        return $normalized;
    }

    /**
     * ลงทะเบียน Module ที่เปิดใช้งาน
     *
     * รองรับ Module แบบเดิมและแบบแยก Web/API
     *
     * @param Router $router
     * @return void
     */
    public function registerEnabled(Router $router): void
    {
        $mode = $this->getAppMode();

        foreach ($this->enabledModules() as $moduleClass) {

            if (!class_exists($moduleClass)) {
                throw new RuntimeException(
                    "Module class not found: {$moduleClass}"
                );
            }

            $module = new $moduleClass();

            // Module แบบแยก Web และ API
            if ($module instanceof SeparatedModuleInterface) {

                if ($mode === 'web' || $mode === 'hybrid') {
                    $module->registerWeb($router);
                }

                if ($mode === 'api' || $mode === 'hybrid') {
                    $module->registerApi($router);
                }

                continue;
            }

            // Module แบบเดิม เพื่อรักษา Backward Compatibility
            if ($module instanceof ModuleInterface) {
                $module->register($router);
                continue;
            }

            throw new RuntimeException(
                "Module must implement ModuleInterface or "
                . "SeparatedModuleInterface: {$moduleClass}"
            );
        }
    }

    /**
     * อ่าน APP_MODE จาก Environment
     *
     * @return string
     * @throws RuntimeException
     */
    private function getAppMode(): string
    {
        $mode = $_ENV['APP_MODE']
            ?? getenv('APP_MODE')
            ?: 'hybrid';

        $mode = strtolower(trim($mode));

        if (!in_array($mode, ['web', 'api', 'hybrid'], true)) {
            throw new RuntimeException(
                "Invalid APP_MODE: {$mode}"
            );
        }

        return $mode;
    }
}
