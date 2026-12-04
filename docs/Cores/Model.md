# คู่มือใช้งาน Model

เอกสารนี้อธิบายการเรียกใช้ Model ที่มีอยู่ในแอป เช่น `Files` และ `Folders` สำหรับค้นหา เพิ่ม แก้ไข และลบข้อมูล ตัวอย่างสมมติว่าแอปตั้งค่าการเชื่อมต่อฐานข้อมูลไว้แล้ว

ผลลัพธ์จากการอ่านเป็น array ไม่ใช่ Model object: `get()` คืน array ของแถว, ส่วน `first()` และ `find()` คืนแถวเดียวหรือ `null`

## รูปแบบการ chain

เริ่ม query ด้วย static method ของ Model เช่น `Files::where(...)` หรือ `Folders::select(...)` แล้วต่อ method เพื่อกรอง เลือก หรือเรียงข้อมูล ปิดท้ายด้วย method ที่อ่านหรือเปลี่ยนข้อมูล:

```php
$files = Files::where('owner_id', '=', $ownerId)
    ->where('folder_id', '=', $folderId)
    ->orderBy('name')
    ->get();
```

ทุก method ในช่วงก่อน `get()` เป็นการต่อเงื่อนไขกับ query เดิม ส่วน `get()` เป็นจุดที่อ่านข้อมูลและคืนผลลัพธ์ ตัวอย่างรูปแบบเดียวกันนี้ใช้กับ `first()`, `paginate()`, aggregate, `update()` และการลบ

ใช้ `Model::query()` เมื่อต้องการเริ่มจาก query เปล่าแล้วค่อยต่อเงื่อนไข:

```php
$files = Files::query()
    ->where('owner_id', '=', $ownerId)
    ->whereNull('folder_id')
    ->orderBy('name')
    ->get();
```

ใช้ `query()` เมื่อเงื่อนไขบางส่วนขึ้นอยู่กับ input หรือสถานการณ์ เช่น ตัวกรองค้นหาที่ผู้ใช้อาจเว้นว่างไว้; เริ่มจาก builder แล้วเพิ่มเฉพาะเงื่อนไขที่ต้องใช้ หากรู้เงื่อนไขแรกอยู่แล้ว ใช้ static shortcut อย่าง `Files::where(...)` ได้เลย ทั้งสองแบบ chain ต่อได้เหมือนกัน

```php
$query = Files::query()->where('owner_id', '=', $ownerId);

if ($folderId === null) {
    $query->whereNull('folder_id');
} else {
    $query->where('folder_id', '=', $folderId);
}

if ($keyword !== '') {
    $query->where('name', 'LIKE', '%' . $keyword . '%');
}

$files = $query->orderBy('name')->get();
```

## 1. เริ่มค้นหาและกรองข้อมูล

เมธอดเริ่ม query คืน builder เพื่อให้ต่อ method ในกลุ่มอื่นได้

- `query()` เริ่ม query เปล่า
- `where($column, $operator, $value)` กรองตามค่า เช่น `where('owner_id', '=', $ownerId)`; เขียนแบบย่อ `where('owner_id', $ownerId)` ได้เช่นกัน
- `orWhere($column, $operator, $value)` เพิ่มเงื่อนไข OR
- `whereIn($column, $values)` เลือกแถวที่ค่าคอลัมน์อยู่ในรายการ; ถ้ารายการว่างจะไม่พบแถว
- `whereNull($column)` และ `whereNotNull($column)` เลือกแถวที่คอลัมน์เป็นหรือไม่เป็น `NULL`
- `whereRaw($sql, $bindings)` ใช้เงื่อนไข SQL ที่รูปแบบปกติไม่รองรับ โดยส่งค่าผ่าน bindings แยกจาก SQL
- `find($id)` บน Model ค้นหาแถวด้วย primary key และคืนแถวหรือ `null`

ตัวอย่างกรองข้อมูลโดยคำนึงถึงเจ้าของไฟล์:

