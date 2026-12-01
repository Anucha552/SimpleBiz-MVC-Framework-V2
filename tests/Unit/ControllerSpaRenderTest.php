<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Controller;
use App\Core\Response;
use Tests\TestCase;

final class ControllerSpaRenderTest extends TestCase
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
            'REQUEST_URI' => '/employees',
        ];
    }

    public function testResponseViewUsesLayoutForNormalRequest(): void
    {
        $controller = new TestSpaController();

        $response = $controller->renderTestView(false);
        $body = $response->getBody();

        $this->assertStringContainsString('LAYOUT-BEGIN', $body);
        $this->assertStringContainsString('CONTENT:Hello, Hybrid!', $body);
    }

    public function testResponseViewFallsBackToLayoutWhenPartialIsEmpty(): void
    {
        $controller = new TestSpaController();

        $response = $controller->renderTestView(true);
        $body = $response->getBody();

        $this->assertStringContainsString('LAYOUT-BEGIN', $body);
        $this->assertStringContainsString('CONTENT:Hello, Hybrid!', $body);
    }

    public function testResponseViewSkipsLayoutForSpaWhenViewHasDirectOutput(): void
    {
        $controller = new TestSpaController();

        $response = $controller->renderDirectView(true);
        $body = $response->getBody();

        $this->assertStringNotContainsString('LAYOUT-BEGIN', $body);
        $this->assertSame('DIRECT:Hybrid', trim($body));
    }
}

final class TestSpaController extends Controller
{
    public function renderTestView(bool $spa): Response
    {
        if ($spa) {
            $_SERVER['HTTP_X_SIMPLEBIZ_SPA'] = '1';
        } else {
            unset($_SERVER['HTTP_X_SIMPLEBIZ_SPA']);
        }

        return $this->responseView('_test/hello', [
            'name' => 'Hybrid',
            'title' => 'Hybrid Mode',
        ], '_test_layout');
    }

    public function renderDirectView(bool $spa): Response
    {
        if ($spa) {
            $_SERVER['HTTP_X_SIMPLEBIZ_SPA'] = '1';
        } else {
            unset($_SERVER['HTTP_X_SIMPLEBIZ_SPA']);
        }

        return $this->responseView('_test/direct', [
            'name' => 'Hybrid',
        ], '_test_layout');
    }
}
