<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use Tests\TestCase;

final class AuthMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_GET = [];
        $_POST = [];
        $_SERVER = ['REQUEST_URI' => '/my-drive?sort=name', 'REQUEST_METHOD' => 'GET'];
        $_COOKIE = [];
    }

    public function testSpaAuthenticationFailureReturnsMarked401(): void
    {
        Config::set('auth.auth_redirect_to', '/signin');
        $_SERVER['HTTP_X_SIMPLEBIZ_SPA'] = '1';

        $result = (new AuthMiddleware())->handle(new Request());

        self::assertInstanceOf(Response::class, $result);
        self::assertSame(401, $result->getStatusCode());
        self::assertSame('1', $result->getHeaders()['X-SimpleBiz-Auth-Required']);
        self::assertSame('/signin', $result->getHeaders()['X-SimpleBiz-Auth-Redirect']);
        self::assertSame('/my-drive', Session::get('auth.intended'));
    }

    public function testWebAndApiRequestsKeepTheirExistingResponses(): void
    {
        $middleware = new AuthMiddleware();
        $web = $middleware->handle();
        self::assertInstanceOf(Response::class, $web);
        self::assertSame(302, $web->getStatusCode());
        self::assertSame('/login', $web->getHeaders()['Location']);

        $_SERVER['REQUEST_URI'] = '/api/files';
        $_SERVER['HTTP_X_SIMPLEBIZ_SPA'] = '1';
        $api = $middleware->handle();
        self::assertInstanceOf(Response::class, $api);
        self::assertSame(401, $api->getStatusCode());
        self::assertArrayNotHasKey('X-SimpleBiz-Auth-Required', $api->getHeaders());
    }
}
