# Authorization Class Manual

`App\Core\Authorization` ตรวจ permission และ role ของผู้ใช้ปัจจุบัน โดย `Auth::can()` และ `Auth::hasRole()` เป็นทางลัดที่เรียกเมธอดชื่อเดียวกันในคลาสนี้

```php
use App\Core\Auth;
use App\Core\Authorization;
```

## ตารางที่เกี่ยวข้อง

| ตาราง | คอลัมน์ที่เกี่ยวข้อง | หน้าที่ |
|---|---|---|
| `users` | `id`, `is_admin`, `role`, `roles`, `role_id`, `permissions` | ข้อมูลผู้ใช้ บทบาทหลัก และสิทธิ์ที่เก็บใน record |
| `roles` | `id`, `name`, `slug` | รายการบทบาท |
| `user_roles` | `user_id`, `role_id` | เชื่อมผู้ใช้กับบทบาทหลายรายการ |
| `role_permissions` | `role_id`, `permission` | สิทธิ์ของบทบาท |
| `user_permissions` | `user_id`, `permission` | สิทธิ์เฉพาะผู้ใช้ |

ดู schema ใน [migrations/system](../../database/migrations/system) และข้อมูลตัวอย่างใน [UserSeeder](../../database/seeders/UserSeeder.php) ซึ่งกำหนด `profile.view` ให้บทบาท `user`

**สำคัญ:** อย่าลบตารางเพียงเพราะไม่ได้ใช้ฟีเจอร์นั้นโดยไม่ปรับโค้ดด้วย ปัจจุบัน `loadAllPermissions()` query หลายตารางใน `try` เดียว ถ้าตารางต้นทางใดขาดหรือ query ผิดพลาด การโหลดส่วนที่เหลือจะหยุดและอาจ cache สิทธิ์ที่ได้มาเพียงบางส่วน แม้ยังมีสิทธิ์อยู่ในตารางอื่น เช่นเดียวกัน `can()` แบบ query โดยตรงจะหยุดเมื่อตารางแรกที่ query เกิดข้อผิดพลาด ทั้ง migration, foreign key และ seeder ก็ยังอ้างอิงตารางเหล่านี้อยู่

## ตรวจสิทธิ์: `can()`

```php
if (Auth::can('profile.view')) {
    // อนุญาตให้ดูโปรไฟล์
} else {
    // ไม่มีสิทธิ์
}
```

`can(string $permission): bool` รับชื่อ **permission** ไม่ใช่ชื่อ role ลำดับการตรวจใน [โค้ด](../../app/Core/Authorization.php) คือ:

1. ไม่มีผู้ใช้ คืน `false`; ถ้า `is_admin` ไม่ว่างหรือ `role === 'admin'` คืน `true` ทันที
2. ถ้ามี session cache ที่ใช้ได้ จะเทียบกับรายการใน cache แบบ strict และคืนผลทันที **แม้ไม่พบสิทธิ์** โดยไม่ query เพิ่ม
3. ถ้าไม่มี cache ที่ใช้ได้ และ `users.permissions` หลัง normalize มีรายการ จะ cache รายการนั้นและคืนผลการเทียบ โดยไม่ query ตารางอื่น
4. มิฉะนั้น query `user_permissions` โดยใช้ `user_id` และ `permission`; หากไม่พบ จึงตรวจ `role_permissions` จาก `users.role_id` หรือถ้าไม่มี `role_id` ให้ค้น `roles.id` โดยเทียบ `roles.name` กับ `users.role` แล้วตรวจ `role_permissions`
5. ถ้าไม่พบสิทธิ์ หรือ query เกิดข้อผิดพลาด คืน `false`; การ query ผิดพลาดถูกบันทึกเป็น `authorization.error`

การตรวจฐานข้อมูลโดยตรงในข้อ 4 **ไม่ได้ query `user_roles`** และไม่ใช้ `roles.slug` หา role จากชื่อ สิทธิ์จาก `user_roles` อาจอยู่ใน cache ที่ preload ตอน login ผ่าน `loadAllPermissions()` แทน นอกจากนี้ query สิทธิ์และบทบาทในคลาสนี้ไม่ได้กรอง `deleted_at` ของตารางเหล่านั้น

ชื่อ permission ใน cache และใน `users.permissions` เทียบแบบ strict; การเทียบในฐานข้อมูลขึ้นกับ collation ของฐานข้อมูล ไม่ได้ตีความ `'*'` เป็น wildcard สำหรับผู้ใช้ทั่วไป

## ตรวจบทบาท: `hasRole()`

```php
if (Auth::hasRole('user')) {
    // ผ่านการตรวจบทบาท user
}
```

`hasRole(string $role): bool` รับชื่อ **role** เช่น `user` ไม่ใช่ permission อย่าง `profile.view` ลำดับการตรวจ:

