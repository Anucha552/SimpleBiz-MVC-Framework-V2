<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\View;
use InvalidArgumentException;
use ReflectionProperty;
use RuntimeException;
use Tests\TestCase;

final class ViewTest extends TestCase
{
    private string $tempRoot;
    private string $viewRoot;
    private string $originalBasePath;
    private ReflectionProperty $basePathProperty;

    protected function setUp(): void
    {
        parent::setUp();

        $this->basePathProperty = new ReflectionProperty(View::class, 'basePath');
        $this->basePathProperty->setAccessible(true);
        $this->originalBasePath = (string) $this->basePathProperty->getValue();

        $this->tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'view-test-' . bin2hex(random_bytes(8));
        $this->viewRoot = $this->tempRoot . DIRECTORY_SEPARATOR . 'views';

        mkdir($this->viewRoot . DIRECTORY_SEPARATOR . '_test', 0777, true);
        mkdir($this->viewRoot . DIRECTORY_SEPARATOR . 'layouts', 0777, true);

        $this->writeView('_test/hello.php', <<<'PHP'
<?php
$this->section('title');
echo 'TITLE:' . $title;
$this->endSection();
echo 'CONTENT:Hello, ' . $name . '!';
PHP);

        $this->writeView('layouts/_test_layout.php', <<<'PHP'
<?php
echo 'LAYOUT-BEGIN';
echo $this->yield('title');
echo $this->yield('content');
echo 'LAYOUT-END';
PHP);

        View::setBasePath($this->viewRoot);
    }

    protected function tearDown(): void
    {
        try {
            if (is_dir($this->tempRoot)) {
                $items = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($this->tempRoot, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::CHILD_FIRST
                );

                foreach ($items as $item) {
                    if ($item->isLink() || !$item->isDir()) {
                        unlink($item->getPathname());
                    } else {
                        rmdir($item->getPathname());
                    }
                }

                rmdir($this->tempRoot);
            }
        } finally {
            $this->basePathProperty->setValue(null, $this->originalBasePath);
            parent::tearDown();
        }
    }

    public function testRenderWithLayoutAndSections(): void
    {
        $view = (new View('_test/hello', [
            'name' => 'World',
            'title' => 'Hello Title',
        ]))->layout('_test_layout');

        $html = $view->render();

        $this->assertStringContainsString('LAYOUT-BEGIN', $html);
        $this->assertStringContainsString('TITLE:Hello Title', $html);
        $this->assertStringContainsString('CONTENT:Hello, World!', $html);
        $this->assertStringContainsString('LAYOUT-END', $html);
    }

    public function testSpaPageEncodesAndEscapesMetadata(): void
    {
        $view = new View('_test/hello');
        $value = 'ไทย "quoted" <tag> &';
        $html = $view->spaPage(['page' => $value]);

        self::assertStringNotContainsString('<tag>', $html);
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">' . $html);
        $markers = (new \DOMXPath($document))->query('//*[@data-spa-meta]');
        self::assertNotFalse($markers);
        $marker = $markers->item(0);
        self::assertInstanceOf(\DOMElement::class, $marker);
        self::assertSame(['page' => $value], json_decode($marker->getAttribute('data-spa-meta'), true, 512, JSON_THROW_ON_ERROR));
        self::assertSame('{}', html_entity_decode(substr($view->spaPage([]), strlen('<span data-spa-meta="'), -strlen('" hidden></span>')), ENT_QUOTES, 'UTF-8'));
    }

    public function testSpaPageThrowsOnInvalidJsonInput(): void
    {
        $this->expectException(\JsonException::class);
        (new View('_test/hello'))->spaPage(['page' => "\xB1"]);
    }

    public function testViewRendersSpaPageMetadata(): void
    {
        $this->writeView('_test/spa_page.php', <<<'PHP'
<?= $this->spaPage(['page' => 'example']) ?>
PHP);
        $html = (new View('_test/spa_page'))->render();
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">' . $html);
        $markers = (new \DOMXPath($document))->query('//*[@data-spa-meta]');
        self::assertNotFalse($markers);
        self::assertSame(1, $markers->length);
        $marker = $markers->item(0);
        self::assertInstanceOf(\DOMElement::class, $marker);
        self::assertSame(['page' => 'example'], json_decode($marker->getAttribute('data-spa-meta'), true, 512, JSON_THROW_ON_ERROR));
    }

    public function testDottedViewNamesResolveToNestedFiles(): void
    {
        $this->writeView('_test/nested/dotted.php', <<<'PHP'
<?php
echo 'DOTTED-VIEW';
PHP);

        $this->assertSame('DOTTED-VIEW', (new View('_test.nested.dotted'))->render());
    }

    public function testRenderCanBeRepeatedWithTheSameLayout(): void
    {
        $view = (new View('_test/hello', [
            'name' => 'World',
            'title' => 'Hello Title',
        ]))->layout('_test_layout');

        $first = $view->render();
        $second = $view->render();

        $this->assertStringContainsString('LAYOUT-BEGIN', $first);
        $this->assertStringContainsString('LAYOUT-BEGIN', $second);
        $this->assertStringContainsString('CONTENT:Hello, World!', $second);
    }

    public function testEmptyContentSectionIsNotOverwritten(): void
    {
        $this->writeView('_test/empty_content.php', <<<'PHP'
<?php
$this->section('content');
$this->endSection();
echo 'BODY-MUST-NOT-REPLACE-EMPTY-CONTENT';
PHP);

        $this->writeView('layouts/empty_content.php', <<<'PHP'
<?php
echo '[' . $this->yield('content', 'fallback') . ']';
PHP);

        $html = (new View('_test/empty_content'))->layout('empty_content')->render();

        $this->assertSame('[]', $html);
    }

