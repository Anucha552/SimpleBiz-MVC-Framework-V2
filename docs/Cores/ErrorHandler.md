# ErrorHandler Class Guide

คลาส `ErrorHandler` ใช้สำหรับจัดการข้อผิดพลาด (HTTP Errors) ทั้งในรูปแบบ **Web (HTML)** และ **API (JSON)** ภายในแอปพลิเคชันของคุณ โดยจะเลือกประเภทการตอบกลับอัตโนมัติตามเส้นทางคำขอ

- ถ้า URL ขึ้นต้นด้วย `/api` → ส่งกลับเป็น JSON
- ถ้าไม่ใช่ → ส่งกลับเป็น HTML View
- หน้าเว็บ error ใช้ธีมเดียวกัน และแสดงข้อความที่ระบุโดย escape HTML
- สำหรับ error 500 ข้อความรายละเอียดจะแสดงเฉพาะเมื่อเปิด debug ใน environment ที่ไม่ใช่ production

ไฟล์ใน `app/Views/errors` เป็น PHP template แบบ standalone ซึ่งรับตัวแปรจาก
`ErrorHandler` หรือ maintenance middleware และระบุชนิดตัวแปรด้วย `@var` เช่นเดียวกับ
view อื่นใน framework โดยตั้งใจไม่ใช้ `View` หรือ `$this` เพื่อให้แสดง error ได้แม้
บริการที่ใช้สร้าง `View` เช่น logger มีปัญหา

## ข้อผิดพลาดที่ไม่ได้จับ

Web entry point ลงทะเบียน handler หลังโหลด autoloader และก่อน session, config และฐานข้อมูล
เมื่อเกิด exception หรือ fatal error ที่จัดการได้ จะบันทึก event `application.exception`
หรือ `application.fatal` พร้อมชนิด ข้อความ ไฟล์ และบรรทัด จากนั้นส่ง HTTP 500
ใน development ที่เปิด `APP_DEBUG=true` หน้าเว็บจะแสดงประเภท ข้อความ ไฟล์ และบรรทัด
โดยไม่มี stack trace ส่วน production จะแสดงหน้าเว็บข้อความทั่วไป
และ JSON ข้อความทั่วไปสำหรับ API โดยไม่เปิดเผยรายละเอียด
การเรียก `response(500, $message)` หรือ `serverError($message)` โดยตรงจะบันทึก
`application.error_response` และใช้กฎ production เดียวกัน

ใน production warning, notice และ deprecation ที่เปิดรายงานจะบันทึกเป็น
`application.warning` แล้วทำงานต่อ; `E_USER_ERROR` และ `E_RECOVERABLE_ERROR`
จะหยุดทำงาน ส่วน development เปลี่ยน warning ที่รายงานเป็น exception
error ที่ถูก suppress ด้วย `@` หรือถูกปิดใน `error_reporting` จะไม่ถูกจัดการ

ตรวจ log ที่ `storage/logs/` และใช้ request ID เชื่อมโยงกับ request ที่เกี่ยวข้อง
หาก logger ใช้ไม่ได้หรือถูกปิด จะใช้ PHP/server error log แทน รวมถึงช่วงก่อนโหลด config
จำกัดสิทธิ์เข้าถึง log และหลีกเลี่ยงใส่ข้อมูลลับในข้อความ exception หรือ URL เพราะ
ข้อความ error จาก PHP หรือ dependency อาจมีข้อมูลที่ระบบ redaction ระบุไม่ได้
ข้อผิดพลาดก่อน autoloader หรือ process ถูกระบบปฏิบัติการหยุด อาจไม่ผ่าน handler นี้

หากไม่พบ autoloader หรือ `.env` ระบบบันทึกสาเหตุลง PHP error log และตอบ 500
เป็นหน้าเว็บข้อความทั่วไปหรือ JSON ทั่วไปสำหรับ API โดยจะแสดงคำแนะนำสำหรับเว็บเฉพาะ
เมื่อกำหนด `APP_ENV=development` และ `APP_DEBUG=true` ใน environment ของ process
ก่อนเริ่มแอป การตอบกลับช่วง bootstrap มี security headers พื้นฐาน แต่ยังไม่ส่ง CORS
headers หาก CORS middleware ยังไม่ได้ทำงาน เพื่อไม่อนุญาต origin โดยไม่ตรวจ config

เมื่อเกิด unhandled exception จะไม่เรียก middleware `after()` ที่เหลือ หากต้อง cleanup
ทรัพยากรให้ใช้ `finally` ในโค้ดที่เป็นเจ้าของทรัพยากรเอง และใช้ `application.exception`
หรือ `application.fatal` แทน `request.completed` เพื่อตรวจสอบคำขอที่ล้มเหลว
หากมี output buffer ที่ล้างไม่ได้ หรือมีข้อมูลส่งไปแล้ว จะไม่สามารถรับประกันได้ว่า
response จะไม่มีข้อมูลเดิมปะปนหรือเปลี่ยน status ได้

---

## 1️⃣ แนวคิดการทำงาน

