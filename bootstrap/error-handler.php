<?php

/**
 * Bootstrap: Error Handler
 *
 * ลงทะเบียน ErrorHandler ในช่วงต้นของ Bootstrap
 * โดยยังไม่ Configure จนกว่า config/app.php จะถูกโหลด
 */

use App\Core\ErrorHandler;

ErrorHandler::register();
