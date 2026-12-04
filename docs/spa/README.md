# SimpleBiz SPA Guide

เอกสารนี้อธิบายการใช้งานระบบ SPA แบบ Hybrid ของ SimpleBiz โดยไม่ทิ้งโครงสร้าง PHP MVC เดิม

## แนวคิด

SimpleBiz รองรับ 3 โหมดพร้อมกัน:

- **MPA**: โหลดหน้าแบบปกติ
- **SPA Navigation**: เปลี่ยนหน้าโดยไม่ reload ทั้งหน้า
- **SPA Partial Load**: โหลดเฉพาะบางส่วนของหน้า

ระบบเป็นแบบ **opt-in** ผ่าน HTML attributes ดังนั้นหากไม่ใส่ `data-spa*` จะทำงานแบบ MPA ตามปกติ

## ไฟล์สำคัญ

- Layout หลัก: [app/Views/layouts/main.php](/home/anucha/Test-SimpleBiz/test/mybookstore/app/Views/layouts/main.php)
- Starter templates:
  - [app/Views/layouts/starter.php](/home/anucha/Test-SimpleBiz/test/mybookstore/app/Views/layouts/starter.php)
  - [app/Views/layouts/starter-minimal.php](/home/anucha/Test-SimpleBiz/test/mybookstore/app/Views/layouts/starter-minimal.php)
- SPA scripts: [public/assets/js/spa/](/home/anucha/Test-SimpleBiz/test/mybookstore/public/assets/js/spa)
  - `ui.js`
  - `core.js`
  - `loader.js`
  - `router.js`
  - `forms.js`
  - `api.js`
  - `index.js`

## Starter Layout Contract (ต้องมี)

ใน layout หลักควรมีอย่างน้อย:

1. CSRF meta
```php
<?= FormHelper::csrfMeta() ?>
```

2. Root content container
```html
<div id="app-content">
  <?= $this->yield('content') ?>
</div>
```

3. SPA script bundle ครบชุด

> หากขาดข้อใดข้อหนึ่ง SPA จะทำงานไม่ครบหรือ fallback เป็น MPA

## การอัปเดต `<title>` ในโหมด SPA (สำคัญ)

เมื่อหน้าเป็น **SPA partial response** อาจไม่มีแท็ก `<title>` กลับมาด้วย  
ดังนั้นในแต่ละ view ควรใส่ marker สำหรับชื่อหน้า:

```html
<span data-spa-title="รายละเอียดพนักงาน" hidden></span>
```

คำแนะนำ:
- ใส่ไว้ใกล้ส่วน `section('title')` ของ view นั้น ๆ
- ค่าของ `data-spa-title` ควรตรงกับ title ที่ต้องการให้ browser แสดง

## Attribute ที่รองรับ

- `data-spa` — SPA navigation
- `data-spa-load` — partial load
- `data-spa-form` — submit form ผ่าน SPA
- `data-spa-target` — selector เป้าหมายที่ใช้ render
- `data-spa-replace` — ใช้ `history.replaceState`
- `data-spa-ignore` — ข้ามการ intercept
- `data-spa-swap` — รูปแบบการแทรก HTML (`innerHTML`, `outerHTML`, `beforebegin`, `afterend`)
- `data-spa-loading` — selector ของ element ที่จะติดสถานะ loading
- `data-spa-disabled` — disable trigger ระหว่าง request
- `data-spa-confirm` — ข้อความยืนยันก่อนยิง request
- `data-spa-scroll` — การ scroll หลังสำเร็จ (`top`, `none`)
- `data-spa-reset` — reset form หลังสำเร็จ (เฉพาะ `data-spa-form`)

## Attribute Reference (คืออะไร / ใช้ทำอะไร)

