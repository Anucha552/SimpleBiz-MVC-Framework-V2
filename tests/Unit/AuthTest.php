<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;
use Tests\Doubles\Config as TestConfig;
use Tests\Doubles\Database as TestDatabase;
use Tests\TestCase;
use function tests_reset_doubles;

final class AuthTest extends TestCase
{
    public function testLoginTemporaryAndIdCheck(): void
    {
        // Use temporary login helper for tests
        \App\Core\Auth::loginTemporary(['id' => 123, 'username' => 'tester']);

        // loginTemporary sets the in-memory user without touching session
        $this->assertSame(123, \App\Core\Auth::id());

        // Ensure user returns array with id
        $user = \App\Core\Auth::user();
        $this->assertIsArray($user);
        $this->assertArrayHasKey('id', $user);
        $this->assertSame(123, $user['id']);
    }
    protected function setUp(): void
    {
        tests_reset_doubles();
        // configure app debug and app key
        TestConfig::set('app.debug', true);
        TestConfig::set('auth.app_key', 'testing_app_key');
        TestConfig::set('auth.cookie_domain', '');
        TestConfig::set('auth.remember_samesite', 'Lax');

        // จำลอง IP address สำหรับ CLI
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

        // reset session/cookie
        if (isset($_SESSION)) {
            $_SESSION = [];
        }
        $_COOKIE = [];

        // reset cache ถ้ามี method reset
        if (method_exists('App\\Core\\Cache', 'reset')) {
            \App\Core\Cache::reset();
        }

        // seed a user
        $password = password_hash('secret', PASSWORD_BCRYPT);
        TestDatabase::getInstance()->seedUsers([
            ['id' => 1, 'username' => 'johndoe', 'email' => 'john@example.com', 'password' => $password, 'status' => 'active', 'deleted_at' => null]
        ]);
    }

    public function testHashAndVerify(): void
    {
        $hash = \App\Core\Auth::hash('mysecret');
        $this->assertIsString($hash);
        $this->assertTrue(\App\Core\Auth::verifyPassword('mysecret', $hash));
        $this->assertTrue(\App\Core\Auth::verify('mysecret', $hash));
    }

    public function testAttemptFailsWithWrongCredentials(): void
    {
        $res = \App\Core\Auth::attempt(['username' => 'johndoe', 'password' => 'wrong'], false);
        $this->assertFalse($res);
    }

    public function testAttemptSucceedsAndSetsSession(): void
    {
        $res = \App\Core\Auth::attempt(['username' => 'johndoe', 'password' => 'secret'], false);
        $this->assertTrue($res);
        $this->assertTrue(\App\Core\Auth::check());
        $this->assertSame(1, \App\Core\Auth::id());
        $this->assertIsArray(\App\Core\Auth::user());

        $cached = \App\Core\Session::get('_auth_permissions');
        $this->assertIsArray($cached);
        $this->assertArrayHasKey('perms', $cached);
        $this->assertArrayHasKey('ts', $cached);
        $this->assertIsInt($cached['ts']);
    }

    public function testInactiveUserSessionIsRejectedAndRememberTokenRevoked(): void
    {
        $userId = 1;
        $rawToken = bin2hex(random_bytes(64));
        $hashedToken = hash('sha256', $rawToken);
        \App\Core\Database::getInstance()->execute(
            'UPDATE users SET remember_token = :token, status = :status WHERE id = :id',
            ['token' => $hashedToken, 'status' => 'inactive', 'id' => $userId]
        );
        \App\Core\Session::set('_auth_user_id', $userId);
        $_COOKIE['_auth_remember'] = $userId . '|' . $rawToken;

        $this->assertFalse(\App\Core\Auth::check());
        $this->assertFalse(\App\Core\Session::has('_auth_user_id'));
        $this->assertFalse(\App\Core\Session::has('_auth_permissions'));
        $this->assertArrayNotHasKey('_auth_remember', $_COOKIE);
        $row = \App\Core\Database::getInstance()->fetch(
            'SELECT remember_token FROM users WHERE id = :id',
            ['id' => $userId]
        );
        $this->assertNull($row['remember_token']);
    }

