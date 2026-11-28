<?php

declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;

final class LoggingConfigTest extends TestCase
{
    /** @var array<string, string|null> */
    private array $backup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->backup = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->backup as $key => $value) {
            if ($value === null) {
                putenv($key . '=');
                unset($_ENV[$key], $_SERVER[$key]);
                continue;
            }

            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::tearDown();
    }

    public function testProductionForcesSensitiveAndNoisyFlagsOff(): void
    {
        $this->setEnv('APP_ENV', 'production');
        $this->setEnv('LOG_DETAILED', 'true');
        $this->setEnv('LOG_REQUEST_BODY', 'true');
        $this->setEnv('LOG_REQUEST_INCOMING', 'true');
        $this->setEnv('LOG_VIEW_INFO', 'true');
        $this->setEnv('LOG_REQUEST_COMPLETED_SUCCESS', 'false');

        $config = require __DIR__ . '/../../config/logging.php';

        $this->assertFalse($config['detailed']);
        $this->assertFalse($config['request_body']);
        $this->assertFalse($config['request_incoming']);
        $this->assertFalse($config['view_info']);
        $this->assertFalse($config['request_completed_success']);
    }

    public function testNonProductionRespectsLoggingFlagsFromEnvironment(): void
    {
        $this->setEnv('APP_ENV', 'local');
        $this->setEnv('LOG_REQUEST_INCOMING', 'false');
        $this->setEnv('LOG_VIEW_INFO', 'false');
        $this->setEnv('LOG_REQUEST_COMPLETED_SUCCESS', 'false');

        $config = require __DIR__ . '/../../config/logging.php';

        $this->assertFalse($config['request_incoming']);
        $this->assertFalse($config['view_info']);
        $this->assertFalse($config['request_completed_success']);
    }

    private function setEnv(string $key, string $value): void
    {
        if (!array_key_exists($key, $this->backup)) {
            $current = getenv($key);
            $this->backup[$key] = $current === false ? null : $current;
        }

        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}