```php
$file = Files::where('id', '=', $fileId)
    ->where('owner_id', '=', $ownerId)
    ->first();
```

`find()` ของ Model ใช้ primary key ของ Model ส่วน `find()` ที่ต่อจาก `query()` ใช้คอลัมน์ `id`. หากต้องค้นหาด้วยเงื่อนไขอื่น ให้ใช้ `where(...)->first()`.

ไม่รองรับการจัดกลุ่มเงื่อนไขด้วย nested closure เช่น `where(function (...) { ... })` บน Model query. เมื่อ Model ใช้ soft delete ให้ระวัง `orWhere()` ระดับบนสุด เพราะ OR อาจทำให้แถวที่ถูกลบแบบ soft delete ปรากฏในผลลัพธ์ได้

## 2. เลือกคอลัมน์และจัดรูปแบบผลลัพธ์

method กลุ่มนี้ต่อกับ query ก่อนเรียก method อ่านข้อมูล:

- `select($columns)` ระบุคอลัมน์ที่ต้องการ เช่น `select(['id', 'name'])`
- `distinct()` เลือกแถวที่ไม่ซ้ำ
- `join()`, `leftJoin()` และ `rightJoin()` เชื่อมข้อมูลจากอีกตาราง โดยรับชื่อตาราง คอลัมน์แรก operator และคอลัมน์ที่สอง
- `groupBy($columns)` จัดกลุ่มแถว
- `having($column, $operator, $value)` และ `orHaving(...)` กรองผลหลังจัดกลุ่ม

ตัวอย่างเลือกบางคอลัมน์และเรียงตามชื่อ:

```php
$files = Files::select(['id', 'name', 'size'])
    ->where('owner_id', '=', $ownerId)
    ->orderBy('name')
    ->get();
```

## 3. เรียงและจำกัดจำนวน

- `orderBy($column, $direction)` เรียงข้อมูล; ทิศทางเป็น `ASC` หรือ `DESC` และค่าเริ่มต้นคือ `ASC`
- `limit($number)` จำกัดจำนวนแถว
- `offset($number)` ข้ามแถวแรกตามจำนวนที่ระบุ
- `paginate($perPage, $page)` อ่านข้อมูลเป็นหน้า พร้อมข้อมูลประกอบสำหรับแบ่งหน้า

```php
$page = Files::where('owner_id', '=', $ownerId)
    ->orderBy('name')
    ->paginate(20, 1);
```

`paginate()` คืน array รูปแบบ `['data' => [...], 'meta' => [...]]`; ใน `meta` มี `total`, `per_page`, `current_page`, `last_page`, `from` และ `to`.

## ใช้ `query()` ทำ CRUD

`Files::query()` หรือ `Folders::query()` เริ่ม builder สำหรับ Model นั้น เมธอดที่ใช้กรองจะ chain ต่อกัน แล้วปิดท้ายด้วยเมธอด CRUD ซึ่งคืนผลลัพธ์ของการทำงาน ไม่ใช่ builder

### Create: เพิ่มข้อมูล

เมธอดที่ใช้:

- `insert($data)` เพิ่มข้อมูลและคืน `bool` เพื่อบอกว่าสำเร็จหรือไม่
- `insertGetId($data)` เพิ่มข้อมูลและคืน ID (คืน `0` หากไม่มี ID)

เมื่อฐานข้อมูล insert ไม่สำเร็จ `insert()`, `insertGetId()` และ `Model::create()`
จะส่ง exception ต่อ ไม่คืน `false` หรือ `0` แทนข้อผิดพลาดอีกต่อไป ผู้เรียกเดิมที่
ตรวจสอบค่าเหล่านั้นเพื่อจับ database error ควรปรับไปใช้ `try/catch` ตามความเหมาะสม
ส่วนข้อมูลว่างยังคงทำให้ `insert()` คืน `false` และ `insertGetId()` คืน `0`

