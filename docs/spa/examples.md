# ตัวอย่างการใช้งาน SimpleBiz Hybrid SPA

เอกสารนี้แสดงตัวอย่างตั้งแต่การเตรียม route, view และ layout ไปจนถึงการใช้
metadata, partial load, ฟอร์ม และ JavaScript API ดูรายละเอียดและข้อจำกัดใน
[คู่มือ SPA](./README.md)

## 1. ตัวอย่างตั้งแต่ route จนถึงเมนู active

ตัวอย่าง `/dashboard` และ `/my-drive` เป็น **route สมมติ** ใน framework นี้
ต้องสร้าง route, controller, view และ layout ตามตัวอย่างก่อนใช้งาน
ควรเพิ่ม middleware สำหรับ authentication และ authorization ตามความต้องการ
ตัวอย่าง layout และ view ด้านล่างเป็นตัวอย่างย่อ ไม่จำเป็นต้องนำไปแทน layout เดิม

### ขั้นที่ 1: Controller ส่ง view

เพิ่ม route ใน [routes/web.php](../../routes/web.php):

```php
$router->get('/dashboard', 'App\\Controllers\\Web\\ExampleSpaController@dashboard');
$router->get('/my-drive', 'App\\Controllers\\Web\\ExampleSpaController@myDrive');
```

สร้าง `app/Controllers/Web/ExampleSpaController.php`:

```php
<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Core\Response;

class ExampleSpaController extends Controller
{
    public function dashboard(): Response
    {
        return $this->responseView('example/dashboard', [], 'layouts/example-spa');
    }

    public function myDrive(): Response
    {
        return $this->responseView('example/my_drive', [], 'layouts/example-spa');
    }
}
```

เมื่อเปิด URL โดยตรงจะได้ view ครอบด้วย layout; เมื่อเป็น SPA request และ view
ไม่ว่าง จะได้เฉพาะ HTML ของ view ระบบจึงใช้ข้อมูลจาก view ได้ทั้งสองกรณี
ไม่ต้องสร้าง controller แยก

### ขั้นที่ 2: View ระบุชื่อหน้าและ metadata

สร้าง `app/Views/example/my_drive.php`:

```php
<?php $this->section('title'); ?>
My Drive
<?php $this->endSection(); ?>

<?php $this->section('activeMenu'); ?>
my-drive
<?php $this->endSection(); ?>

<?= $this->spaPage(['page' => 'my-drive', 'heading' => 'ไฟล์ของฉัน'], 'My Drive') ?>

<h1>My Drive</h1>
```

- `title` section ใช้ใน layout เมื่อเปิดหน้าแบบปกติ; อาร์กิวเมนต์ที่สองของ
  `spaPage()` สร้าง `data-spa-title` สำหรับตั้งชื่อแท็บเมื่อ response เป็น view ย่อย
- `activeMenu` ใช้แสดงสถานะเริ่มต้นตอนโหลดหน้าแบบปกติ
- `spaPage()` ส่ง **หนึ่ง marker** ที่มีหลาย key สำหรับ SPA binding

สร้าง `app/Views/example/dashboard.php` ด้วย:

```php
<?php $this->section('title'); ?>Dashboard<?php $this->endSection(); ?>
<?php $this->section('activeMenu'); ?>dashboard<?php $this->endSection(); ?>
<?= $this->spaPage(['page' => 'dashboard', 'heading' => 'ภาพรวม'], 'Dashboard') ?>
<h1>Dashboard</h1>
```

หากเพิ่มหน้าโฟลเดอร์ย่อยแล้วต้องการให้ My Drive active ให้ view นั้นส่ง
`page => 'my-drive'` เช่นเดิม

### ขั้นที่ 3: Layout กำหนดเมนูและตำแหน่งแสดงข้อความ

สร้าง `app/Views/layouts/example-spa.php`:

