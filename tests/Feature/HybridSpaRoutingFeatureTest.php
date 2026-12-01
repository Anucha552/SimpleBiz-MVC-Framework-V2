<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Router;
use Tests\TestCase;

final class HybridSpaRoutingFeatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $_GET = [];
        $_POST = [];
        $_COOKIE = [];
        $_FILES = [];
        $_SERVER = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/',
            'SCRIPT_NAME' => '/index.php',
            'HTTP_HOST' => 'localhost',
        ];
    }

    public function testMpaRequestRendersWithLayout(): void
    {
        $_SERVER['REQUEST_URI'] = '/hybrid/layout';

        $router = new Router();
        $router->get('/hybrid/layout', HybridTestController::class . '@layoutView');

        ob_start();
        $router->dispatch();
        $output = ob_get_clean();

        $this->assertIsString($output);
        $this->assertStringContainsString('LAYOUT-BEGIN', $output);
        $this->assertStringContainsString('CONTENT:Hello, Hybrid!', $output);
    }

    public function testSpaRequestRendersDirectPartialWithoutLayout(): void
    {
        $_SERVER['REQUEST_URI'] = '/hybrid/direct';
        $_SERVER['HTTP_X_SIMPLEBIZ_SPA'] = '1';

        $router = new Router();
        $router->get('/hybrid/direct', HybridTestController::class . '@directView');

        ob_start();
        $router->dispatch();
        $output = ob_get_clean();

        $this->assertIsString($output);
        $this->assertStringNotContainsString('LAYOUT-BEGIN', $output);
        $this->assertSame('DIRECT:Hybrid', trim($output));
    }

    public function testSpaRequestFallsBackToLayoutWhenViewIsSectionOnly(): void
    {
        $_SERVER['REQUEST_URI'] = '/hybrid/layout';
        $_SERVER['HTTP_X_SIMPLEBIZ_SPA'] = '1';

        $router = new Router();
        $router->get('/hybrid/layout', HybridTestController::class . '@layoutView');

        ob_start();
        $router->dispatch();
        $output = ob_get_clean();

        $this->assertIsString($output);
        $this->assertStringContainsString('LAYOUT-BEGIN', $output);
        $this->assertStringContainsString('CONTENT:Hello, Hybrid!', $output);
    }
}

final class HybridTestController extends Controller
{
    public function layoutView(): Response
    {
        return $this->responseView('_test/hello', [
            'name' => 'Hybrid',
            'title' => 'Hybrid Mode',
        ], '_test_layout');
    }

    public function directView(): Response
    {
        return $this->responseView('_test/direct', [
            'name' => 'Hybrid',
        ], '_test_layout');
    }
}