```php
$folderId = Folders::query()->insertGetId([
    'name' => 'Reports',
    'owner_id' => $ownerId,
    'parent_id' => $parentFolderId,
]);
```

ทั้งสองเมธอดใช้การกรองฟิลด์และ timestamps ของ Model เช่นเดียวกับ `create($data)` ซึ่งเป็น static method ของ Model ไม่ใช่เมธอดบน query builder

### Read: อ่านข้อมูล

เมธอดที่ใช้ประกอบ query:

- เลือกและกรอง: `select()`, `where()`, `orWhere()`, `whereIn()`, `whereNull()`, `whereNotNull()`, `whereRaw()`
- เชื่อมและจัดกลุ่ม: `join()`, `leftJoin()`, `rightJoin()`, `groupBy()`, `having()`, `orHaving()`, `distinct()`
- เรียงและจำกัด: `orderBy()`, `limit()`, `offset()`

เมธอดที่ใช้ดึงผลลัพธ์:

- `get()` คืนรายการแถวเป็น array
- `first()` คืนแถวแรกหรือ `null`
- `find($id)` คืนแถวที่มี `id` ตรงกับค่า หรือ `null`
- `paginate($perPage, $page)` คืน `data` พร้อม `meta`
- `count()`, `sum()`, `avg()`, `min()`, `max()` คืนค่าที่คำนวณจากแถวที่กรองไว้

```php
$files = Files::query()
    ->select(['id', 'name', 'size'])
    ->where('owner_id', '=', $ownerId)
    ->where('folder_id', '=', $folderId)
    ->orderBy('name')
    ->get();

$fileCount = Files::query()
    ->where('owner_id', '=', $ownerId)
    ->count();
```

`find()` บน builder ใช้คอลัมน์ `id`; หากต้องค้นด้วย primary key ชื่ออื่น ให้ใช้ `where($column, '=', $id)->first()`. `find()` ที่เรียกโดยตรงบน Model ใช้ primary key ที่ Model กำหนด

### Update: แก้ไขข้อมูล

ใช้เมธอดกรอง เช่น `where()`, `whereIn()` หรือ `whereNull()` ก่อน `update($data)`. `update()` คืนจำนวนแถวที่เปลี่ยน และใช้การกรองฟิลด์กับ timestamps ของ Model

```php
$updatedRows = Folders::query()
    ->where('id', '=', $folderId)
    ->where('owner_id', '=', $ownerId)
    ->update(['name' => 'Annual Reports']);
```

### Delete: ลบข้อมูล

เมธอดที่ใช้:

- `delete()` ลบแถวที่ตรงเงื่อนไข; ถ้า Model เปิด soft delete จะทำเครื่องหมายใน `deleted_at` แทนการลบจริง
- `withTrashed()` ปรับ query ให้รวมแถวที่ soft delete แล้ว
- `onlyTrashed()` ปรับ query ให้เลือกเฉพาะแถวที่ soft delete แล้ว
- `restore()` คืนสถานะแถวที่เลือกไว้ และคืนจำนวนแถวที่เปลี่ยน
- `forceDelete()` ลบแถวจริงและคืนจำนวนแถวที่ลบ

เมื่อฐานข้อมูลลบไม่สำเร็จ `delete()` และ `forceDelete()` จะส่ง exception ต่อแทนการคืน
`0`; ค่า `0` หมายถึงไม่มีแถวที่ตรงเงื่อนไข การเปลี่ยนแปลงนี้อาจกระทบโค้ดเดิมที่ใช้
`0` ตรวจสอบทั้งกรณีล้มเหลวและไม่พบข้อมูล

```php
$deletedRows = Files::query()
    ->where('id', '=', $fileId)
    ->where('owner_id', '=', $ownerId)
    ->delete();

$restoredRows = Files::query()
    ->onlyTrashed()
    ->where('id', '=', $fileId)
    ->where('owner_id', '=', $ownerId)
    ->restore();

$permanentlyDeletedRows = Files::query()
    ->withTrashed()
    ->where('id', '=', $fileId)
    ->where('owner_id', '=', $ownerId)
    ->forceDelete();
```

