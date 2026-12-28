# Module System Guide

## 1. แนวคิดของ Module คืออะไร

**Module** คือหน่วยย่อยของระบบที่แยกความรับผิดชอบตามฟีเจอร์หรือความสามารถของแอปพลิเคชันออกจากกันอย่างชัดเจน เช่น

- User Management
- Authentication
- Blog
- Payment
- Notification
- API

แต่ละ Module มีหน้าที่ประกาศ Route ที่ตัวเองรับผิดชอบ โดย `ModuleManager` เป็นตัวกลางในการโหลดและลงทะเบียน Module เข้ากับ Router

SimpleBiz MVC Framework รองรับการลงทะเบียน Module 2 รูปแบบ ได้แก่

1. **ModuleInterface** — รูปแบบดั้งเดิม ลงทะเบียน Route ผ่าน `register()` เพียงเมธอดเดียว
2. **SeparatedModuleInterface** — รูปแบบปัจจุบัน แยกการลงทะเบียน Web และ API ออกจากกัน

การออกแบบนี้ช่วยให้ Framework รองรับโครงสร้างเดิมได้ พร้อมกับเพิ่มความสามารถในการแยก Web และ API ตาม `APP_MODE`

## 2. โครงสร้างที่เกี่ยวข้อง

ระบบ Module ประกอบด้วยส่วนสำคัญดังนี้

```text
app/
├── Core/
│   ├── ModuleInterface.php
│   ├── SeparatedModuleInterface.php
│   ├── ModuleManager.php
│   └── Router.php
│
└── Modules/
    ├── User/
    │   └── UserModule.php
    │
    ├── Blog/
    │   └── BlogModule.php
    │
    └── HelloWorld/
        └── HelloWorldModule.php

config/
└── modules.php
```

### 2.1 ModuleInterface

ไฟล์: `app/Core/ModuleInterface.php`

เป็น Interface รูปแบบดั้งเดิมที่กำหนดให้ Module ต้องมีเมธอด `register()`

```php
<?php

namespace App\Core;

interface ModuleInterface
{
    public function register(Router $router): void;
}
```

**หน้าที่**

- เป็นสัญญาพื้นฐานสำหรับ Module
- ลงทะเบียน Route ผ่าน Router
- ใช้สำหรับรองรับ Module รูปแบบเดิม

ตัวอย่างการใช้งาน:

```php
<?php

namespace App\Modules\User;

use App\Core\ModuleInterface;
use App\Core\Router;

class UserModule implements ModuleInterface
{
    public function register(Router $router): void
    {
        $router->get(
            '/users',
            'App\\Controllers\\Web\\UserController@index'
        );
    }
}
```

### 2.2 SeparatedModuleInterface

ไฟล์: `app/Core/SeparatedModuleInterface.php`

เป็น Interface สำหรับ Module รูปแบบใหม่ที่ต้องการแยก Web Routes และ API Routes ออกจากกัน

```php
<?php

namespace App\Core;

interface SeparatedModuleInterface
{
    public function registerWeb(Router $router): void;

    public function registerApi(Router $router): void;
}
```

**หน้าที่**

- `registerWeb()` ใช้ลงทะเบียน Web Routes
- `registerApi()` ใช้ลงทะเบียน API Routes
- รองรับการเลือกลงทะเบียนตาม `APP_MODE`
- ช่วยแยกความรับผิดชอบของ Web และ API อย่างชัดเจน

ตัวอย่างการใช้งาน:

```php
<?php

namespace App\Modules\User;

use App\Core\Router;
use App\Core\SeparatedModuleInterface;

class UserModule implements SeparatedModuleInterface
{
    /**
     * ลงทะเบียน Web Routes
     */
    public function registerWeb(Router $router): void
    {
        $router->get(
            '/users',
            'App\\Controllers\\Web\\UserController@index'
        );
    }

    /**
     * ลงทะเบียน API Routes
     */
    public function registerApi(Router $router): void
    {
        $router->get(
            '/api/users',
            'App\\Controllers\\Api\\UserController@index'
        );
    }
}
```

## 3. ModuleManager

ไฟล์: `app/Core/ModuleManager.php`

