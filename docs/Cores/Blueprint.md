# Blueprint Class Guide

คลาส `Blueprint` ใช้สำหรับกำหนดโครงสร้างตารางฐานข้อมูลแบบเป็นขั้นตอน (Fluent API) และสามารถแปลงเป็นคำสั่ง SQL ได้อัตโนมัติ รองรับทั้งการสร้างตารางใหม่ และการแก้ไขตารางเดิม

เหมาะสำหรับใช้ร่วมกับระบบ Migration หรือระบบติดตั้งฐานข้อมูลของ Framework

---

# 1) การเริ่มต้นใช้งาน

```php
use App\Core\Blueprint;

$blueprint = new Blueprint('users');
```

กำหนดชื่อ table ตอนสร้าง instance

---

# 2) การสร้างตาราง (Create Table)

ตัวอย่างพื้นฐาน

```php
$blueprint = new Blueprint('users');

$blueprint->increments('id');
$blueprint->string('username', 150)->unique();
$blueprint->string('email')->nullable();
$blueprint->boolean('is_active', false, 1);
$blueprint->timestamps();

$sql = $blueprint->toCreateSql();
```

ผลลัพธ์จะเป็นคำสั่ง SQL สำหรับสร้างตาราง

---

# 3) ประเภทคอลัมน์ที่รองรับ

## กลุ่มตัวเลข

```php
$blueprint->integer('age');
$blueprint->smallInteger('level');
$blueprint->bigInteger('total');
$blueprint->unsignedInteger('points');
$blueprint->decimal('price', 10, 2);
$blueprint->float('rating');
$blueprint->double('score');
```

---

## กลุ่มข้อความ

```php
$blueprint->string('username', 150);
$blueprint->char('country_code', 2);
$blueprint->text('description');
$blueprint->mediumText('content');
$blueprint->longText('full_content');
```

---

## Boolean

```php
$blueprint->boolean('is_active', false, 1);
```

---

## วันที่และเวลา

```php
$blueprint->date('birth_date');
$blueprint->time('start_time');
$blueprint->dateTime('event_time');
$blueprint->timestamp('created_at');
```

---

## JSON

```php
$blueprint->json('settings');
```

---

## UUID

```php
$blueprint->uuid('uuid');
```

---

## ENUM

```php
$blueprint->enum('status', ['active', 'inactive'], false, 'active');
```

---

## Binary

```php
$blueprint->binary('file_data');
```

---

# 4) การกำหนดค่าเพิ่มเติมของคอลัมน์

สามารถ chain method ต่อได้ เช่น

```php
$blueprint->string('email')
          ->nullable()
          ->unique()
          ->default('example@email.com');
```

---

# 5) Primary Key

แบบ single column

```php
$blueprint->increments('id');
```

แบบหลายคอลัมน์

```php
$blueprint->primary(['user_id', 'order_id']);
```

---

# 6) Index

เพิ่ม index ธรรมดา

```php
$blueprint->index('username');
```

เพิ่ม unique index

```php
$blueprint->unique('email');
```

หลายคอลัมน์

```php
$blueprint->index(['first_name', 'last_name']);
```

---

# 7) Foreign Key

แบบเต็มรูปแบบ

```php
$blueprint->unsignedBigInteger('user_id');

$blueprint->foreign('user_id')
          ->references('id')
          ->on('users')
          ->onDelete('CASCADE');
```

แบบ shorthand

```php
$blueprint->foreignId('user_id')
          ->references('id')
          ->on('users');
```

---

# 8) Timestamps

```php
$blueprint->timestamps();
```

จะสร้าง:

- created_at
- updated_at

---

# 9) Soft Deletes

```php
$blueprint->softDeletes();
```

จะสร้าง:

- deleted_at

---

# 10) การแปลงเป็น SQL

## สร้างตาราง

```php
$sql = $blueprint->toCreateSql();
```

`toCreateSql()` อาจคืนค่าได้ 2 แบบ:
- `string` สำหรับกรณีทั่วไป
- `array` สำหรับ SQLite (เช่น มี index ปกติที่ต้องสร้างแยกด้วย `CREATE INDEX`)

---

## แก้ไขตาราง (Add Column)

```php
$stmts = $blueprint->toAlterAddSql();
```