```php
<?php
use App\Helpers\FormHelper;
use App\Helpers\UrlHelper;

$activeMenu = str_replace(' ', '-', strtolower(trim($this->yield('activeMenu', ''))));
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <?= FormHelper::csrfMeta() ?>
    <title><?= $this->e(trim($this->yield('title', 'SimpleBiz Drive'))) ?></title>
    <style>
        .menu-selected { background: #185abc; color: white; }
        #app-content.spa-loading { opacity: 0.6; }
    </style>
</head>
<body>
    <nav aria-label="เมนูหลัก">
        <a href="<?= $this->e(UrlHelper::to('dashboard')) ?>" data-spa
           data-spa-key="page" data-spa-equals="dashboard"
           data-spa-class="menu-selected" data-spa-aria-current
           class="<?= $activeMenu === 'dashboard' ? 'menu-selected' : '' ?>"
           <?= $activeMenu === 'dashboard' ? 'aria-current="page"' : '' ?>>
            Dashboard
        </a>
        <a href="<?= $this->e(UrlHelper::to('my-drive')) ?>" data-spa
           data-spa-key="page" data-spa-equals="my-drive"
           data-spa-class="menu-selected" data-spa-aria-current
           class="<?= $activeMenu === 'my-drive' ? 'menu-selected' : '' ?>"
           <?= $activeMenu === 'my-drive' ? 'aria-current="page"' : '' ?>>
            My Drive
        </a>
    </nav>

    <!-- ค่าเริ่มต้นนี้ใช้ตอนโหลดแบบปกติ; SPA จะอัปเดตเมื่อมี key heading -->
    <p data-spa-text="heading">ยินดีต้อนรับ</p>
    <main id="app-content"><?= $this->yield('content') ?></main>

    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/ui.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/core.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/loader.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/router.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/forms.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/api.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/index.js') ?>"></script>
</body>
</html>
```

`menu-selected` เป็นชื่อที่ผู้พัฒนาเลือกได้เอง แต่ต้องตรงกันใน CSS, HTML และ
class ที่ PHP กำหนดตอนเปิดหน้าแรก `data-spa-text` ใช้ชื่อ **key** ส่วน
`data-spa-equals` ใช้ **ค่าที่ต้องการเปรียบเทียบ** หากต้องการให้ heading
เปลี่ยนทุกหน้า แต่ละหน้าต้องส่ง `heading` มาด้วย; หากไม่มี key ระบบคงค่าเดิม
สามารถใช้ attribute เดียวกันกับเมนู desktop และ mobile ได้

### ขั้นที่ 4: ตรวจผล

1. เปิด `/dashboard` โดยตรง: PHP ตั้ง class เริ่มต้นให้ Dashboard
2. คลิก My Drive: server ส่ง `page: my-drive`, SPA เปลี่ยนเนื้อหาและย้าย class
3. กด Back/Forward: ระบบโหลด URL ใน history แล้วอัปเดตตาม metadata ที่ได้รับ
4. ถ้า request ล้มเหลวก่อน render จะไม่อัปเดตเมนูเป็นหน้าที่โหลดไม่สำเร็จ

ระบบ bind เฉพาะ navigation/history ที่ target เป็น `#app-content` และใช้
`innerHTML`/`outerHTML`; การโหลดส่วนย่อยหรือส่งฟอร์มไม่อัปเดต metadata หน้าหลัก
ข้อมูล metadata ไม่ใช่ข้อมูลลับและผู้ใช้สามารถอ่านได้

## 2. ตัวอย่าง binding หลายค่า

ใน view ใช้ข้อมูลที่ server คำนวณไว้:

```php
<?= $this->spaPage([
    'page' => 'my-drive',
    'heading' => 'ไฟล์ของฉัน',
    'total' => 25,
    'hasFiles' => true,
]) ?>
```

ใน layout:

```html
<h2 data-spa-text="heading">หัวข้อเริ่มต้น</h2>
<span data-spa-text="total">0</span>
<span data-spa-key="hasFiles" data-spa-equals="true"
      data-spa-class="has-files">สถานะไฟล์</span>
```