1. ไม่มีผู้ใช้ คืน `false`; admin ตามเงื่อนไขเดียวกับ `can()` คืน `true` สำหรับ **ทุกชื่อบทบาท**
2. ใช้ `users.roles` หากไม่เป็น `null` มิฉะนั้นใช้ `users.role` โดยรองรับ array, JSON array, CSV หรือ string เดี่ยว เมื่อแปลงเป็น array แล้วจะคืนผลเทียบแบบ strict ทันที แม้ไม่ตรง และจะไม่ query ตารางอื่น ค่าว่างของ `roles` ก็มีลำดับก่อน `role`
3. เฉพาะเมื่อค่าข้างต้นไม่ใช่ string หรือ array จึง query `user_roles` join `roles` ด้วย `user_id` โดยเทียบ `roles.name` หรือ `roles.slug` จากนั้นมี fallback เทียบ `users.role` โดยตรง

`users.role` มีค่าเริ่มต้น `user` ใน migration จึงมักตัดสินที่ข้อ 2 แม้มีบทบาทเพิ่มเติมใน `user_roles` ส่วน `users.role_id` ไม่ได้ถูกใช้โดย `hasRole()` โดยตรง และเมธอดนี้ไม่มีลำดับชั้นบทบาท

`RoleMiddleware` เป็นอีกกลไกหนึ่ง: อ่าน `users.role` และใช้ลำดับชั้นของ middleware ไม่ได้ตรวจ `user_roles` แบบเดียวกับ fallback ข้างต้น ดู [RoleMiddleware](../../app/Middleware/RoleMiddleware.php)

## โหลดสิทธิ์ทั้งหมด: `loadAllPermissions()`

```php
$permissions = Authorization::loadAllPermissions(Auth::user());
```

เมธอดนี้รวม `users.permissions`, `user_permissions.permission` และ `role_permissions.permission` สำหรับ role ID จาก `user_roles` และ `users.role_id` ถ้าไม่มี role ID จึงค้น `roles.id` จาก `roles.name = users.role` จากนั้นลบรายการซ้ำและพยายามเก็บผลใน session

- ผู้ใช้เป็น `null` คืน `[]`; admin คืน `['*']` โดยไม่โหลดฐานข้อมูล
- ถ้า query เกิดข้อผิดพลาด จะหยุดโหลดและคืน/พยายาม cache รายการที่รวบรวมได้แล้ว โดยไม่บันทึก error ในเมธอดนี้
- เมธอดนี้เขียน cache ใน **session ปัจจุบัน** ไม่ควรเรียกด้วยข้อมูลผู้ใช้อื่นใน session ที่กำลังใช้งาน
- `Auth::login()` และ remember auto-login เรียกเมธอดนี้เพื่อ preload cache

## Permission Cache

รูปแบบใน session:

```php
[
    'perms' => ['profile.view', 'profile.update'],
    'ts' => 1700000000,
]
```

เก็บภายใต้ key `_auth_permissions` และอ่าน TTL จาก `auth.permission_cache_ttl` ซึ่งตั้งค่าได้ด้วย `PERMISSION_CACHE_TTL` ค่าเริ่มต้น 3600 วินาที

- Cache รูปแบบเก่าที่เป็น array สิทธิ์โดยตรงจะถูกข้ามเพื่อตรวจขั้นถัดไป
- Cache รูปแบบใหม่หมดอายุเมื่อ TTL และ timestamp เป็นบวก และอายุ **มากกว่า** TTL; หาก TTL หรือ timestamp ไม่เป็นบวก เงื่อนไขหมดอายุนี้จะไม่ทำงาน
- เมื่อ cache หมดอายุ `can()` ไม่ได้เรียก `loadAllPermissions()` โดยอัตโนมัติ แต่จะไปตรวจ `users.permissions` และ query โดยตรงตามลำดับข้างต้น จึงอาจได้ผลต่างจาก cache ที่ preload จาก `user_roles`

ล้าง cache ของ session ปัจจุบัน:

```php
Authorization::invalidatePermissionCache(); // หรือส่ง ID ของผู้ใช้ปัจจุบัน
```

เมธอดนี้ล้างเฉพาะ session ปัจจุบันเมื่อไม่ส่ง ID หรือ ID ตรงกับผู้ใช้ปัจจุบัน ไม่ได้ล้าง session ของผู้ใช้อื่นหรือทุกอุปกรณ์ และไม่ได้โหลดข้อมูลผู้ใช้ใหม่ในหน่วยความจำ การล้าง cache เพียงอย่างเดียวไม่ได้ preload สิทธิ์รวมจาก `user_roles` ใหม่; การ login ใหม่จะโหลดสิทธิ์อีกครั้ง

## แปลงรูปแบบ permission

`normalizePermissions($perms): array` รองรับ array, JSON array, CSV และ string เดี่ยว:

```php
$permissions = Authorization::normalizePermissions('["profile.view","profile.update"]');
// ['profile.view', 'profile.update']
```

## ตัวอย่างการใช้งาน

### 1. ตรวจสิทธิ์จากบทบาทของผู้ใช้

สมมติว่ามีข้อมูลดังนี้ (ID เป็นตัวอย่าง):

