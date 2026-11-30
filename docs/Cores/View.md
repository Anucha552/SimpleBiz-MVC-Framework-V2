# SimpleBiz View System Guide

คู่มือนี้อธิบาย API ของ `App\Core\View` ตามโค้ดปัจจุบัน ครอบคลุมการเรนเดอร์เทมเพลต, layout, section, slot, component, shared data และ composer

ระบบนี้ใช้ไฟล์ PHP เป็นเทมเพลตและมี API บางส่วนคล้าย Laravel แต่ไม่ใช่ Blade: ไม่มีคำสั่ง Blade เช่น `@if` หรือ `@foreach` และไม่ escape output ให้อัตโนมัติ

## 1. ตำแหน่งไฟล์และชื่อเทมเพลต

ค่าเริ่มต้นของ view base path คือ `app/Views`. กำหนด base path เองได้ด้วย:

```php
View::setBasePath(__DIR__ . '/../Views');
```

ชื่อเทมเพลตใช้ได้ทั้งรูปแบบ slash และ dot และละ `.php` ได้:

| ชื่อที่ส่งให้ View | ไฟล์ที่โหลด |
| --- | --- |
| `home/index` | `app/Views/home/index.php` |
| `home.index` | `app/Views/home/index.php` |
| `home.index.php` | `app/Views/home/index.php` |

ระบบคงตัวพิมพ์เล็กใหญ่ตามชื่อที่ระบุ บน Linux ต้องตรงกับชื่อไฟล์จริง

ชื่อว่าง, absolute path, path segment `..` และ null byte จะถูกปฏิเสธ ส่วนไฟล์ที่ resolve ออกนอก base path เช่น symlink ที่ชี้ออกนอกโฟลเดอร์จะไม่ถูกโหลด

## 2. สร้าง View และส่งข้อมูล

สร้าง View จากชื่อเทมเพลตและอาร์เรย์ข้อมูล:

```php
use App\Core\View;

$view = new View('home.index', [
    'title' => 'Dashboard',
    'user' => 'Anucha',
]);

$html = $view->render(); // คืน HTML เป็น string
```

หรือใช้ `show()` เพื่อเรนเดอร์และ echo ผลลัพธ์ทันที:

```php
(new View('home.index', ['title' => 'Dashboard']))
    ->show();
```

ใน `app/Views/home/index.php` ตัวแปรในอาร์เรย์จะใช้เป็นตัวแปร PHP:

```php
<h1><?= $this->e($title) ?></h1>
<p>Welcome <?= $this->e($user) ?></p>
```

แนะนำให้ใช้ `$this->e()` กับค่าที่นำไปแสดงใน HTML โดยเฉพาะข้อมูลจากผู้ใช้

## 3. Layout และ Sections

กำหนด layout จาก Controller หรือจากเทมเพลต:

```php
$view = (new View('home.index', [
    'title' => 'Dashboard',
]))->layout('main');

return $view->render();
```

ชื่อ `main`, `layouts/main` และ `layouts.main` หมายถึง `app/Views/layouts/main.php`

ตัวอย่าง `app/Views/layouts/main.php`:

```php
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title><?= $this->e($this->yield('title', 'SimpleBiz')) ?></title>
</head>
<body>
    <main><?= $this->yield('content') ?></main>
</body>
</html>
```

ตัวอย่าง `app/Views/home/index.php`:

```php
<?php $this->section('title'); ?>
<?= $this->e($title) ?>
<?php $this->endSection(); ?>

<h1>Welcome to Dashboard</h1>
```

เมื่อเรนเดอร์ layout ระบบจะใส่ HTML ของ view หลักลงใน section `content` ให้อัตโนมัติเฉพาะเมื่อ view ยังไม่ได้กำหนด section ชื่อนี้ หาก view กำหนด `content` เอง แม้เป็นสตริงว่าง ระบบจะคงค่านั้นไว้

### Layout chain

ไฟล์ layout สามารถเรียก `$this->layout('base')` เพื่อกำหนด layout ถัดไป ระบบรองรับ chain สูงสุด 10 ชั้น

```php
<?php
// ภายในไฟล์ layout
$this->layout('base');
?>
```

## 4. Section

เริ่ม capture ด้วย `section($name)` และจบด้วย `endSection()`; อ่านค่าด้วย `yield($name, $default)`:

```php
<?php $this->section('sidebar'); ?>
<nav>
    <a href="/books">Books</a>
    <a href="/orders">Orders</a>
</nav>
<?php $this->endSection(); ?>
```

ใน layout:

```php
<aside><?= $this->yield('sidebar', '<p>No sidebar</p>') ?></aside>
```

Section ซ้อนกันได้และถูกเก็บแยกตามชื่อ:

```php
<?php
$this->section('outer');
echo 'Before ';
$this->section('inner');
echo 'Inner';
$this->endSection();
echo ' After';
$this->endSection();
?>
```

## 5. Slot

Slot ใช้ capture เนื้อหาและอ่านภายหลังด้วย `renderSlot($name, $default)`. ตัวอย่างกำหนด slot ก่อนเรนเดอร์ component:

```php
<?php $this->slot('header'); ?>
<h2>Book details</h2>
<?php $this->endSlot(); ?>

<?= $this->component('components.card', ['body' => 'Book information']) ?>
```

ใน `app/Views/components/card.php`:

```php
<section class="card">
    <header><?= $this->renderSlot('header', '') ?></header>
    <div><?= $this->e($body) ?></div>
</section>
```

Slot ซ้อนกันได้เช่นเดียวกับ section โดยใช้ `slot()` และ `endSlot()`

## 6. Partial, includeView และ Component