`total` จะแสดงเป็นข้อความ `25`; `true` เทียบกับ `"true"` หลังแปลงเป็นข้อความ
ระบบเพิ่มหรือลบ `has-files` บน `<span>` นั้นโดยตรง ไม่ได้คำนวณค่าหรือ
แสดง/ซ่อน element ให้อัตโนมัติ ต้องเขียน CSS ของ class เอง

`data-spa-text` ใช้ `textContent` จึงไม่แปล HTML และจะแทนที่ element ลูกด้วย
key ที่ขาดจะไม่เปลี่ยนค่าเดิม; object/array ไม่รองรับสำหรับ binding และจะแจ้ง
warning ใน console ค่า `null` แปลงเป็นข้อความว่าง

## 3. ลิงก์และ Partial Load

### ลิงก์เปลี่ยนหน้า

```php
<a href="<?= $this->e(UrlHelper::to('my-drive')) ?>" data-spa>
    My Drive
</a>
```

ลิงก์จะโหลดผ่าน SPA และเพิ่ม history; เติม `data-spa-replace` เพื่อแทน history
รายการปัจจุบัน หรือไม่ใส่ `data-spa` เพื่อให้ browser โหลดหน้าปกติ
สำหรับลิงก์ดาวน์โหลดใช้ `download` หรือ `data-spa-ignore`

### โหลดเฉพาะตาราง

ตัวอย่าง `/example/table` ด้านล่างเป็น **route สมมติที่ต้องสร้างเอง** โดยผูก
`SpaOnlyMiddleware` เพื่อให้ใช้สำหรับ SPA request เท่านั้น:

```php
use App\Middleware\SpaOnlyMiddleware;

$router->get('/example/table', 'App\\Controllers\\Web\\ExampleSpaController@table', [
    SpaOnlyMiddleware::class,
]);
```

เพิ่ม method ใน `ExampleSpaController`:

```php
public function table(): Response
{
    return Response::html(
        '<div id="example-table"><p>ข้อมูลใหม่</p></div>'
    );
}
```

ในหน้าหลักที่เปิดแบบปกติได้ ให้เพิ่มลิงก์และ target:

```html
<a href="/example/table" data-spa-load
   data-spa-target="#example-table" data-spa-swap="innerHTML">
    รีเฟรชตาราง
</a>
<div id="example-table"><p>ข้อมูลเดิม</p></div>
```

เมื่อคลิก เนื้อหาภายใน `#example-table` จะเปลี่ยนเป็น `ข้อมูลใหม่` โดยไม่เพิ่ม
history หรือเปลี่ยน URL ตัวอย่างใช้ข้อมูลคงที่; ข้อมูลจริงต้อง escape ก่อนใส่ HTML
หากใช้ `outerHTML` ควรส่ง `#example-table` กลับมาด้วยเพื่อให้โหลดซ้ำได้

หากเปิด `/example/table` โดยตรง middleware จะตอบหน้า error ของระบบพร้อมสถานะ
404 โดยไม่ redirect ส่วนหน้าหลักต้องเปิดและ refresh แบบ MPA ได้ตามปกติ
การตรวจ SPA header ไม่ใช่การตรวจสิทธิ์ ต้องเพิ่ม authentication และ authorization
ตามความเหมาะสม ดูรายละเอียดใน [คู่มือ SPA](./README.md) หัวข้อ "Route สำหรับ SPA เท่านั้น"

`data-spa-load` ทำงานกับ `<a>` ไม่ใช่ `<button>` โดยตรง;
`data-spa-scroll="top"` ใช้เมื่อต้องการให้ partial เลื่อนขึ้นบน

## 4. ฟอร์ม SPA และ CSRF

ตัวอย่าง `/example/save` เป็น **route สมมติที่ต้องสร้างเอง** และต้องตรวจสอบ
authentication, authorization, CSRF และ input ฝั่ง server ตามความเหมาะสม:

```php
<form method="POST" action="<?= $this->e(UrlHelper::to('example/save')) ?>"
      data-spa-form data-spa-target="#app-content"
      data-spa-confirm="ยืนยันการบันทึก?" data-spa-disabled>
    <?= FormHelper::csrfField() ?>
    <label>ชื่อ <input name="name" required></label>
    <button type="submit">บันทึก</button>
</form>
```