สำหรับ migration ให้ใช้ `table()` เพื่อเพิ่มคอลัมน์ ดัชนี และ constraint:

```php
$this->table('users', function (Blueprint $table) {
    $table->foreign('role_id')
          ->references('id')
          ->on('roles')
          ->onDelete('SET NULL');
});
```

คอลัมน์ `role_id` และตาราง `roles` ต้องมีอยู่แล้ว และข้อมูลเดิมต้องไม่ขัดกับ foreign key
เมื่อต้องเพิ่มคอลัมน์ใหม่พร้อม foreign key สามารถใช้ `foreignId()` ใน callback เดียวกัน

- MySQL/MariaDB ใช้ `ALTER TABLE` โดยฐานข้อมูลตรวจสอบ constraint และข้อมูล
- SQLite สร้างตารางใหม่ภายใน transaction พร้อมคัดลอกข้อมูล ดัชนี และ trigger เดิม
  จึงอาจใช้เวลาสำหรับตารางขนาดใหญ่ และไม่สามารถเรียก `table()` ภายใน transaction ที่เปิดอยู่แล้ว
- SQLite ข้าม index ชื่อเดิมที่มีนิยามตรงกัน แต่จะแจ้ง error หากชื่อซ้ำและนิยามต่างกัน
- SQLite ไม่สามารถเพิ่ม table constraint ด้วย `toAlterAddSql()` โดยตรง ให้ใช้ `table()` แทน
- `toAlterAddSql()` คืนค่า SQL เท่านั้น จึงไม่ตรวจว่า index ที่มีอยู่ตรงกับนิยามที่ต้องการหรือไม่
- การเพิ่ม primary key หรือ constraint ที่ขัดกับโครงสร้างหรือข้อมูลเดิมจะเกิด error ไม่ได้แก้ข้อมูลเดิมให้อัตโนมัติ
- ใช้ `Schema::dropForeignKeys($this->db, 'users', ['fk_users_role_id'])` เพื่อลบ foreign key
  ที่สร้างโดย Blueprint ใน migration; SQLite จะสร้างตารางใหม่ และต้องระบุชื่อ constraint ที่สร้างโดย Blueprint
- `table()` ยังไม่มีเมธอดสำหรับลบ index หรือเปลี่ยนชนิดคอลัมน์

---

# 11) ตัวอย่าง Migration แบบเต็ม

```php
$blueprint = new Blueprint('posts');

$blueprint->increments('id');
$blueprint->string('title', 200);
$blueprint->text('content');
$blueprint->unsignedBigInteger('user_id');

$blueprint->foreign('user_id')
          ->references('id')
          ->on('users')
          ->onDelete('CASCADE');

$blueprint->timestamps();

$sql = $blueprint->toCreateSql();
```

---

# 12) แนวทางการใช้งานที่แนะนำ

- ใช้ `increments()` สำหรับ primary key มาตรฐาน
- ใช้ `foreignId()` สำหรับ foreign key
- ใช้ `decimal()` สำหรับเงิน หลีกเลี่ยง float
- ใช้ `timestamps()` ในทุกตารางที่เป็นข้อมูลธุรกิจ
- ใช้ `softDeletes()` ถ้าต้องการระบบลบแบบไม่ทำลายข้อมูลจริง

---

# 13) หมายเหตุเรื่อง Database Driver

Blueprint รองรับ:
- MySQL
- SQLite

พฤติกรรมที่ต่างกันตาม driver ที่ควรรู้:
- `AUTO_INCREMENT` (MySQL) จะถูกแปลงเป็น `PRIMARY KEY AUTOINCREMENT` ใน SQLite
- `UNSIGNED` และ `COMMENT` ของคอลัมน์ไม่มีผลใน SQLite
- บางชนิดข้อมูลจะ normalize ใน SQLite เช่น `JSON`/`ENUM` → `TEXT`, `TIMESTAMP` → `DATETIME`
- ค่า default แบบ raw ที่มี `ON UPDATE` จะถูกลดรูปเป็น `CURRENT_TIMESTAMP` ใน SQLite
- index ปกติใน SQLite มักถูกสร้างเป็นคำสั่งแยกหลัง `CREATE TABLE`

---

จบคู่มือ Blueprint