`ModuleManager` ทำหน้าที่เป็นตัวกลางในการจัดการ Module ทั้งหมดของระบบ

หน้าที่หลักประกอบด้วย

1. อ่านรายชื่อ Module จาก `config/modules.php`
2. ตรวจสอบว่าคลาส Module มีอยู่จริง
3. ตรวจสอบ Interface ที่ Module ใช้งาน
4. อ่านค่า `APP_MODE`
5. เรียกเมธอดลงทะเบียนให้ตรงกับ Interface และโหมดของระบบ

### 3.1 การทำงานร่วมกับ APP_MODE

Framework รองรับ 3 โหมด

| APP_MODE | การทำงานของ SeparatedModuleInterface |
|---|---|
| `web` | เรียก `registerWeb()` |
| `api` | เรียก `registerApi()` |
| `hybrid` | เรียกทั้ง `registerWeb()` และ `registerApi()` |

สำหรับ Module ที่ใช้ `ModuleInterface` แบบเดิม ระบบจะเรียก `register()` เพื่อรักษาความเข้ากันได้กับโครงสร้างเดิม

### 3.2 ลำดับการตรวจสอบ Interface

แนวทางการทำงานของ ModuleManager คือ

1. ตรวจสอบว่า Class มีอยู่จริงหรือไม่
2. ตรวจสอบว่า implements `SeparatedModuleInterface` หรือไม่
3. หากใช่ ให้ลงทะเบียนตาม `APP_MODE`
4. หากไม่ใช่ ให้ตรวจสอบ `ModuleInterface`
5. หาก implements `ModuleInterface` ให้เรียก `register()`
6. หากไม่ตรงกับ Interface ที่รองรับ ให้แจ้งข้อผิดพลาด

**ข้อแนะนำ:** ควรตรวจสอบ `SeparatedModuleInterface` ก่อน `ModuleInterface` เพื่อให้ Module ที่รองรับทั้งสอง Interface ใช้ระบบลงทะเบียนแบบแยก Web/API เป็นหลัก

## 4. การตั้งค่า Module

ไฟล์: `config/modules.php`

ใช้กำหนดรายชื่อ Module ที่ต้องการเปิดใช้งาน

ตัวอย่าง:

```php
<?php

return [
    App\Modules\HelloWorld\HelloWorldModule::class,
    App\Modules\User\UserModule::class,
    App\Modules\Blog\BlogModule::class,
];
```

หากต้องการปิดใช้งาน Module ให้ลบคลาสนั้นออกจากรายการ

ตัวอย่าง:

```php
<?php

return [
    App\Modules\HelloWorld\HelloWorldModule::class,
    App\Modules\User\UserModule::class,
];
```

การปิด Module จะทำให้ ModuleManager ไม่เรียกลงทะเบียน Module นั้น

## 5. การเรียกใช้งาน Module ใน Bootstrap

ไฟล์ Bootstrap Router ทำหน้าที่สร้าง Router โหลด Routes และลงทะเบียน Module ที่เปิดใช้งาน

ตัวอย่าง:

```php
<?php

use App\Core\Router;
use App\Core\ModuleManager;

// สร้าง Router
$router = new Router($container);

// โหลด Routes ตาม APP_MODE
// ...

// ลงทะเบียน Modules
$moduleManager = new ModuleManager();
$moduleManager->registerEnabled($router);
```

ในระบบปัจจุบัน Module จะถูกลงทะเบียนหลังจาก Bootstrap โหลด Route Files หรือ Route Cache เสร็จแล้ว

## 6. Flow การทำงานของ Module System

ลำดับการทำงานโดยรวม:

```text
Application Bootstrap
        |
        v
     Create Router
        |
        v
   Read APP_MODE
        |
        v
  Load Route Files / Cache
        |
        v
  Create ModuleManager
        |
        v
 Read config/modules.php
        |
        v
  Check Module Class
        |
        v
 Check Interface Type
        |
        +-------------------------+
        |                         |
        v                         v
SeparatedModuleInterface     ModuleInterface
        |                         |
        v                         v
   Check APP_MODE             register()
        |
   +----+-----+
   |    |     |
   v    v     v
  web  api  hybrid
   |    |     |
   v    v     v
registerWeb() registerApi() Both
        |                         |
        +------------+------------+
                     |
                     v
              Routes Registered
                     |
                     v
               Router Ready
```

