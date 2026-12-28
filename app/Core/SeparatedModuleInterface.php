<?php

/**
 * อินเทอร์เฟซสำหรับโมดูลที่แยกการลงทะเบียนเส้นทาง Web และ API
 *
 * จุดประสงค์: ให้โมดูลสามารถลงทะเบียนเส้นทาง Web และ API แยกจากกัน
 */

namespace App\Core;

interface SeparatedModuleInterface
{
    /**
     * ลงทะเบียน Web Routes ของ Module
     *
     * @param Router $router
     * @return void
     */
    public function registerWeb(Router $router): void;

    /**
     * ลงทะเบียน API Routes ของ Module
     *
     * @param Router $router
     * @return void
     */
    public function registerApi(Router $router): void;
}