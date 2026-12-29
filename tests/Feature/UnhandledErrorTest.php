<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

final class UnhandledErrorTest extends TestCase
{
    private function runScenario(string $scenario): array
    {
        $script = <<<'PHP'
require 'vendor/autoload.php';
putenv('LOG_ENABLED=false');
ini_set('log_errors', '1');
ini_set('error_log', 'php://stderr');
ini_set('display_errors', '0');
error_reporting(E_ALL);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = match ($scenario) {
    'index_bootstrap_api_query' => '/api/employees?test=1',
    'index_bootstrap' => '/employees',
    default => in_array($scenario, [
        'api',
        'development_api',
        'explicit_api_500',
        'explicit_api_500_development',
    ], true) ? '/api/failure' : '/failure',
};
$_SERVER['SCRIPT_NAME'] = '/index.php';
if (str_starts_with($scenario, 'missing_')) {
    $dir = sys_get_temp_dir() . '/simplebiz-bootstrap-test-' . bin2hex(random_bytes(8));
    mkdir($dir);
    mkdir($dir . '/public');
    mkdir($dir . '/bootstrap');

    copy('public/index.php', $dir . '/public/index.php');

    $bootstrapFiles = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            getcwd() . '/bootstrap',
            FilesystemIterator::SKIP_DOTS
        ),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($bootstrapFiles as $file) {
        $target = $dir . '/bootstrap/' . $bootstrapFiles->getSubPathName();

        if ($file->isDir()) {
            mkdir($target);
            continue;
        }

        copy($file->getPathname(), $target);
    }
    $hasAutoloader = str_starts_with($scenario, 'missing_env');
    if ($hasAutoloader) {
        symlink(getcwd() . '/vendor', $dir . '/vendor');
    }
    $_SERVER['REQUEST_URI'] = str_ends_with($scenario, '_api') ? '/api?test=1' : '/failure';
    if (str_ends_with($scenario, '_unset')) {
        putenv('APP_ENV');
        putenv('APP_DEBUG');
        unset($_ENV['APP_ENV'], $_ENV['APP_DEBUG'], $_SERVER['APP_ENV'], $_SERVER['APP_DEBUG']);
    } else {
        putenv('APP_ENV=' . (str_ends_with($scenario, '_development') ? 'development' : 'production'));
        putenv('APP_DEBUG=true');
    }
    register_shutdown_function(static function () use ($dir): void {
        fwrite(STDERR, "\nSTATUS:" . http_response_code());

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $dir,
                FilesystemIterator::SKIP_DOTS
            ),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            $path = $file->getPathname();

            if ($file->isLink() || $file->isFile()) {
                unlink($path);
            } elseif ($file->isDir()) {
                rmdir($path);
            }
        }

        rmdir($dir);
    });
    require $dir . '/public/index.php';
    return;
}
if (in_array($scenario, ['index_bootstrap', 'index_bootstrap_api_query'], true)) {
    putenv('APP_ENV=production');
    putenv('APP_KEY=test-key-long-enough');
    putenv('DB_CONNECTION=sqlite');
    putenv('DB_DATABASE=composer.json/db.sqlite');
    register_shutdown_function(static function (): void {
        fwrite(STDERR, "\nSTATUS:" . http_response_code());
    });
    require 'public/index.php';
    return;
}
if ($scenario === 'logger_failure') {
    putenv('LOG_ENABLED=true');
    eval('namespace App\Core; class Logger { public function __construct() { throw new \RuntimeException("logger unavailable"); } }');
}
\App\Core\ErrorHandler::register();
if ($scenario !== 'bootstrap') {
    $production = in_array($scenario, ['production', 'api', 'warning', 'fatal', 'user_error', 'logger_failure', 'middleware', 'explicit_api_500', 'explicit_web_500', 'buffer', 'real_logger_failure', 'real_insert_failure', 'throwing_database_logger'], true);
    putenv('APP_ENV=' . ($production ? 'production' : 'development'));
    $debug = $scenario !== 'development_no_debug';
    putenv('APP_DEBUG=' . ($debug ? 'true' : 'false'));
    \App\Core\ErrorHandler::configure($production, $debug);
}
register_shutdown_function(static function (): void {
    fwrite(STDERR, "\nSTATUS:" . http_response_code() . "\nHEADERS:" . json_encode(\App\Core\Response::getLastSentHeaders()));
});
if ($scenario === 'bootstrap') {
    throw new \RuntimeException('bootstrap failure');
}
if (in_array($scenario, ['explicit_api_500', 'explicit_api_500_development', 'explicit_web_500'], true)) {
    \App\Core\ErrorHandler::response(500, 'private database details')->send();
    return;
}
if ($scenario === 'buffer') {
    ob_start(null, 0, PHP_OUTPUT_HANDLER_CLEANABLE | PHP_OUTPUT_HANDLER_FLUSHABLE);
    echo 'partial output';
    \App\Core\ErrorHandler::show(404);
}
if ($scenario === 'real_insert_failure') {
    $pdo = new \PDO('sqlite::memory:');
    $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
    $db = (new \ReflectionClass(\App\Core\Database::class))->newInstanceWithoutConstructor();
    $connection = new \ReflectionProperty(\App\Core\Database::class, 'connection');
    $connection->setAccessible(true);
    $connection->setValue($db, $pdo);
    \App\Core\Model::setConnection($db);
    class ErrorTestModel extends \App\Core\Model {
        protected static string $table = 'missing_table';
        protected static bool $timestamps = false;
    }
    foreach (['insert', 'insertGetId', 'create'] as $method) {
        try {
            if ($method === 'create') {
                ErrorTestModel::create(['value' => 'example']);
            } else {
                (new \App\Core\QueryBuilder($db, 'missing_table'))->$method(['value' => 'example']);
            }
            echo $method . ':returned;';
        } catch (\PDOException $e) {
            echo $method . ':PDOException;';
        }
    }
    return;
}
if ($scenario === 'throwing_database_logger') {
    class ThrowingDatabaseLogger extends \App\Core\Logger {
        public function __construct() {}
        public function info(string $event, array $context = []): void { throw new \RuntimeException('logging failed'); }
        public function error(string $event, array $context = []): void { throw new \RuntimeException('logging failed'); }
    }
    $pdo = new \PDO('sqlite::memory:');
    $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE items (value TEXT)');
    $db = (new \ReflectionClass(\App\Core\Database::class))->newInstanceWithoutConstructor();
    $connection = new \ReflectionProperty(\App\Core\Database::class, 'connection');
    $connection->setAccessible(true);
    $connection->setValue($db, $pdo);
    $loggerProperty = new \ReflectionProperty(\App\Core\Database::class, 'logger');
    $loggerProperty->setAccessible(true);
    $loggerProperty->setValue($db, new ThrowingDatabaseLogger());
    $db->enableQueryLog();
    echo 'affected:' . $db->execute('INSERT INTO items (value) VALUES (?)', ['example']);
    try {
        $db->execute('INSERT INTO missing_table (value) VALUES (?)', ['example']);
    } catch (\PDOException $e) {
        echo ';original-error:' . get_class($e);
    }
    return;
}
if ($scenario === 'real_logger_failure') {
    putenv('LOG_ENABLED=true');
    $dir = sys_get_temp_dir() . '/simplebiz-log-test-' . bin2hex(random_bytes(8));
    mkdir($dir);
    $logPath = $dir . '/' . date('Y-m-d') . '.log';
    mkdir($logPath);
    try {
        $logger = new \App\Core\Logger($dir . '/');
        $pdo = new \PDO('sqlite::memory:');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE items (value TEXT)');
        $db = (new \ReflectionClass(\App\Core\Database::class))->newInstanceWithoutConstructor();
        $connection = new \ReflectionProperty(\App\Core\Database::class, 'connection');
        $connection->setAccessible(true);
        $connection->setValue($db, $pdo);
        $loggerProperty = new \ReflectionProperty(\App\Core\Database::class, 'logger');
        $loggerProperty->setAccessible(true);
        $loggerProperty->setValue($db, $logger);
        $db->enableQueryLog();
        $count = $db->execute('INSERT INTO items (value) VALUES (?)', ['example']);
        echo 'affected:' . $count . ';rows:' . $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
        try {
            $db->execute('INSERT INTO missing_table (value) VALUES (?)', ['example']);
        } catch (\PDOException $e) {
            echo ';original-error:' . get_class($e);
        }
        file_put_contents($dir . '/blocker', 'not a directory');
        $unavailable = new \App\Core\Logger($dir . '/blocker/');
        $unavailable->warning('logger.unavailable');
    } finally {
        if (is_file($dir . '/blocker')) {
            unlink($dir . '/blocker');
        }
        rmdir($logPath);
        rmdir($dir);
    }
    return;
}
if ($scenario === 'warning') {
    @trigger_error('suppressed warning', E_USER_WARNING);
    $value = (string) [];
    echo 'continued:' . $value;
    return;
}
if ($scenario === 'development_warning') {
    $value = (string) [];
    echo $value;
    return;
}
if ($scenario === 'user_error') {
    trigger_error('fatal user error', E_USER_ERROR);
    echo 'continued';
    return;
}
if (in_array($scenario, ['fatal', 'fatal_development'], true)) {
    eval('function error_test_duplicate() {} function error_test_duplicate() {}');
}
class ErrorTestController {
    public function index(): void {
        echo 'partial output';
        throw new \RuntimeException('controller failure <script>alert(1)</script>');
    }
}
class ErrorTestMiddleware extends \App\Core\Middleware {
    public function handle(?\App\Core\Request $request = null): bool|\App\Core\Response {
        throw new \RuntimeException('middleware failure');
    }
}
\App\Core\Session::start();
\App\Core\Session::generateCsrfToken();
$request = new \App\Core\Request();
$request->setResponseHeader('X-Test-Header', 'preserved');
\App\Core\ErrorHandler::setRequest($request);
$router = new \App\Core\Router();
$middleware = $scenario === 'middleware' ? [ErrorTestMiddleware::class] : [];
$router->get($_SERVER['REQUEST_URI'], ErrorTestController::class . '@index', $middleware);
ob_start();
$router->dispatch($request);
PHP;
        $process = proc_open([PHP_BINARY], [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, dirname(__DIR__, 2));
        self::assertIsResource($process);
        fwrite($pipes[0], "<?php\n" . '$scenario = ' . var_export($scenario, true) . ";\n" . $script);
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        return [$output, $errors, $exitCode];
    }

    public function testProductionWarningIsLoggedAndContinues(): void
    {
        [$output, $errors, $exitCode] = $this->runScenario('warning');
        self::assertSame(0, $exitCode);
        self::assertSame('continued:Array', $output);
        self::assertStringContainsString('application.warning', $errors);
        self::assertStringContainsString('Array to string conversion', $errors);
        self::assertStringNotContainsString('suppressed warning', $errors);
    }

    public function testDevelopmentWarningIsReportedAsAnException(): void
    {
        [$output, $errors] = $this->runScenario('development_warning');
        self::assertStringContainsString('Array to string conversion', $output);
        self::assertStringContainsString('application.exception', $errors);
        self::assertStringContainsString('STATUS:500', $errors);
    }

    public function testDevelopmentControllerFailureShowsDetails(): void
    {
        [$output, $errors] = $this->runScenario('development');
        self::assertStringContainsString('HTTP 500 / DEVELOPMENT', $output);
        self::assertStringContainsString('RuntimeException', $output);
        self::assertStringContainsString('controller failure &lt;script&gt;alert(1)&lt;/script&gt;', $output);
        self::assertStringContainsString('Standard input code', $output);
        self::assertStringContainsString('บรรทัด', $output);
        self::assertStringNotContainsString('<script>alert(1)</script>', $output);
        self::assertStringNotContainsString('ทีมงานได้รับแจ้ง', $output);
        self::assertStringNotContainsString('partial output', $output);
        self::assertStringContainsString('application.exception', $errors);
        self::assertStringContainsString('STATUS:500', $errors);
        self::assertStringContainsString('X-Test-Header: preserved', $errors);
        self::assertStringContainsString('X-CSRF-TOKEN:', $errors);
    }

    public function testDevelopmentWithDebugDisabledDoesNotShowDetails(): void
    {
        [$output, $errors] = $this->runScenario('development_no_debug');
        self::assertStringNotContainsString('HTTP 500 / DEVELOPMENT', $output);
        self::assertStringNotContainsString('controller failure', $output);
        self::assertStringNotContainsString('Error Details', $output);
        self::assertStringContainsString('STATUS:500', $errors);
    }

    public function testDevelopmentApiKeepsJsonError(): void
    {
        [$output, $errors] = $this->runScenario('development_api');
        $body = json_decode($output, true);
        self::assertIsArray($body);
        self::assertFalse($body['success']);
        self::assertStringContainsString('controller failure', $body['message']);
        self::assertStringContainsString('STATUS:500', $errors);
    }

    public function testProductionControllerFailureHasGenericWebResponse(): void
    {
        [$output, $errors] = $this->runScenario('production');
        self::assertStringContainsString('HTTP 500', $output);
        self::assertStringNotContainsString('controller failure', $output);
        self::assertStringNotContainsString('partial output', $output);
        self::assertStringContainsString('controller failure', $errors);
        self::assertStringContainsString('STATUS:500', $errors);
        self::assertStringContainsString('X-Test-Header: preserved', $errors);
        self::assertStringContainsString('X-CSRF-TOKEN:', $errors);
    }

    public function testProductionApiFailureKeepsGenericJson(): void
    {
        [$output, $errors] = $this->runScenario('api');
        $body = json_decode($output, true);
        self::assertIsArray($body);
        self::assertFalse($body['success']);
        self::assertStringNotContainsString('controller failure', $output);
        self::assertStringContainsString('STATUS:500', $errors);
        self::assertStringContainsString('X-Test-Header: preserved', $errors);
    }

    public function testFailureBeforeConfigurationUsesSafeFallback(): void
    {
        [$output, $errors] = $this->runScenario('bootstrap');
        self::assertStringContainsString('HTTP 500', $output);
        self::assertStringNotContainsString('bootstrap failure', $output);
        self::assertStringContainsString('bootstrap failure', $errors);
        self::assertStringContainsString('STATUS:500', $errors);
    }

    public function testIndexHandlesDatabaseBootstrapFailure(): void
    {
        if (!is_file(dirname(__DIR__, 2) . '/.env')) {
            self::markTestSkipped('The web entry point requires a .env file.');
        }

        [$output, $errors] = $this->runScenario('index_bootstrap');
        self::assertStringContainsString('HTTP 500', $output);
        self::assertStringContainsString('application.exception', $errors);
        self::assertStringContainsString('STATUS:500', $errors);
    }

    public function testLoggerFailureFallsBackToPhpLog(): void
    {
        [$output, $errors] = $this->runScenario('logger_failure');
        self::assertStringContainsString('HTTP 500', $output);
        self::assertStringNotContainsString('controller failure', $output);
        self::assertStringContainsString('Application logger failed: logger unavailable', $errors);
        self::assertStringContainsString('application.exception', $errors);
        self::assertStringContainsString('controller failure', $errors);
        self::assertStringContainsString('STATUS:500', $errors);
    }

    public function testApiRootWithQueryKeepsJsonOnBootstrapFailure(): void
    {
        if (!is_file(dirname(__DIR__, 2) . '/.env')) {
            self::markTestSkipped('The web entry point requires a .env file.');
        }

        [$output, $errors] = $this->runScenario('index_bootstrap_api_query');
        $body = json_decode($output, true);
        self::assertIsArray($body);
        self::assertFalse($body['success']);
        self::assertStringContainsString('STATUS:500', $errors);
    }

    public function testFatalErrorUsesShutdownHandler(): void
    {
        [$output, $errors] = $this->runScenario('fatal');
        self::assertStringContainsString('HTTP 500', $output);
        self::assertStringContainsString('application.fatal', $errors);
        self::assertStringContainsString('STATUS:500', $errors);
    }

    public function testDevelopmentFatalErrorShowsItsType(): void
    {
        [$output, $errors] = $this->runScenario('fatal_development');
        self::assertStringContainsString('HTTP 500 / DEVELOPMENT', $output);
        self::assertStringContainsString('E_ERROR', $output);
        self::assertStringContainsString('application.fatal', $errors);
        self::assertStringContainsString('STATUS:500', $errors);
    }

    public function testUserErrorStopsProductionRequest(): void
    {
        [$output, $errors] = $this->runScenario('user_error');
        self::assertStringContainsString('HTTP 500', $output);
        self::assertStringNotContainsString('fatal user error', $output);
        self::assertStringContainsString('fatal user error', $errors);
        self::assertStringContainsString('STATUS:500', $errors);
    }

    public function testMiddlewareFailureUsesGlobalHandler(): void
    {
        [$output, $errors] = $this->runScenario('middleware');
        self::assertStringContainsString('HTTP 500', $output);
        self::assertStringNotContainsString('middleware failure', $output);
        self::assertStringContainsString('middleware failure', $errors);
        self::assertStringContainsString('STATUS:500', $errors);
        self::assertStringContainsString('X-Test-Header: preserved', $errors);
    }

    public function testExplicitApiServerErrorHidesDetailsInProduction(): void
    {
        [$output, $errors] = $this->runScenario('explicit_api_500');
        $body = json_decode($output, true);
        self::assertIsArray($body);
        self::assertStringNotContainsString('private database details', $body['message']);
        self::assertStringContainsString('application.error_response', $errors);
        self::assertStringContainsString('private database details', $errors);

        [$output] = $this->runScenario('explicit_api_500_development');
        self::assertSame('private database details', json_decode($output, true)['message']);

        [$output, $errors] = $this->runScenario('explicit_web_500');
        self::assertStringContainsString('HTTP 500', $output);
        self::assertStringNotContainsString('private database details', $output);
        self::assertStringContainsString('application.error_response', $errors);
        self::assertStringContainsString('private database details', $errors);
    }

    public function testShowClearsNonRemovableBufferWithoutHanging(): void
    {
        [$output, $errors, $exitCode] = $this->runScenario('buffer');
        self::assertSame(0, $exitCode);
        self::assertStringContainsString('HTTP 404', $output);
        self::assertStringNotContainsString('partial output', $output);
        self::assertStringContainsString('STATUS:404', $errors);
    }

    public function testRealLoggerFailureDoesNotChangeDatabaseResult(): void
    {
        [$output, $errors, $exitCode] = $this->runScenario('real_logger_failure');
        self::assertSame(0, $exitCode);
        self::assertSame('affected:1;rows:1;original-error:PDOException', $output);
        self::assertStringContainsString('Application logger failed:', $errors);
        self::assertStringContainsString('db.query', $errors);
        self::assertStringContainsString('db.execute_error', $errors);
        self::assertStringContainsString('logger.unavailable', $errors);
    }

    public function testRealInsertFailuresPropagateThroughModel(): void
    {
        [$output, , $exitCode] = $this->runScenario('real_insert_failure');
        self::assertSame(0, $exitCode);
        self::assertSame('insert:PDOException;insertGetId:PDOException;create:PDOException;', $output);
    }

    public function testDatabasePreservesResultsWhenLoggerThrows(): void
    {
        [$output, $errors, $exitCode] = $this->runScenario('throwing_database_logger');
        self::assertSame(0, $exitCode);
        self::assertSame('affected:1;original-error:PDOException', $output);
        self::assertStringContainsString('Database logger failed for db.query', $errors);
        self::assertStringContainsString('Database logger failed for db.execute_error', $errors);
        self::assertStringContainsString('no such table', $errors);
    }

    public function testMissingBootstrapFilesShowSetupForWebAndSafeResponsesForApi(): void
    {
        foreach (['missing_env_web', 'missing_env_development', 'missing_env_unset'] as $scenario) {
            [$output, $errors] = $this->runScenario($scenario);
            self::assertStringContainsString('Setup Required', $output);
            self::assertStringContainsString('ไม่พบไฟล์ .env', $output);
            self::assertStringContainsString('<div class="command">php console setup</div>', $output);
            self::assertStringContainsString('Application bootstrap failed:', $errors);
            self::assertStringContainsString('STATUS:500', $errors);
        }

        foreach (['missing_autoload_web', 'missing_autoload_development', 'missing_autoload_unset'] as $scenario) {
            [$output, $errors] = $this->runScenario($scenario);
            self::assertStringContainsString('Setup Required', $output);
            self::assertStringContainsString('<div class="command">composer install</div>', $output);
            self::assertStringContainsString('<div class="command">php console setup</div>', $output);
            self::assertLessThan(strpos($output, 'php console setup'), strpos($output, 'composer install'));
            self::assertStringContainsString('Application bootstrap failed:', $errors);
            self::assertStringContainsString('STATUS:500', $errors);
        }

        foreach (['missing_env_api', 'missing_autoload_api'] as $scenario) {
            [$output, $errors] = $this->runScenario($scenario);
            $body = json_decode($output, true);
            self::assertIsArray($body);
            self::assertSame('Internal Server Error', $body['message']);
            self::assertStringContainsString('STATUS:500', $errors);
        }

    }
}