| Attribute | ใช้กับ | คืออะไร | ใช้ทำอะไร |
|---|---|---|---|
| `data-spa` | `<a>` | เปิดโหมด SPA navigation | เปลี่ยนหน้าโดยไม่ reload ทั้งหน้า |
| `data-spa-load` | `<a>`, `<button>` | เปิดโหมด partial HTML load | โหลดเฉพาะบางส่วนของหน้า โดยไม่เปลี่ยน URL |
| `data-spa-form` | `<form>` | เปิดโหมด submit ฟอร์มผ่าน SPA | ส่งฟอร์มแบบไม่ reload หน้า |
| `data-spa-target="#selector"` | link/form | ระบุตำแหน่งเป้าหมาย | บอกว่าจะ render HTML ที่โหลดมาไว้ตรงไหน |
| `data-spa-replace` | `<a>`, `<form>` | ใช้ replace history | ใช้ `history.replaceState` แทน `pushState` |
| `data-spa-ignore` | `<a>` | ปิด SPA interception | ให้ browser ทำงานปกติ (MPA/default behavior) |
| `data-spa-swap="..."` | link/form | วิธีแทรก HTML | เลือก `innerHTML`, `outerHTML`, `beforebegin`, `afterend` |
| `data-spa-loading="#selector"` | link/form | กำหนด loading indicator target | ติดสถานะ loading ระหว่าง request |
| `data-spa-disabled` | link/form | ปิดการโต้ตอบชั่วคราว | กันกดซ้ำระหว่าง request |
| `data-spa-confirm="..."` | link/form | ข้อความยืนยันก่อนทำงาน | ให้ผู้ใช้ยืนยันก่อนยิง request |
| `data-spa-scroll="top\|none"` | link/form | คุมการเลื่อนหน้าหลังสำเร็จ | เลื่อนขึ้นบนสุดหรือไม่เลื่อน |
| `data-spa-reset` | `<form>` | reset form หลังสำเร็จ | ล้างค่าฟอร์มเมื่อ submit สำเร็จ (ใช้กับ `data-spa-form`) |

## JavaScript API

ระบบเปิด API ให้เรียกแบบโปรแกรม:

```js
SimpleBiz.router.navigate('/employees');
SimpleBiz.router.navigate('/login', { replace: true });

SimpleBiz.router.load('/employees', {
  target: '#employee-table',
  swap: 'innerHTML'
});

SimpleBiz.router.on('after-render', (event) => {
  console.log(event.detail);
});
```

## Lifecycle Events

- `spa:before-navigate`
- `spa:before-request`
- `spa:after-render`
- `spa:after-navigate`
- `spa:error`
- `spa:abort`

หมายเหตุ:
- โค้ด JavaScript ที่ต้อง re-init หลัง DOM ถูกแทนที่ ควรผูกกับ `spa:after-render`
- ใน event `spa:after-render` จะมี `event.detail.target` เป็น element ที่เพิ่งถูก render

## พฤติกรรม fallback

- ลิงก์หรือฟอร์มที่ไม่ผ่านเงื่อนไข SPA จะทำงานแบบ MPA
- หากโหลดลิงก์หรือส่งฟอร์มไม่สำเร็จ ระบบคงหน้าเดิมและแจ้งข้อผิดพลาด โดยไม่ส่งฟอร์มซ้ำอัตโนมัติ
- เมื่อผลการส่งฟอร์มไม่แน่นอน ให้ตรวจสอบผลก่อนส่งอีกครั้ง
- หาก Back/Forward โหลดไม่สำเร็จ ระบบจะโหลด URL ปัจจุบันแบบ MPA เพื่อให้เนื้อหาตรงกับ URL

## ความปลอดภัย

- SPA ไม่ข้าม middleware ฝั่ง PHP
- ซิงก์ CSRF token จาก response header ไปยัง meta และ hidden fields ของฟอร์ม
- SPA retry ฟอร์มได้ครั้งเดียวเมื่อได้รับ 419 ที่ CSRF middleware ยืนยันว่าปฏิเสธก่อนเข้า controller พร้อม token ใหม่; 419 อื่นจะไม่ถูกส่งซ้ำ
- วาง CSRF middleware ก่อน middleware ที่เปลี่ยนข้อมูลธุรกิจ เพราะ middleware ที่ทำงานก่อนหน้าอาจมี side effects แม้ controller ยังไม่เริ่มทำงาน
- อย่าใช้ CSRF middleware ภายใน controller เพื่อออก 419 ที่มี marker นี้ เพราะ retry อาศัยการปฏิเสธก่อน controller
- ฟอร์ม MPA ที่ไม่ผ่าน CSRF ยังคง redirect พร้อม flash message ตามเดิม
- ใช้ same-origin guard สำหรับ SPA links
- SPA loader จะตัด `<script>`, `on*` attributes, `srcdoc` และ `javascript:` URL ออกจาก partial response ก่อน inject

ทดสอบพฤติกรรม error ของ SPA ด้วย `node --test tests/js/spa-error.test.js`

## ตัวอย่างใช้งาน

ดูตัวอย่างเต็มได้ที่:

- [docs/spa/examples.md](/home/anucha/Test-SimpleBiz/test/mybookstore/docs/spa/examples.md)