```
Controller → เรียก ErrorHandler → คืนค่า Response → ส่งออกไปยัง Browser / API Client

ตัวอย่างเส้นทาง:

/api/users/99   → JSON Error
/users/99       → HTML Error Page
```

## 2️⃣ วิธีใช้งานหลัก

### ✅ แบบที่ 1: คืนค่า Response (แนะนำใน Controller)

ใช้เมื่อคุณต้องการ return กลับไปยังระบบ Router

```php
use App\Core\ErrorHandler;

return ErrorHandler::response(404, 'ไม่พบหน้า');
```

**เหมาะสำหรับ:**
- ภายใน Controller
- ต้องการให้ Router เป็นผู้ส่ง Response

### ✅ แบบที่ 2: แสดงทันทีและหยุดการทำงาน

ใช้เมื่อคุณต้องการแสดง error แล้วหยุดสคริปต์ทันที

```php
use App\Core\ErrorHandler;

ErrorHandler::show(404, 'ไม่พบหน้า');
```

จะทำงานดังนี้:
- ล้าง output buffer ทั้งหมด
- ส่ง Response
- exit ทันที

## 3️⃣ Shortcut Methods ที่มีให้

เพื่อความสะดวก มีเมธอดสำเร็จรูปดังนี้

- **404 Not Found**
  ```php
  ErrorHandler::notFound('ไม่พบข้อมูล');
  ```
- **403 Forbidden**
  ```php
  ErrorHandler::forbidden('ไม่มีสิทธิ์เข้าถึง');
  ```
- **405 Method Not Allowed**
  ```php
  ErrorHandler::methodNotAllowed('เมธอดไม่ถูกต้อง');
  ```
- **500 Internal Server Error**
  ```php
  ErrorHandler::serverError('เกิดข้อผิดพลาดภายในเซิร์ฟเวอร์');
  ```
- **503 Service Unavailable**
  ```php
  ErrorHandler::maintenance('ปิดปรับปรุงระบบชั่วคราว');
  ```

## 4️⃣ การใช้งานใน Controller (ตัวอย่างจริง)

**ตัวอย่าง Web Controller**

```php
public function show(int $id)
{
    $user = User::find($id);

    if (!$user) {
        return ErrorHandler::response(404, 'ไม่พบผู้ใช้');
    }

    return view('users.show', compact('user'));
}
```

**ตัวอย่าง API Controller**

```php
public function show(int $id)
{
    $user = User::find($id);

    if (!$user) {
        return ErrorHandler::response(404);
    }

    return Response::apiSuccess($user);
}
```

ระบบจะตอบกลับเป็น JSON อัตโนมัติ:

```json
{
  "status": "error",
  "message": "ไม่พบข้อมูลที่ต้องการ"
}
```

## 5️⃣ การสร้างหน้า Error HTML

**ตำแหน่งไฟล์:**

```
app/Views/errors/
```

**ตัวอย่างโครงสร้าง:**

```
404.php
403.php
500.php
503.php
```

**ตัวอย่างไฟล์ 404.php**

```php
<!DOCTYPE html>
<html>
<head>
    <title>404 Not Found</title>
</head>
<body>
    <h1>404</h1>
    <p><?= $error ?? 'ไม่พบหน้า' ?></p>
</body>
</html>
```

**ตัวแปรที่ส่งเข้า View:**
- `$error`

## 6️⃣ รหัส HTTP ที่รองรับ

| Code | ความหมาย                |
|------|-------------------------|
| 404  | ไม่พบข้อมูล             |
| 403  | ไม่มีสิทธิ์             |
| 405  | เมธอดไม่ถูกต้อง         |
| 500  | เซิร์ฟเวอร์ผิดพลาด      |
| 503  | ปิดปรับปรุงระบบ         |

หากไม่มี View ตามรหัสที่เรียก ระบบจะใช้หน้าทั่วไปและคงรหัส HTTP ที่ระบุไว้

## 7️⃣ แนวทางที่แนะนำ (Best Practice)

- ✅ ใน Controller ให้ใช้ `return ErrorHandler::response()`
- ✅ ในระดับระบบ (Router / Middleware) ใช้ `ErrorHandler::show()`
- ✅ แยก Web และ API ด้วย prefix `/api`
- ✅ สร้างไฟล์ error view ให้ครบทุกสถานะสำคัญ

## 8️⃣ ตัวอย่าง Flow ทั้งระบบ

```
Request → Router → Controller
                     ↓
               เกิด Error
                     ↓
             ErrorHandler::response()
                     ↓
               Response::html() / Response::apiError()
                     ↓
                  Browser / API
```

## 9️⃣ สรุปแนวคิดสำคัญ

ErrorHandler ทำหน้าที่เป็น “ศูนย์กลางการจัดการ Error” ของ Framework

**ข้อดีของโครงสร้างนี้:**
- แยก Error ออกจาก Controller
- รองรับ Web + API ในคลาสเดียว
- ลดการเขียนโค้ดซ้ำ
- ควบคุมมาตรฐาน Response ได้ทั้งระบบ