    public function testNestedSectionsAndSlotsKeepTheirOwnBuffers(): void
    {
        $this->writeView('_test/nested.php', <<<'PHP'
<?php
$this->section('outer');
echo 'A';
$this->section('inner');
echo 'B';
$this->endSection();
echo 'C';
$this->endSection();

$this->slot('outerSlot');
echo 'X';
$this->slot('innerSlot');
echo 'Y';
$this->endSlot();
echo 'Z';
$this->endSlot();

echo $this->yield('outer') . '|';
echo $this->yield('inner') . '|';
echo $this->renderSlot('outerSlot') . '|';
echo $this->renderSlot('innerSlot');
PHP);

        $this->assertSame('AC|B|XZ|Y', (new View('_test/nested'))->render());
    }

    public function testSharedDataAndComposerAreAppliedToTheView(): void
    {
        $suffix = bin2hex(random_bytes(4));
        $viewName = '_test/composer_' . $suffix;
        View::share('viewTestSharedData', 'shared');
        View::composer('_test.composer_' . $suffix, static function (View $view, array $data): array {
            return ['composedValue' => 'composed'];
        });

        $this->writeView($viewName . '.php', <<<'PHP'
<?php
echo $viewTestSharedData . '|' . $composedValue . '|' . $localValue;
PHP);

        $html = (new View($viewName, ['localValue' => 'local']))->render();

        $this->assertSame('shared|composed|local', $html);
    }

    public function testComponentIncludeViewAndPartialUseTheSameRenderingPath(): void
    {
        $this->writeView('_test/child.php', <<<'PHP'
<?php
echo 'CHILD:' . $name;
PHP);

        $view = new View('_test/hello');

        $this->assertSame('CHILD:Component', $view->component('_test/child', ['name' => 'Component']));

        ob_start();
        $view->includeView('_test/child', ['name' => 'Included']);
        $included = ob_get_clean();
        $this->assertSame('CHILD:Included', $included);

        ob_start();
        $view->partial('_test/child', ['name' => 'Partial']);
        $partial = ob_get_clean();
        $this->assertSame('CHILD:Partial', $partial);
    }

    public function testReservedInternalNamesRemainAvailableToTheTemplate(): void
    {
        $this->writeView('_test/reserved.php', <<<'PHP'
<?php
echo $file . '|' . $data . '|' . $bufferLevel . '|' . $e;
PHP);

        $html = (new View('_test/reserved', [
            'file' => 'file',
            'data' => 'data',
            'bufferLevel' => 'buffer',
            'e' => 'e',
        ]))->render();

        $this->assertSame('file|data|buffer|e', $html);
    }

    public function testRenderErrorRestoresOutputBufferLevel(): void
    {
        $this->writeView('_test/broken.php', <<<'PHP'
<?php
echo 'partial output';
throw new \RuntimeException('render failed');
PHP);

        $bufferLevel = ob_get_level();

        try {
            (new View('_test/broken'))->render();
            $this->fail('Expected the view exception to be rethrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('render failed', $exception->getMessage());
        }

        $this->assertSame($bufferLevel, ob_get_level());
    }

    public function testInvalidViewNameIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new View('../secret');
    }

    public function testAbsoluteViewNameIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new View('/etc/passwd');
    }

    public function testViewNameCaseIsPreservedOnLinux(): void
    {
        if (PHP_OS_FAMILY !== 'Linux') {
            $this->markTestSkipped('Case-sensitive path behavior is specific to this test environment.');
        }

        $this->writeView('_test/lowercase.php', "<?php echo 'lowercase';");

        $this->expectException(RuntimeException::class);
        (new View('_test.LowerCase'))->render();
    }

    public function testNullByteInViewNameIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new View("_test/bad\0name");
    }

    public function testInvalidLayoutNameIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new View('_test/hello'))->layout('../bad');
    }

    public function testMissingViewIsReported(): void
    {
        $this->expectException(RuntimeException::class);
        (new View('_test/missing'))->render();
    }

    public function testMissingLayoutIsReported(): void
    {
        $this->expectException(RuntimeException::class);

        (new View('_test/hello', [
            'name' => 'World',
            'title' => 'Hello Title',
        ]))->layout('missing_layout')->render();
    }

    public function testSymlinkCannotEscapeTheViewBasePath(): void
    {
        $outsideFile = $this->tempRoot . DIRECTORY_SEPARATOR . 'secret.php';
        file_put_contents($outsideFile, '<?php echo "outside";');

        $link = $this->viewRoot . DIRECTORY_SEPARATOR . '_test' . DIRECTORY_SEPARATOR . 'linked.php';
        if (!function_exists('symlink') || !@symlink($outsideFile, $link)) {
            $this->markTestSkipped('Symlink creation is unavailable in this environment.');
        }

        $this->expectException(RuntimeException::class);
        (new View('_test/linked'))->render();
    }

    public function testLayoutChainStopsAtTheMaximumDepth(): void
    {
        for ($depth = 1; $depth <= 10; $depth++) {
            $name = '_test_layouts/chain_' . $depth;
            $next = $depth + 1;
            $body = "<?php echo 'L'; \$this->layout('_test_layouts.chain_{$next}');";
            $this->writeView('layouts/' . $name . '.php', $body);
        }

        $this->expectException(RuntimeException::class);
        (new View('_test/hello', [
            'name' => 'World',
            'title' => 'Hello Title',
        ]))->layout('_test_layouts.chain_1')->render();
    }

    private function writeView(string $relativePath, string $contents): void
    {
        $path = $this->viewRoot . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $directory = dirname($path);

        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents($path, $contents);
    }
}
