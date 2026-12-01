<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Request;
use Tests\TestCase;

final class RequestSpaContractTest extends TestCase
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

    public function testIsSpaRequestReturnsTrueWhenHeaderIsPresent(): void
    {
        $_SERVER['HTTP_X_SIMPLEBIZ_SPA'] = '1';

        $request = new Request();

        $this->assertTrue($request->isSpaRequest());
    }

    public function testIsSpaRequestReturnsFalseWhenHeaderIsMissing(): void
    {
        $request = new Request();

        $this->assertFalse($request->isSpaRequest());
    }

    public function testSpaTargetSelectorReadsHeaderValue(): void
    {
        $_SERVER['HTTP_X_SIMPLEBIZ_TARGET'] = '#employee-table';

        $request = new Request();

        $this->assertSame('#employee-table', $request->spaTargetSelector());
    }
}
