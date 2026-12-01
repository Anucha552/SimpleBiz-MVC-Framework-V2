# SimpleBiz MVC Framework V2

**เฟรมเวิร์ก MVC ขนาดเล็ก-กลาง สำหรับพัฒนาเว็บแอปและ API แบบปลอดภัย และขยายได้ง่าย**


<div align="center">

![PHP Version](https://img.shields.io/badge/PHP-%3E%3D8.0-blue)
![License](https://img.shields.io/badge/License-MIT-green)
![Framework](https://img.shields.io/badge/Framework-MVC-orange)
![Language](https://img.shields.io/badge/Language-Thai%20%7C%20English-red)

*Modern PHP Framework for Web Applications and RESTful APIs*

[📖 Documentation](#-เอกสาร) •
[🚀 Quick Start](#-การติดตั้งใช้งาน) •
[✨ Features](#-คุณสมบัติหลัก) •
[🏗️ Architecture](#-โครงสร้าง) •
[🔐 Security](#-ความปลอดภัย)

</div>

---

## 🌟 ภาพรวม

SimpleBiz MVC Framework V2 เป็น PHP Framework ที่ออกแบบมาเพื่อการพัฒนาเว็บแอปพลิเคชันและ RESTful API อย่างรวดเร็วและมีประสิทธิภาพ โดยเน้นความง่ายในการใช้งาน ความปลอดภัย และความยืดหยุ่นในการขยายระบบ

### 🎯 เหมาะสำหรับ
- **เว็บไซต์องค์กร** และ **ระบบอีคอมเมิร์ซ**
- **RESTful API** สำหรับ Mobile และ SPA Applications
- **Hybrid MPA/SPA Web Apps** ที่ต้องการความยืดหยุ่นรายหน้า
- **ระบบจัดการองค์กร** (HR, CRM, ERP)
- **ระบบราชการ** และ **หน่วยงานสาธารณะ**
- **Rapid Prototyping** และ **MVP Development**

---

## ✨ คุณสมบัติหลัก

<table>
<tr>
<td width="50%">

### 🏗️ **Architecture & Development**
- ✅ **MVC Pattern** - แยกส่วนการทำงานชัดเจน
- ✅ **PSR-4 Autoloading** - โครงสร้างมาตรฐาน
- ✅ **Modular Architecture** - ขยายด้วย Modules
- ✅ **Composer Integration** - จัดการ dependencies
- ✅ **PHP 8.0+** - ใช้ฟีเจอร์ใหม่ของ PHP

### 🌐 **Web Development**  
- ✅ **Responsive Templates** - รองรับทุกอุปกรณ์
- ✅ **Form Helpers** - สร้างฟอร์มอัตโนมัติ
- ✅ **Asset Management** - จัดการ CSS/JS
- ✅ **SEO Friendly URLs** - URL เป็นมิตรกับ SEO
- ✅ **Hybrid SPA Attributes** - เปิดใช้ SPA แบบ opt-in ผ่าน `data-spa*`

</td>
<td width="50%">

### 🔌 **API Development**
- ✅ **RESTful Architecture** - API มาตรฐานสากล  
- ✅ **JSON Responses** - รองรับ API calls
- ✅ **CORS Support** - Cross-Origin requests

### 🗄️ **Database & Storage**
- ✅ **MySQL/MariaDB/SQLite** - รองรับหลาก DB
- ✅ **Query Builder** - สร้าง query ปลอดภัย  
- ✅ **Migrations** - จัดการโครงสร้าง DB
- ✅ **Seeders** - ติดตั้งข้อมูลทดสอบ
- ✅ **File Upload** - อัปโหลดไฟล์ปลอดภัย

</td>
</tr>
</table>

---

## 🔐 ความปลอดภัย

<div align="center">

| Feature | Status | Description |
|---------|--------|-------------|
| **Authentication** | ✅ | ระบบล็อกอิน/ล็อกเอาต์ |
| **Authorization** | ✅ | จัดการสิทธิ์ตาม Role |
| **CSRF Protection** | ✅ | ป้องกันการโจมตี CSRF |
| **SQL Injection** | ✅ | ป้องกัน SQL Injection |  
| **XSS Protection** | ✅ | ป้องกันการโจมตี XSS |
| **API Key Auth** | ✅ | ยืนยันตัวตนสำหรับ API |
| **Secure Headers** | ✅ | Headers ด้านความปลอดภัย |
| **Input Validation** | ✅ | ตรวจสอบข้อมูลนำเข้า |

</div>

---

## 🚀 การติดตั้งใช้งาน

### ความต้องการของระบบ
```bash
PHP >= 8.0
MySQL >= 5.7 หรือ MariaDB >= 10.3 หรือ SQLite  
Composer >= 2.0
Web Server (Apache/Nginx)
```

### 1. ดาวน์โหลด & ติดตั้ง
```bash
# Clone repository
git clone https://github.com/Anucha552/SimpleBiz-MVC-Framework-V2.git
cd mvc-framework-v2

# ติดตั้ง dependencies
composer install

# ตั้งค่าสิทธิ์ไฟล์
chmod -R 775 storage/
```

### 2. ตั้งค่าโปรเจกต์
```bash
# ตั้งค่าโปรเจกต์แบบโต้ตอบ
php console setup
```

คำสั่งจะถามชื่อโปรเจกต์ ชื่อแอป และการเชื่อมต่อฐานข้อมูล จากนั้นสร้าง `.env` และ `APP_KEY` พร้อมอัปเดตข้อมูลโปรเจกต์ใน `composer.json` และ README โดยจะเรียก `composer update` และตรวจระบบด้วย `php console check` ให้อัตโนมัติ

> `setup` ต้องใช้ `vendor/autoload.php` จึงต้องรัน `composer install` ในขั้นตอนก่อนหน้า ค่าเริ่มต้นของ wizard คือ MySQL/MariaDB; หากใช้ SQLite ให้เลือกตัวเลือก 2 หากเลือก MySQL/MariaDB ให้เตรียมฐานข้อมูลและ credentials ให้พร้อมก่อน setup เพราะคำสั่งนี้ตั้งค่า connection แต่ไม่ได้สร้างฐานข้อมูลให้

หากต้องการตั้งค่าเองแทน wizard ให้คัดลอก `.env.example` เป็น `.env` แล้วแก้ค่าที่จำเป็น จากนั้นสร้าง key ด้วยคำสั่ง:
```bash
cp .env.example .env
php console key:generate
```

### 3. ตั้งค่าฐานข้อมูล
```bash
# สร้างตารางตาม migrations
php console migrate

# รัน seeders (ถ้าต้องการ)  
php console seed
```

`setup` ไม่ได้รัน migrations ให้ หากการตรวจอัตโนมัติแจ้งว่าเชื่อมต่อฐานข้อมูลไม่ได้ ให้ตรวจว่าฐานข้อมูลมีอยู่จริงและ credentials ใน `.env` ถูกต้อง แล้วรัน `php console check` ซ้ำ

### 4. เรียกใช้งาน
```bash
# Development server
php console serve

# หรือใช้ Web Server (Apache/Nginx)
# ตั้ง Document Root ไปที่โฟลเดอร์ public/
```

---

## 🏗️ โครงสร้าง

```
SimpleBiz-MVC-Framework-V2/
├── 📁 app/
│   ├── 📁 Console/          # CLI Commands
│   ├── 📁 Controllers/      # Web & API Controllers
│   │   ├── 📁 Web/         # Web Controllers (HTML)
│   │   └── 📁 Api/         # API Controllers (JSON)
│   ├── 📁 Core/            # Core Framework Files
│   ├── 📁 Helpers/         # Helper Functions
│   ├── 📁 Middleware/      # HTTP Middleware
│   ├── 📁 Models/          # Database Models
│   ├── 📁 Services/        # Business Logic Services
│   └── 📁 Views/           # HTML Templates
├── 📁 config/              # Configuration Files
├── 📁 database/            # Migrations & Seeders
├── 📁 docs/                # Documentation
├── 📁 modules/             # Custom Modules
├── 📁 public/              # Web Server Document Root
├── 📁 routes/              # Route Definitions
├── 📁 storage/             # Logs, Cache, Uploads
├── 📁 tests/               # Unit & Feature Tests
├── composer.json           # Dependencies
└── .env.example            # Environment Template
```

---

## 💻 การใช้งานพื้นฐาน

## ⚡ Hybrid SPA (บางครั้งเรียก SAP)

SimpleBiz รองรับทั้ง **MPA**, **SPA Navigation**, และ **Partial SPA Load** โดยใช้ HTML attributes แบบ opt-in

### ตัวอย่างใช้งาน

```html
<!-- MPA ปกติ -->
<a href="/products">Products</a>

<!-- SPA Navigation -->
<a href="/products" data-spa>Products</a>

<!-- SPA Partial Load -->
<a href="/products/latest"
   data-spa-load
   data-spa-target="#product-list">
   Load Products
</a>
<div id="product-list"></div>
```

```html
<!-- SPA Form -->
<form action="/employees"
      method="POST"
      data-spa-form
      data-spa-target="#app-content">
  <?= \App\Helpers\FormHelper::csrfField() ?>
  <button type="submit">Save</button>
</form>
```

> หมายเหตุ: ในหน้า partial ควรใส่ marker title เพื่อให้ชื่อแท็บอัปเดตในโหมด SPA  
> ตัวอย่าง: `<span data-spa-title="รายละเอียดพนักงาน" hidden></span>`

### สร้าง Controller
```php
<?php
// app/Controllers/Web/ProductController.php

namespace App\Controllers\Web;

use App\Core\Controller;
use App\Models\Product;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::query()->get();
        $this->view('products.index', ['products' => $products]);
    }
    
    public function show($id)
    {
        $product = Product::find($id);
        $this->view('products.show', ['product' => $product]);
    }
}
```

### สร้าง Model
```php
<?php
// app/Models/Product.php

namespace App\Models;

use App\Core\Model;

class Product extends Model
{
    protected static string $table = 'products';
    protected static array $fillable = ['name', 'price', 'description'];
}
```

### กำหนด Routes
```php
<?php
// routes/web.php

$webBasePath = 'App\\Controllers\\Web\\';

// Web Routes
$router->get('/', $webBasePath . 'WebController@index');
$router->get('/products', $webBasePath . 'ProductController@index');  
$router->get('/products/{id}', $webBasePath . 'ProductController@show');
```

### สร้าง API Controller
```php
<?php
// app/Controllers/Api/ProductApiController.php

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Models\Product;

class ProductApiController extends Controller
{
    public function index()
    {
        $products = Product::query()->get();
        return $this->responseJson(true, $products);
    }
    
    public function store(\App\Core\Request $request)
    {
        $data = $request->input();
        $productId = Product::create($data);
        return $this->responseJson(true, ['id' => $productId], 'Created', [], 201);
    }
}
```

### กำหนด API Routes
```php
<?php  
// routes/api.php

use App\Middleware\ApiKeyMiddleware;

$apiBasePath = 'App\\Controllers\\Api\\';

// API Routes with Authentication
$router->get('/api/products', $apiBasePath . 'ProductApiController@index', [
    ApiKeyMiddleware::class
]);

$router->post('/api/products', $apiBasePath . 'ProductApiController@store', [
    ApiKeyMiddleware::class
]);
```

---

## 🛠️ เครื่องมือ Console

```bash
# ดูคำสั่งที่มี
php console

# ตั้งค่าโปรเจกต์และตรวจระบบอัตโนมัติเมื่อ setup เสร็จ
php console setup

# ตรวจสอบสภาพแวดล้อมและการเชื่อมต่อฐานข้อมูล
php console check

# จัดการ Migrations
php console migrate                 # รัน migrations ทั้งหมด
php console migrate:rollback        # ย้อนกลับ migration
php console migrate:status          # ดูสถานะ migration

# จัดการ Seeders  
php console seed                    # รัน seeders ทั้งหมด
php console seed UserSeeder         # รัน seeder เฉพาะ

# Cache Management
php console cache:clear             # ล้าง cache
php console route:list              # แสดงรายการ routes
```

---

## 🔒 Middleware & Security

### การใช้งาน Middleware
```php
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

// Protected Routes
$router->get('/admin', $webBasePath . 'AdminController@dashboard', [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']]
]);

// API with API Key
$router->get('/api/users', $apiBasePath . 'UserApiController@index', [
    ApiKeyMiddleware::class
]);
```

### CSRF Protection
```php
<!-- ในฟอร์ม HTML -->
<form method="POST" action="/products">
    <?= \App\Helpers\FormHelper::csrfField() ?>
    <input type="text" name="name" required>
    <button type="submit">Submit</button>
</form>
```

### Input Validation
```php
use App\Core\Validator;

public function store()
{
    $data = $this->input();
    $validator = new Validator($data, [
        'name' => 'required|min:3|max:100',
        'email' => 'required|email',
        'price' => 'required|numeric|min:0'
    ]);
    
    if ($validator->fails()) {
        return $this->responseJson(false, null, 'Validation failed', $validator->errors(), 400);
    }
    
    // Process valid data...
}
```

---

## 📦 Modules

### สร้าง Module ใหม่
```bash
# โครงสร้าง Module
modules/
└── MyModule/
    ├── Controllers/
    └── MyModuleModule.php
```

```php
<?php
// modules/MyModule/MyModuleModule.php

namespace Modules\MyModule;

use App\Core\ModuleInterface;
use App\Core\Router;

final class MyModuleModule implements ModuleInterface
{
    public function register(Router $router): void
    {
        $router->get('/my-module', Controllers\MyModuleController::class . '@index');
    }
}
```

### ลงทะเบียน Module
```php
// config/modules.php
return [
    Modules\MyModule\MyModuleModule::class,
];
```

---

## 🧪 Testing

```bash
# รัน Unit Tests
composer test

# รัน Tests เฉพาะกลุ่ม
./vendor/bin/phpunit tests/Unit/

# รัน Feature Tests  
./vendor/bin/phpunit tests/Feature/
```

### ตัวอย่าง Test
```php
<?php
// tests/Unit/ValidatorTest.php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

class ValidatorTest extends TestCase
{
    public function testValidNamePasses(): void
    {
        $validator = new Validator(
            ['name' => 'Alice'],
            ['name' => 'required|min:3|max:100']
        );

        self::assertTrue($validator->passes());
    }
}
```

---

## 📚 เอกสาร

- 📖 **[Framework Capabilities](docs/framework-capabilities.md)** - ความสามารถของ Framework
- ⚡ **[SPA Guide](docs/spa/README.md)** - คู่มือ Hybrid SPA แบบละเอียด
- 🧩 **[SPA Examples](docs/spa/examples.md)** - ตัวอย่าง `data-spa*` แบบ copy-paste
- 🚀 **[Deployment Guide](docs/deployment-guide.md)** - คู่มือ deployment  
- 📋 **[Core Documentation](docs/Cores/)** - เอกสาร Core components
- 🔧 **[Configuration](config/)** - ไฟล์การตั้งค่า
- 💻 **[Examples](modules/HelloWorld/)** - ตัวอย่างการใช้งาน

---

## 📄 License

สิทธิ์ตาม [MIT License](LICENSE) - ใช้งานฟรี สำหรับโครงการส่วนตัวและเชิงพาณิชย์

---

## 👨‍💻 ผู้พัฒนา

**Mr. Anucha Khemthong (SimpleBiz)**
- 📧 Email: [anuchahaha5@gmail.com](mailto:anuchahaha5@gmail.com)
- 🌐 Website: [https://anucha552.github.io/my-portfolio/](https://anucha552.github.io/my-portfolio/)
- 💼 GitHub: [@simplebiz](https://github.com/simplebiz)

---

## 🙏 กิตติกรรมประกาศ

ขอขอบคุณ:
- **Laravel** - สำหรับแรงบันดาลใจในการออกแบบ API และโครงสร้างโดยรวม
- **PHP Community** - สำหรับการสนับสนุนและแรงบันดาลใจ