## 7. การจัดการข้อผิดพลาด

ModuleManager ควรแจ้งข้อผิดพลาดอย่างชัดเจนเมื่อพบปัญหา เช่น

**กรณีไม่พบคลาส Module**

```text
Module class not found: App\Modules\Fake\FakeModule
```

**กรณี Module ไม่ได้ implements Interface ที่รองรับ**

```text
Module must implement ModuleInterface or SeparatedModuleInterface
```

**กรณี APP_MODE ไม่ถูกต้อง**

```text
Invalid APP_MODE: xxx. Allowed values: web, api, hybrid.
```

การแจ้งข้อผิดพลาดด้วย Exception ช่วยป้องกันไม่ให้ระบบข้ามการโหลด Module ที่ผิดพลาดโดยไม่แจ้งให้ทราบ

## 8. กฎการออกแบบ Module

เพื่อให้ Module System มีโครงสร้างที่ดูแลรักษาง่าย ควรยึดหลักดังนี้

- 1 Module ควรรับผิดชอบ 1 กลุ่มความสามารถของระบบ
- Module ควรลงทะเบียนเฉพาะ Route ที่ตัวเองรับผิดชอบ
- ใช้ `SeparatedModuleInterface` สำหรับ Module ใหม่ที่มีทั้ง Web และ API
- ใช้ `ModuleInterface` เพื่อรองรับ Module รูปแบบเดิม
- ไม่ควรเขียน Business Logic จำนวนมากไว้ใน Module
- ไม่ควรให้ Module หนึ่งเรียกใช้งาน Module อื่นโดยตรง
- ควรแยก Controller, Service และ Model ตามความรับผิดชอบ
- ควรตรวจสอบการลงทะเบียน Route ซ้ำระหว่าง Module และ Route หลัก

## 9. แนวทางการพัฒนาต่อยอด

เมื่อ Module System มีความเสถียรแล้ว สามารถเพิ่มความสามารถได้ในอนาคต เช่น

- **Auto Discovery:** ค้นหา Module จากโฟลเดอร์โดยอัตโนมัติ
- **Module Priority:** กำหนดลำดับการลงทะเบียน Module
- **Module Dependencies:** กำหนดความสัมพันธ์และ Dependency ระหว่าง Module
- **Module Configuration:** รองรับไฟล์ Config เฉพาะ Module
- **Module Events:** รองรับ Event System แยกตาม Module
- **Module Lifecycle:** เพิ่มขั้นตอน Boot และ Shutdown สำหรับ Module ที่ต้องเตรียมทรัพยากร

ความสามารถเหล่านี้ควรพัฒนาเมื่อมีความต้องการใช้งานจริง โดยไม่จำเป็นต้องเพิ่มทั้งหมดตั้งแต่เริ่มต้น

## 10. สรุป

SimpleBiz MVC Framework ใช้ Module System ที่รองรับการลงทะเบียน 2 รูปแบบ

| Interface | หน้าที่ | สถานะ |
|---|---|---|
| `ModuleInterface` | ลงทะเบียนผ่าน `register()` | รองรับเพื่อ Backward Compatibility |
| `SeparatedModuleInterface` | แยก Web และ API Routes | รูปแบบที่แนะนำสำหรับ Module ใหม่ |

จุดเด่นของระบบปัจจุบันคือ

1. แยก Web และ API Routes ได้อย่างชัดเจน
2. รองรับ APP_MODE ทั้ง `web`, `api` และ `hybrid`
3. ยังใช้งาน Module รูปแบบเดิมได้
4. เพิ่ม Module ใหม่ได้โดยไม่ต้องแก้ไข Core
5. ควบคุมการเปิดและปิด Module ผ่าน `config/modules.php`

**แนวคิดหลัก: Module เป็นเจ้าของ Route ของตัวเอง ส่วน ModuleManager เป็นผู้ควบคุมการลงทะเบียน และ Router เป็นผู้จัดการเส้นทางของแอปพลิเคชัน**