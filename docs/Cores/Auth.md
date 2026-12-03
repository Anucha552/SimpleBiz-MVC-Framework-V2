# Auth System

`App\Core\Auth` จัดการการเข้าสู่ระบบ สถานะผู้ใช้ รหัสผ่าน และมีเมธอดสำหรับเรียกตรวจสิทธิ์และบทบาทผ่าน `Authorization`

```php
use App\Core\Auth;
```

## เข้าสู่ระบบ

ใช้ `attempt(array $credentials, bool $remember = false): bool` เมื่อต้องตรวจรหัสผ่าน:

```php
$success = Auth::attempt([
    'username' => $username, // หรือใช้ 'email' => $email
    'password' => $password,
], false);

if ($success) {
    // เข้าสู่ระบบสำเร็จ
} else {
    // ข้อมูลไม่ถูกต้อง บัญชีไม่พร้อมใช้งาน หรือถูกจำกัดการเข้าสู่ระบบ
}
```

ระบบค้นหา `users.username` หรือ `users.email` ตามรูปแบบของค่าที่ส่งมา ตรวจ `password`, `status = 'active'` และ `deleted_at IS NULL` จากนั้นสร้าง session และโหลดสิทธิ์เข้า cache ดู [โครงสร้างตารางผู้ใช้](../../database/migrations/system/2024_01_01_000001_create_users_table.php)

`login($user, bool $remember = false): void` เป็นคนละเมธอด: รับ array หรือ object ที่มี `id` ของผู้ใช้ที่ผ่านการยืนยันตัวตนแล้ว **ไม่ได้ตรวจรหัสผ่าน** จึงไม่ควรรับ ID จากผู้ใช้ที่ยังไม่ได้ยืนยันตัวตนมาเรียกโดยตรง เมธอดจะโหลดบัญชี active ที่ยังไม่ถูกลบจากฐานข้อมูลอีกครั้ง และออกจากระบบหากไม่พบ

`loginById(int $userId, bool $remember = false): bool` ก็ไม่ได้ตรวจรหัสผ่านเช่นกัน ใช้เฉพาะเมื่อผู้เรียกยืนยันตัวตนด้วยวิธีอื่นอย่างปลอดภัยแล้ว

## ตรวจสอบผู้ใช้และออกจากระบบ

```php
if (Auth::check()) {
    $user = Auth::user(); // array|null
    $userId = Auth::id(); // int|null
}

if (Auth::guest()) {
    // ยังไม่ได้เข้าสู่ระบบ
}

Auth::logout();
```

`Auth::user()` คืนข้อมูลผู้ใช้เป็น array หรือ `null` ไม่ใช่ string หากแสดงใน HTML ให้เลือกฟิลด์และ escape เช่น:

```php
$user = Auth::user();
$name = $user['name'] ?? $user['username'] ?? 'Guest';
echo htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
```

`logout()` ลบ authentication ID ออกจาก session ลบ remember token และ cookie เมื่อเกี่ยวข้อง และ regenerate session ID; ไม่ได้ล้างข้อมูลทุกตัวใน session หรือเรียก `invalidatePermissionCache()` โดยตรง การ login ปกติจะล้าง cache สิทธิ์เก่าก่อนโหลดใหม่

## Remember Me

ส่ง `true` เป็นอาร์กิวเมนต์ที่สองของ `attempt()`, `login()` หรือ `loginById()` เพื่อเปิดใช้ remember me:

```php
Auth::attempt(['email' => $email, 'password' => $password], true);
```

- ต้องตั้ง `APP_KEY` ให้ไม่ว่าง มิฉะนั้นการเข้าสู่ระบบปกติยังทำได้ แต่ remember me ถูกปิด
- เก็บ SHA-256 hash ของ token ใน `users.remember_token` และลงลายเซ็น cookie ด้วย HMAC
- Cookie มีอายุ 30 วัน ใช้ `HttpOnly`, `SameSite` ตาม `REMEMBER_SAMESITE` (ค่าเริ่มต้น `Lax`) และ `Secure` เมื่อ `$_SERVER['HTTPS']` ถูกตั้งและไม่ใช่ `off`
- เมื่อ auto-login สำเร็จ ระบบ regenerate session ID, หมุน token และโหลดสิทธิ์ใหม่

ควรใช้ HTTPS และกำหนด `APP_KEY` เป็นค่าลับที่สุ่มอย่างปลอดภัย

## รหัสผ่าน

```php
$hash = Auth::hash($password);                 // bcrypt
$valid = Auth::verifyPassword($password, $hash); // Auth::verify() เป็น alias
$needsRehash = Auth::needsRehash($hash);
```

`needsRehash()` เพียงตรวจสอบ ไม่ได้อัปเดตรหัสผ่านในฐานข้อมูลโดยอัตโนมัติ

## ตรวจสิทธิ์และบทบาท

```php
if (Auth::can('profile.view')) {
    // ผู้ใช้มีสิทธิ์ดูโปรไฟล์
}

if (Auth::hasRole('user')) {
    // ผู้ใช้ผ่านการตรวจบทบาท user
}
```

`can()` รับ **ชื่อสิทธิ์** เช่น `profile.view` ส่วน `hasRole()` รับ **ชื่อบทบาท** เช่น `user` ไม่ควรใช้ `hasRole('profile.view')` เพื่อตรวจ permission ทั้งสองเมธอดเรียก `Authorization` และผู้ใช้ที่ `is_admin` ไม่ว่างหรือ `role` เท่ากับ `admin` จะผ่านทุกค่าที่ตรวจ

สิทธิ์ถูก preload และ cache ตอน login แต่การตรวจ cache, การตรวจฐานข้อมูลโดยตรง และการตรวจ role มีลำดับและข้อจำกัดต่างกัน อ่านรายละเอียดและข้อควรระวังเรื่องตารางที่ [Authorization.md](./Authorization.md)

## Temporary Login สำหรับการทดสอบ

```php
Auth::loginTemporary(['id' => 1, 'username' => 'test', 'role' => 'user']);
```

รับ **array ข้อมูลผู้ใช้** ไม่ใช่ ID และตั้งค่าผู้ใช้ในหน่วยความจำเท่านั้น ไม่สร้าง session หรือ preload สิทธิ์ เมธอดนี้อนุญาตเฉพาะเมื่อ `app.debug` เป็น truthy และจะโยน `RuntimeException` เมื่อปิด debug ห้ามใช้เป็นวิธียืนยันตัวตนใน request จริง

## การป้องกันและการตั้งค่า

- Login ผิดเมื่อไม่พบผู้ใช้หรือรหัสผ่านผิดจะนับแยกตาม identifier และ IP; เมื่อตัวนับใดถึง 5 ครั้งภายในช่วง 300 วินาที จะบล็อกการพยายามถัดไปในช่วงนั้น
- เมื่อไม่พบผู้ใช้ ระบบเรียก `password_verify()` กับ dummy hash เพื่อลดความแตกต่างของเวลา
- มีการ regenerate session ID เมื่อ login, logout และ auto-login ด้วย remember token
- Cache สิทธิ์ตั้งอายุผ่าน `PERMISSION_CACHE_TTL` (ค่าเริ่มต้น 3600 วินาที) ดูพฤติกรรมจริงใน [Authorization.md](./Authorization.md#permission-cache)
