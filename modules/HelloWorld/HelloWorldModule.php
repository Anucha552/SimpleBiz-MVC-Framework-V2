<?php
/**
 * HelloWorldModule
 *
 * จุดประสงค์: เป็นโมดูลตัวอย่างสำหรับแสดงการสร้างโมดูลใน SimpleBiz MVC Framework
 * โมดูลนี้จะมีเส้นทางสำหรับแสดงข้อความ "Hello, World!" ทั้งในรูปแบบ HTML และ JSON
 */

namespace Modules\HelloWorld;

use App\Core\Router;
use App\Core\SeparatedModuleInterface;

final class HelloWorldModule implements SeparatedModuleInterface
{
    /**
     * ลงทะเบียน Web Routes
     *
     * @param Router $router
     * @return void
     */
    public function registerWeb(Router $router): void
    {
        $router->get(
            '/hello',
            Controllers\HelloController::class . '@index'
        );
    }

    /**
     * ลงทะเบียน API Routes
     *
     * @param Router $router
     * @return void
     */
    public function registerApi(Router $router): void
    {
        $router->get(
            '/api/hello',
            Controllers\HelloController::class . '@api'
        );
    }
}