ทั้งสาม API ใช้เส้นทางเรนเดอร์ component เดียวกัน และส่งข้อมูลผ่าน shared data กับ composer

- `component($view, $data)` คืน HTML เป็น string
- `partial($view, $data)` เรนเดอร์แล้ว echo ทันที
- `includeView($view, $data)` เรนเดอร์แล้ว echo ทันที

```php
<?= $this->component('components.button', [
    'text' => 'Save',
    'type' => 'submit',
]) ?>

<?php $this->partial('partials/navbar', ['active' => 'books']); ?>

<?php $this->includeView('partials/footer', ['year' => date('Y')]); ?>
```

ใน component หรือ partial ใช้ข้อมูลที่ส่งเข้าไปเป็นตัวแปรปกติ:

```php
<button type="<?= $this->e($type) ?>">
    <?= $this->e($text) ?>
</button>
```

## 7. Shared Data และลำดับการรวมข้อมูล

แชร์ข้อมูลให้ทุก View ใน PHP process ปัจจุบันด้วย:

```php
View::share('appName', 'SimpleBiz');
```

อ่านในเทมเพลต:

```php
<header><?= $this->e($appName) ?></header>
```

ข้อมูลจะถูกรวมตามลำดับนี้ โดยค่าที่มาทีหลังทับค่าชื่อเดียวกัน:

1. ข้อมูลจาก `View::share()`
2. ข้อมูลที่ส่งให้ constructor
3. ข้อมูลเฉพาะ component/partial

ใช้ `View::shared()` เพื่ออ่าน shared data ทั้งหมด หรือ `View::shared('appName', 'default')` เพื่ออ่านค่าเดียวพร้อมค่าเริ่มต้น

## 8. View Composer

Composer เติมข้อมูลให้ view ที่ตรงกับชื่อหรือ wildcard และ callback ควรคืนค่าเป็น array:

```php
View::composer('home.*', function (View $view, array $data): array {
    return [
        'year' => date('Y'),
    ];
});
```

ชื่อ pattern รองรับทั้ง dot และ slash เช่น `home.*` หรือ `home/*`. Composer ทำงานกับ view หลัก, component/partial และ layout ที่ถูกเรนเดอร์

ในเทมเพลต:

```php
<footer>© <?= $this->e($year) ?></footer>
```

## 9. การเรนเดอร์ซ้ำและสถานะ

`render()` คืนค่า HTML และ `show()` echo HTML. หลัง render ระบบล้าง sections, slots และสถานะชั่วคราว แต่คง layout ที่ตั้งจากออบเจกต์ไว้ จึงเรียก render ซ้ำบนออบเจกต์เดิมและใช้ layout เดิมได้:

```php
$view = (new View('home.index', ['title' => 'Home']))
    ->layout('main');

$first = $view->render();
$second = $view->render();
```

## 10. Debug และข้อผิดพลาด

ค่า `app.debug` ใน Config กำหนด debug mode เมื่อสร้าง View. ตรวจและตั้งค่าได้ด้วย:

```php
$isDebug = View::isDebug();
View::setDebug(false);
```

ชื่อ path ที่ไม่ถูกต้องจะโยน `InvalidArgumentException`. ถ้าไม่พบ view/layout หรือไฟล์ไม่ผ่านการตรวจ base path ระบบจะบันทึก log และโยน `RuntimeException`; ใน production ข้อความ exception จะไม่เปิดเผยรายละเอียดภายใน

## 11. API ที่มีในปัจจุบัน

| API | หน้าที่ |
| --- | --- |
| `new View($name, $data = [])` | สร้าง view |
| `View::setBasePath($path)` | กำหนดโฟลเดอร์ Views |
| `View::setDebug($enabled)`, `View::isDebug()` | จัดการ/อ่าน debug mode |
| `$view->layout($name)` | กำหนด layout |
| `$view->section($name)`, `endSection()`, `yield($name, $default)` | capture และอ่าน section |
| `$view->slot($name)`, `endSlot()`, `renderSlot($name, $default)` | capture และอ่าน slot |
| `$view->component($name, $data)` | คืน HTML ของ component |
| `$view->partial($name, $data)`, `includeView($name, $data)` | เรนเดอร์และ echo view ย่อย |
| `View::share($key, $value)`, `View::shared($key, $default)` | แชร์และอ่านข้อมูล |
| `View::composer($pattern, $callback)` | ลงทะเบียน composer |
| `$view->e($value)` | escape ค่าเพื่อแสดงใน HTML |
| `$view->render()`, `$view->show()` | คืน HTML หรือ echo HTML |

ระบบ View เวอร์ชันนี้ **ไม่มี view cache** แล้ว เมธอด `cache()`, การสร้าง cache key และการติดตามไฟล์สำหรับ cache ถูกนำออกจากโค้ด ตัวอย่างหรือโค้ดเดิมที่เรียก `->cache()` ต้องลบการเรียกนั้นออก

## 12. แนวทางใช้งาน

- เตรียมข้อมูลและทำ business logic ใน Controller/Service แล้วส่งข้อมูลให้ View
- อย่า query database ในไฟล์เทมเพลต
- escape ค่าที่ไม่เชื่อถือด้วย `$this->e()` ก่อนแสดงใน HTML
- ใช้ composer สำหรับข้อมูลที่หลาย view ต้องใช้ร่วมกัน
- ตั้งชื่อไฟล์ให้ตรงตัวพิมพ์เล็กใหญ่ โดยเฉพาะเมื่อ deploy บน Linux
- ใช้ชื่อ view แบบ dot หรือ slash ให้สม่ำเสมอในโปรเจกต์
