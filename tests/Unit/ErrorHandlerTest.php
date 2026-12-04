<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\ErrorHandler;
use App\Middleware\Systems\MaintenanceMiddleware;
use Tests\TestCase;

final class ErrorHandlerTest extends TestCase
{
    public function testWebErrorsKeepStatusAndEscapeCustomMessage(): void
    {
        $_SERVER['REQUEST_URI'] = '/example';

        foreach ([403, 404, 405, 422, 503] as $code) {
            $response = ErrorHandler::response($code, '<script>custom</script>');
            self::assertSame($code, $response->getStatusCode());
            self::assertStringContainsString('HTTP ' . $code, $response->getBody());
            self::assertStringContainsString('&lt;script&gt;custom&lt;/script&gt;', $response->getBody());
            self::assertStringNotContainsString('<script>custom</script>', $response->getBody());
        }
    }

    public function testServerErrorDoesNotExposeMessageInProduction(): void
    {
        $_SERVER['REQUEST_URI'] = '/example';
        Config::set('app.env', 'production');
        Config::set('app.debug', true);
        $response = ErrorHandler::response(500, 'private details');

        self::assertSame(500, $response->getStatusCode());
        self::assertStringContainsString('HTTP 500', $response->getBody());
        self::assertStringNotContainsString('private details', $response->getBody());
    }

    public function testApiRootWithQueryReturnsJsonAndSimilarWebPathDoesNot(): void
    {
        $_SERVER['REQUEST_URI'] = '/api?search=test';
        $api = ErrorHandler::response(404);
        self::assertSame(404, $api->getStatusCode());
        self::assertSame('application/json; charset=UTF-8', $api->getHeaders()['Content-Type']);
        self::assertFalse(json_decode($api->getBody(), true)['success']);

        $_SERVER['REQUEST_URI'] = '/apix?search=test';
        $web = ErrorHandler::response(404);
        self::assertSame('text/html; charset=UTF-8', $web->getHeaders()['Content-Type']);
    }

    public function testMaintenancePageUsesSharedThemeAndEscapesDetails(): void
    {
        $middleware = new MaintenanceMiddleware();
        $render = new \ReflectionMethod($middleware, 'getMaintenanceHTML');
        $render->setAccessible(true);
        $html = $render->invoke($middleware, [
            'message' => '<script>maintenance</script>',
            'retry_after' => '<tomorrow>',
        ]);

        self::assertStringContainsString('HTTP 503', $html);
        self::assertStringContainsString('&lt;script&gt;maintenance&lt;/script&gt;', $html);
        self::assertStringContainsString('&lt;tomorrow&gt;', $html);
        self::assertStringNotContainsString('<script>maintenance</script>', $html);
    }
}
