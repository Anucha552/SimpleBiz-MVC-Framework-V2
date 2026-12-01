<?php
declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;

final class HybridSpaTemplateContractTest extends TestCase
{
    public function testMainLayoutContainsSpaRootAndScripts(): void
    {
        $layoutPath = dirname(__DIR__, 2) . '/app/Views/layouts/main.php';
        $contents = file_get_contents($layoutPath);

        $this->assertLayoutContainsSpaContract($contents);
        $this->assertStringContainsString('data-spa-form data-spa-target="#app-content"', (string) $contents);
        $this->assertStringContainsString('data-spa-loading="#app-content"', (string) $contents);
        $this->assertStringContainsString('data-spa-disabled', (string) $contents);
        $this->assertStringContainsString('data-spa-scroll="top"', (string) $contents);
    }

    public function testStarterLayoutContainsSpaRootAndScripts(): void
    {
        $layoutPath = dirname(__DIR__, 2) . '/app/Views/layouts/starter.php';
        $contents = file_get_contents($layoutPath);

        $this->assertLayoutContainsSpaContract($contents);
    }

    public function testStarterMinimalLayoutContainsSpaRootAndScripts(): void
    {
        $layoutPath = dirname(__DIR__, 2) . '/app/Views/layouts/starter-minimal.php';
        $contents = file_get_contents($layoutPath);

        $this->assertLayoutContainsSpaContract($contents);
    }

    private function assertLayoutContainsSpaContract($contents): void
    {
        $this->assertIsString($contents);
        $this->assertStringContainsString('id="app-content"', $contents);
        $this->assertStringContainsString('csrfMeta()', $contents);
        $this->assertStringContainsString("assets/js/spa/ui.js", $contents);
        $this->assertStringContainsString("assets/js/spa/core.js", $contents);
        $this->assertStringContainsString("assets/js/spa/loader.js", $contents);
        $this->assertStringContainsString("assets/js/spa/router.js", $contents);
        $this->assertStringContainsString("assets/js/spa/forms.js", $contents);
        $this->assertStringContainsString("assets/js/spa/api.js", $contents);
        $this->assertStringContainsString("assets/js/spa/index.js", $contents);
    }

    public function testEmployeesIndexContainsSpaLoadAndSpaActions(): void
    {
        $viewPath = dirname(__DIR__, 2) . '/app/Views/employees/index.php';
        $contents = file_get_contents($viewPath);

        $this->assertIsString($contents);
        $this->assertStringContainsString('data-spa-load', $contents);
        $this->assertStringContainsString('data-spa-target="#employee-table"', $contents);
        $this->assertStringContainsString('data-spa-swap="innerHTML"', $contents);
        $this->assertStringContainsString('data-spa-loading="#employee-table"', $contents);
        $this->assertStringContainsString('data-spa-form data-spa-target="#app-content"', $contents);
        $this->assertStringContainsString('data-spa-confirm="คุณแน่ใจหรือไม่ว่าต้องการลบพนักงานนี้?"', $contents);
        $this->assertStringContainsString('data-spa data-spa-scroll="top">ดูรายละเอียด', $contents);
    }
}
