<?php
declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;

final class SpaJsBehaviorContractTest extends TestCase
{
    public function testCoreContainsSpaIgnoreGuard(): void
    {
        $corePath = dirname(__DIR__, 2) . '/public/assets/js/spa/core.js';
        $contents = file_get_contents($corePath);

        $this->assertIsString($contents);
        $this->assertStringContainsString("hasAttribute('data-spa-ignore')", $contents);
    }

    public function testRouterContainsSpaReplaceFlow(): void
    {
        $routerPath = dirname(__DIR__, 2) . '/public/assets/js/spa/router.js';
        $contents = file_get_contents($routerPath);

        $this->assertIsString($contents);
        $this->assertStringContainsString("hasAttribute('data-spa-replace')", $contents);
        $this->assertStringContainsString('replaceHistory: !isPartialLoad && replaceHistory', $contents);
    }

    public function testLoaderUsesReplaceStateWhenReplaceHistoryEnabled(): void
    {
        $loaderPath = dirname(__DIR__, 2) . '/public/assets/js/spa/loader.js';
        $contents = file_get_contents($loaderPath);

        $this->assertIsString($contents);
        $this->assertStringContainsString('window.history.replaceState(', $contents);
        $this->assertStringContainsString('if (replaceHistory)', $contents);
    }

    public function testCoreContainsConfirmLoadingDisabledScrollAndSwapContracts(): void
    {
        $corePath = dirname(__DIR__, 2) . '/public/assets/js/spa/core.js';
        $contents = file_get_contents($corePath);

        $this->assertIsString($contents);
        $this->assertStringContainsString("hasAttribute('data-spa-confirm')", $contents);
        $this->assertStringContainsString("getAttribute('data-spa-loading')", $contents);
        $this->assertStringContainsString("hasAttribute('data-spa-disabled')", $contents);
        $this->assertStringContainsString("getAttribute('data-spa-scroll')", $contents);
        $this->assertStringContainsString("getAttribute('data-spa-swap')", $contents);
    }

    public function testLoaderAppliesSwapModesAndLoadingState(): void
    {
        $loaderPath = dirname(__DIR__, 2) . '/public/assets/js/spa/loader.js';
        $contents = file_get_contents($loaderPath);

        $this->assertIsString($contents);
        $this->assertStringContainsString("if (swapMode === 'outerHTML')", $contents);
        $this->assertStringContainsString("if (swapMode === 'beforebegin')", $contents);
        $this->assertStringContainsString("if (swapMode === 'afterend')", $contents);
        $this->assertStringContainsString('root.setElementLoading(loadingSelector, true);', $contents);
        $this->assertStringContainsString('root.setElementLoading(loadingSelector, false);', $contents);
    }

    public function testFormsUseConfirmAndDisabledFlow(): void
    {
        $formsPath = dirname(__DIR__, 2) . '/public/assets/js/spa/forms.js';
        $contents = file_get_contents($formsPath);

        $this->assertIsString($contents);
        $this->assertStringContainsString('if (!root.confirmAction(form))', $contents);
        $this->assertStringContainsString("form.setAttribute('data-spa-busy', '1')", $contents);
        $this->assertStringContainsString("form.removeAttribute('data-spa-busy')", $contents);
    }
}
