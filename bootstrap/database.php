<?php

/**
 * Bootstrap: Database
 *
 * เตรียมการเชื่อมต่อฐานข้อมูลสำหรับ Model
 */

use App\Core\Model;
use App\Core\Database;

Model::setConnection(
    Database::getInstance()
);