| ตาราง | ข้อมูลที่เกี่ยวข้อง |
|---|---|
| `roles` | `id = 2`, `name = 'User'`, `slug = 'user'` |
| `users` | `id = 10`, `username = 'john'`, `role = 'user'`, `role_id = 2`, `is_admin = 0` |
| `user_roles` | `user_id = 10`, `role_id = 2` |
| `role_permissions` | `role_id = 2`, `permission = 'profile.view'` |

เมื่อ John login สำเร็จ และโหลดสิทธิ์จากฐานข้อมูลลง cache สำเร็จ:

```php
Auth::can('profile.view');   // true: มีสิทธิ์ผ่าน role_id 2
Auth::can('system.manage');  // false: สมมติว่าไม่มีสิทธิ์นี้จากแหล่งอื่น
Auth::hasRole('user');       // true: ตรงกับ users.role
Auth::hasRole('profile.view'); // false: นี่คือชื่อ permission ไม่ใช่ role
```

ตัวอย่างนี้อิงรูปแบบข้อมูลจาก [UserSeeder](../../database/seeders/UserSeeder.php) แต่ ID จริงขึ้นอยู่กับฐานข้อมูล โปรดตรวจว่าผู้ใช้ไม่ได้เป็น admin และไม่มีสิทธิ์เพิ่มเติมก่อนเทียบผลลัพธ์

### 2. จำกัดการเข้าถึงใน Controller

ตัวอย่างเมธอดใน controller ที่คืน `App\Core\Response` โดยแยกผู้ที่ยังไม่ login ออกจากผู้ที่ไม่มีสิทธิ์:

```php
use App\Core\Auth;
use App\Core\Response;

public function showProfile(): Response
{
    if (!Auth::check()) {
        return Response::html('กรุณาเข้าสู่ระบบ', 401);
    }

    if (!Auth::can('profile.view')) {
        return Response::html('ไม่มีสิทธิ์ดูโปรไฟล์', 403);
    }

    return Response::html('อนุญาตให้ดูโปรไฟล์');
}
```

ควรตรวจสิทธิ์ในฝั่ง server ทุกครั้ง ไม่ใช่แค่ซ่อนปุ่มในหน้าเว็บ และหากเป็นข้อมูลโปรไฟล์ของผู้ใช้อื่น ต้องตรวจสิทธิ์เข้าถึงข้อมูลของเจ้าของแต่ละรายการเพิ่มเติมด้วย

### 3. กำหนดสิทธิ์เฉพาะรายคน

สมมติให้ John มีสิทธิ์เพิ่มเติมนอกเหนือจากบทบาท โดยเพิ่มแถวใน `user_permissions`:

| `user_id` | `permission` |
|---|---|
| 10 | `reports.export` |

หลัง login ใหม่และ preload สำเร็จ `Auth::can('reports.export')` จะคืน `true` สำหรับ John โดยไม่จำเป็นต้องเพิ่มสิทธิ์ให้ผู้ใช้คนอื่นในบทบาทเดียวกัน

ถ้าผู้ใช้กำลัง login อยู่ cache เดิมอาจยังไม่สะท้อนการเปลี่ยนแปลง สำหรับ **session ของผู้ใช้นั้นเอง** สามารถโหลดสิทธิ์รวมใหม่ได้:

```php
Authorization::loadAllPermissions(Auth::user());
$allowed = Auth::can('reports.export');
```

การโหลดนี้อาจได้สิทธิ์ไม่ครบหาก query ผิดพลาด และไม่อัปเดต session อื่น หากแก้ฟิลด์ใน `users` ด้วย ข้อมูลจาก `Auth::user()` อาจยังเป็นค่าเดิมใน request ปัจจุบัน จึงควรให้ผู้ใช้ login ใหม่เพื่อโหลดข้อมูลและสิทธิ์ใหม่

### 4. ตรวจบทบาทและ admin

```php
if (Auth::hasRole('manager')) {
    // ผ่านการตรวจ role manager หรือเป็น admin
}

if (Auth::can('users.manage')) {
    // มี permission นี้ หรือเป็น admin
}
```

สำหรับ admin ทั้งสองเงื่อนไขผ่านแม้ไม่ได้กำหนด role หรือ permission ที่ตรวจไว้โดยตรง ส่วนผู้ใช้ทั่วไปต้องมีข้อมูลตรงตามลำดับการตรวจในหัวข้อด้านบน

## Logging

มีการบันทึก `authorization.allowed`, `authorization.denied`, `authorization.error`, `authorization.role.allowed`, `authorization.role.denied` และ `authorization.role.error` ตามเส้นทางที่ทำงาน โดยลด log ซ้ำด้วย level/event/context เดียวกัน

การคืน `false` จากการเทียบ cache หรือข้อมูลใน user record ไม่ได้บันทึก denied ทุกครั้ง จึงไม่ควรใช้จำนวน denied log เป็นจำนวนครั้งที่ถูกปฏิเสธทั้งหมด