Layout ต้องมี `FormHelper::csrfMeta()` ด้วย เมื่อส่งแบบ non-GET ระบบใช้
`FormData` และส่ง token ผ่าน header เมื่อมี token; server ต้องตอบ HTML สำหรับ
target หากการส่งล้มเหลว ผลฝั่ง server อาจไม่แน่นอน ควรตรวจสอบก่อนส่งซ้ำ

ฟอร์ม GET ส่ง field เป็น query string ส่วน non-GET ใช้ request body;
`data-spa-reset` reset ฟอร์มหลัง non-GET สำเร็จเท่านั้น ถ้า target ครอบฟอร์ม
นั้นอยู่ ฟอร์มเดิมอาจถูกแทนที่แล้ว จึงควรออกแบบ target ตามผลที่ต้องการ
การส่งฟอร์มอาจเพิ่มหรือแทน history แต่ปัจจุบันไม่ได้ใช้ metadata เพื่ออัปเดต
binding ของหน้าหลัก

## 5. JavaScript API และ event

เมื่อจำเป็นต้องสั่งจาก JavaScript (ไม่จำเป็นสำหรับ binding ตามข้อ 1):

```js
async function openDrive() {
    try {
        await SimpleBiz.router.navigate('/my-drive', { scroll: 'none' });
        // ใช้ { replace: true } หากต้องการแทน history ปัจจุบัน
    } catch (error) {
        console.error('เปิดหน้าไม่สำเร็จ', error);
    }
}

async function refreshTable() {
    try {
        await SimpleBiz.router.load('/example/table', {
            target: '#example-table',
            swap: 'innerHTML'
        });
    } catch (error) {
        console.error('โหลดตารางไม่สำเร็จ', error);
    }
}

function onRender(event) {
    const { operation, target, pageMeta } = event.detail;
    console.log(operation, target, pageMeta);
}

SimpleBiz.router.on('after-render', onRender);
// เมื่อต้องการยกเลิก ให้ส่ง callback ตัวเดิม:
// SimpleBiz.router.off('after-render', onRender);
```

`operation` เป็น `navigation`, `partial`, `history` หรือ `null` สำหรับฟอร์ม;
`history` ไม่ได้บอกว่าเป็น Back หรือ Forward `pageMeta` เป็น `null` หากไม่มี
metadata ที่เข้าเงื่อนไขการเปลี่ยนหน้าหลัก

หากต้องการทราบว่าการ bind เสร็จแล้ว:

```js
document.addEventListener('spa:after-bind', function (event) {
    console.log('อัปเดต binding แล้ว', event.detail.pageMeta);
});
```

`spa:after-bind` เกิดเมื่อมี metadata และเกิดก่อน `spa:after-render`;
`spa:error` ใช้รับข้อผิดพลาด ส่วน `spa:abort` แจ้ง request ที่ถูกยกเลิก

## 6. ตรวจสอบเมื่อไม่ทำงาน

1. ตรวจว่า URL เปิดตรงใน browser ได้และผู้ใช้มีสิทธิ์เข้าถึง
2. ตรวจว่า layout โหลด scripts ครบตามลำดับ และมี `#app-content`
3. ตรวจ Network: SPA request มี `X-SimpleBiz-SPA: 1` และ server ตอบ HTML สำเร็จ
4. ตรวจว่า view ส่ง `spaPage()` ไม่เกินหนึ่ง marker และ key ตรงกับ attribute
5. ตรวจว่าเป็น navigation/history ที่ target และ swap เข้าเงื่อนไข binding
6. ตรวจ Console และ event `spa:error`; หากส่งฟอร์มล้มเหลวตรวจผลฝั่ง server ก่อนส่งซ้ำ

ดู [คู่มือ SPA](./README.md) สำหรับรายละเอียด error, CSRF, history และข้อจำกัดทั้งหมด