ใส่เงื่อนไขที่เจาะจงก่อน `update()`, `delete()`, `restore()` หรือ `forceDelete()` ทุกครั้ง อย่าพึ่งพาเงื่อนไข soft delete อัตโนมัติเป็นตัวจำกัดแถว `restore()` และ soft delete จะอัปเดต `updated_at` ด้วยเมื่อ Model ใช้ timestamps

## ใช้ SQL ดิบใน Model query

Model ไม่มีเมธอดสำหรับส่งคำสั่ง SQL เต็ม ๆ โดยตรง แต่มีช่องทางสำหรับ SQL ดิบในส่วนที่จำเป็น:

- `whereRaw($sql, $bindings)` เพิ่มเงื่อนไข SQL ใน `WHERE` และยัง bind ค่าข้อมูลแยกจาก SQL ได้
- `RawExpression` ใช้ใส่ expression SQL ในตำแหน่งที่รองรับ เช่น คอลัมน์ `select()`, argument ของ aggregate (`sum()`, `avg()`, `min()`, `max()`) และค่าของ `insert()` / `update()`

`RawExpression` คือ object ที่ห่อข้อความ SQL เพื่อระบุให้ query builder นำข้อความนั้นไปใช้เป็น expression ตามเดิม แทนการ escape เป็นชื่อคอลัมน์หรือ bind เป็นค่าข้อมูลทั่วไป ตัวมันเองไม่ได้รัน query ใช้เมื่อต้องการให้ฐานข้อมูลคำนวณหรือประมวลผล เช่น เรียก SQL function, สร้างคอลัมน์คำนวณในผลลัพธ์ หรือใช้ expression เป็นค่าตอนเพิ่ม/แก้ไขข้อมูล

ตัวอย่าง `whereRaw()` โดยใช้ `?` เป็น placeholder:

```php
$files = Files::query()
    ->whereRaw('size >= ? AND owner_id = ?', [$minSize, $ownerId])
    ->get();
```

สามารถส่ง named bindings ได้เช่นกัน:

```php
$files = Files::query()
    ->whereRaw('size >= :min_size', ['min_size' => $minSize])
    ->get();
```

ตัวอย่างใช้ `RawExpression` ในรายการคอลัมน์ที่เลือก:

```php
use App\Core\RawExpression;

$files = Files::query()
    ->select([
        'id',
        'name',
        new RawExpression('LOWER(name) AS normalized_name'),
    ])
    ->where('owner_id', '=', $ownerId)
    ->get();
```

`RawExpression` จะถูกนำไปใช้เป็น SQL ตามที่ส่งเข้าไป และไม่มี bindings แยกสำหรับ expression นั้น ใช้เฉพาะ SQL ที่ผู้พัฒนาเป็นผู้กำหนด ห้ามนำ input จากผู้ใช้มาต่อใน `whereRaw()` หรือ `RawExpression`; ให้ส่งค่าผ่าน `$bindings` ใน `whereRaw()` แทน นอกจากนี้ คอลัมน์ใน `insert()` และ `update()` ยังต้องผ่านฟิลด์ที่ Model อนุญาตด้วย

## ข้อควรระวัง

- ค่าที่ใช้ใน `where()` และข้อมูลที่บันทึกจะถูก bind แยกจาก SQL; อย่าต่อค่าจากผู้ใช้เข้า SQL
- ใช้ operator ที่กำหนดไว้ในโค้ด เช่น `=`, `>`, `LIKE`; อย่ารับ operator จาก input
- SQL ดิบและ `RawExpression` ควรใช้เฉพาะเมื่อ method ปกติไม่เพียงพอ
- เงื่อนไขที่กำหนดเองต้องเป็นตัวจำกัดแถวของคำสั่งเปลี่ยนแปลง อย่าพึ่งพาเงื่อนไข soft delete อัตโนมัติ