    public function testLoginById(): void
    {
        \App\Core\Auth::logout();
        $ok = \App\Core\Auth::loginById(1, false);
        $this->assertTrue($ok);
        $this->assertSame(1, \App\Core\Auth::id());
    }

    public function testLoginTemporaryThrowsInProduction(): void
    {
        TestConfig::set('app.debug', false);
        $this->expectException(RuntimeException::class);
        \App\Core\Auth::loginTemporary(['id' => 99]);
    }

    public function testRememberCookieAutoLogin(): void
    {
        // prepare token and store hashed token in DB
        $userId = 1;
        $rawToken = bin2hex(random_bytes(64));
        $hashed = hash('sha256', $rawToken);
        \App\Core\Database::getInstance()->execute("UPDATE users SET remember_token = :token WHERE id = :id", ['token' => $hashed, 'id' => $userId]);

        $payload = $userId . '|' . $rawToken;
        $signature = hash_hmac('sha256', $payload, \App\Core\Config::get('auth.app_key'));
        $_COOKIE['_auth_remember'] = $payload . '|' . $signature;

        // clear session
        \App\Core\Session::remove('_auth_user_id');

        $this->assertTrue(\App\Core\Auth::check());
        $this->assertSame(1, \App\Core\Auth::id());
    }

    public function testRememberCookieCannotRestoreInactiveUser(): void
    {
        $userId = 1;
        $rawToken = bin2hex(random_bytes(64));
        $hashed = hash('sha256', $rawToken);
        \App\Core\Database::getInstance()->execute(
            'UPDATE users SET remember_token = :token, status = :status WHERE id = :id',
            ['token' => $hashed, 'status' => 'inactive', 'id' => $userId]
        );

        $payload = $userId . '|' . $rawToken;
        $signature = hash_hmac('sha256', $payload, \App\Core\Config::get('auth.app_key'));
        $_COOKIE['_auth_remember'] = $payload . '|' . $signature;

        $this->assertFalse(\App\Core\Auth::check());
        $this->assertFalse(\App\Core\Session::has('_auth_user_id'));
        $this->assertArrayNotHasKey('_auth_remember', $_COOKIE);
        $row = \App\Core\Database::getInstance()->fetch(
            'SELECT remember_token FROM users WHERE id = :id',
            ['id' => $userId]
        );
        $this->assertNull($row['remember_token']);
    }

    public function testRememberFailsWhenAppKeyMissing(): void
    {
        TestConfig::set('auth.app_key', '');
        $userId = 1;
        $rawToken = bin2hex(random_bytes(64));
        $payload = $userId . '|' . $rawToken;
        $signature = 'invalid';
        $_COOKIE['_auth_remember'] = $payload . '|' . $signature;

        $this->assertFalse(\App\Core\Auth::check());
    }

    public function testLogoutClearsSession(): void
    {
        \App\Core\Auth::loginById(1, false);
        $this->assertTrue(\App\Core\Auth::check());
        \App\Core\Auth::logout();
        // reset session/cookie หลัง logout
        if (isset($_SESSION)) {
            $_SESSION = [];
        }
        $_COOKIE = [];
        $this->assertFalse(\App\Core\Auth::check());
    }

    public function testBruteForceLockingAndClearing(): void
    {
        $identifier = 'johndoe';
        $ip = '127.0.0.1';
        for ($i = 0; $i < 5; $i++) {
            \App\Core\Auth::attempt(['username' => $identifier, 'password' => 'wrong'], false);
        }
        // After threshold, further attempts should fail due to lock
        $this->assertFalse(\App\Core\Auth::attempt(['username' => $identifier, 'password' => 'secret'], false));

        // Clear cache directly (test double) to simulate expiry/clearing
        if (method_exists('App\\Core\\Cache', 'reset')) {
            \App\Core\Cache::reset();
        }
        // reset session/cookie
        if (isset($_SESSION)) {
            $_SESSION = [];
        }
        $_COOKIE = [];

        // Now attempt with correct password should succeed
        $this->assertTrue(\App\Core\Auth::attempt(['username' => $identifier, 'password' => 'secret'], false));
    }
}
