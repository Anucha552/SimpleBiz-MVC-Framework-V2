# คู่มือใช้งาน SimpleBiz Hybrid SPA

เอกสารนี้อธิบายการใช้งานระบบ SPA แบบ Hybrid ของ SimpleBiz โดยไม่ทิ้งโครงสร้าง PHP MVC เดิม

## แนวคิด

SimpleBiz รองรับ 3 โหมดพร้อมกัน:

- **MPA**: โหลดหน้าแบบปกติ
- **SPA Navigation**: เปลี่ยนหน้าโดยไม่ reload ทั้งหน้า
- **SPA Partial Load**: โหลดเฉพาะบางส่วนของหน้า

ระบบเป็นแบบ **opt-in** ผ่าน HTML attributes ดังนั้นหากไม่ใส่ `data-spa*` จะทำงานแบบ MPA ตามปกติ

เริ่มจาก [ตัวอย่างตั้งแต่ต้นจนจบ](./examples.md) หรืออ่านคู่มือนี้สำหรับรายละเอียดแต่ละตัวเลือก

## ไฟล์สำคัญ

- Layout ตัวอย่าง: [main.php](../../app/Views/layouts/main.php)
- Starter templates:
  - [starter.php](../../app/Views/layouts/starter.php)
  - [starter-minimal.php](../../app/Views/layouts/starter-minimal.php)
- SPA scripts: [public/assets/js/spa/](../../public/assets/js/spa/)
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

3. โหลด script ตามลำดับก่อน `</body>` เช่น:

```php
<script src="<?= UrlHelper::assetVersioned('assets/js/spa/ui.js') ?>"></script>
<script src="<?= UrlHelper::assetVersioned('assets/js/spa/core.js') ?>"></script>
<script src="<?= UrlHelper::assetVersioned('assets/js/spa/loader.js') ?>"></script>
<script src="<?= UrlHelper::assetVersioned('assets/js/spa/router.js') ?>"></script>
<script src="<?= UrlHelper::assetVersioned('assets/js/spa/forms.js') ?>"></script>
<script src="<?= UrlHelper::assetVersioned('assets/js/spa/api.js') ?>"></script>
<script src="<?= UrlHelper::assetVersioned('assets/js/spa/index.js') ?>"></script>
```

ตัวอย่างนี้ต้อง `use App\Helpers\UrlHelper;` และ
`use App\Helpers\FormHelper;` ใน PHP layout ด้วย ระบบเพิ่ม class `spa-loading`
และ `aria-busy` ระหว่างโหลด แต่ต้องกำหนด CSS สำหรับรูปลักษณ์เอง

> หากขาด script หรือ target ระบบอาจทำงานไม่ครบหรือเกิด error ไม่ควรพึ่งการ fallback เสมอไป

## Server ตอบกลับอย่างไร

ลิงก์ ฟอร์ม และ JavaScript API ของ SPA ส่ง `X-SimpleBiz-SPA: 1` และ
`X-SimpleBiz-Target` พร้อม selector เป้าหมาย Controller ที่ใช้ `responseView()`
จะ render **เฉพาะ view** สำหรับ SPA หากผลไม่ว่าง; สำหรับ request ปกติ หรือ view
ที่ render แล้วว่าง จะ render พร้อม layout ที่กำหนด ดู
[Controller.php](../../app/Core/Controller.php) และ
[EmployeeController.php](../../app/Controllers/Web/EmployeeController.php)

Browser ค้นหา source ใน response ตามลำดับ: element ที่ตรงกับ target,
`#app-content` แล้วจึงใช้ `<body>` หากไม่พบ target ในหน้าปัจจุบันจะเกิด error
`innerHTML` นำเนื้อหาภายใน source มาแทน target; `outerHTML` แทนทั้ง element
จึงควรส่ง element ที่มี selector เดิมกลับมาด้วยหากต้องใช้ target ซ้ำ ส่วน
`beforebegin` และ `afterend` แทรก source ก่อนหรือหลัง target

Response ควรเป็น HTML ที่ server สร้างและ escape แล้ว ไม่ใช่ JSON API และ URL
สำหรับ Back/Forward หรือเปิดใหม่ต้องรองรับ request แบบปกติด้วย

## Route สำหรับ SPA เท่านั้น

ใช้ [SpaOnlyMiddleware](../../app/Middleware/SpaOnlyMiddleware.php) กับ route
ที่ตั้งใจให้ส่ง fragment สำหรับ SPA โดยเฉพาะ เช่น ตารางที่โหลดด้วย `data-spa-load`:

- เมื่อ `X-SimpleBiz-SPA: 1` ผ่านการตรวจของ
  [Request::isSpaRequest()](../../app/Core/Request.php) middleware จะให้ request
  ไปยัง controller ตามปกติ
- เมื่อเปิด URL ตรงหรือส่ง request โดยไม่มี header ดังกล่าว middleware จะคืน
  `ErrorHandler::response(404)` เป็นหน้า error ของระบบสำหรับ web โดยไม่ redirect
  และไม่เรียก controller

ต้องผูก middleware กับ route ที่ต้องการเอง ดูตัวอย่างใน
[ตัวอย่าง SPA](./examples.md) หัวข้อ "โหลดเฉพาะตาราง" สำหรับ URL ที่เป็นหน้าเว็บหลัก
ควรรองรับ MPA ด้วย layout แทนการใช้ middleware นี้ เพื่อให้เปิด URL ตรง,
refresh และ Back/Forward ได้ตามปกติ

Header นี้ปลอมได้ จึงใช้แยกรูปแบบ request เท่านั้น **ไม่ใช่การยืนยันตัวตนหรือ
การกำหนดสิทธิ์**; route ที่มีข้อมูลจำกัดยังต้องใช้ authentication และ authorization
รวมถึง CSRF สำหรับการเปลี่ยนแปลงข้อมูลตามความเหมาะสม

## การอัปเดต `<title>` ในโหมด SPA (สำคัญ)

เมื่อหน้าเป็น **SPA partial response** อาจไม่มีแท็ก `<title>` กลับมาด้วย
กำหนดชื่อหน้าเป็นอาร์กิวเมนต์ที่สองของ `spaPage()` ได้:

```php
<?php $this->section('title'); ?>รายละเอียดพนักงาน<?php $this->endSection(); ?>
<?= $this->spaPage(['page' => 'employee-detail'], 'รายละเอียดพนักงาน') ?>
```

`spaPage()` สร้าง `data-spa-title` ใน marker เดียวกับ metadata และ escape
ค่าสำหรับ HTML attribute ให้แล้ว ไม่ต้องสร้าง marker title แยก หากต้องการ
เฉพาะ title ให้ใช้ `spaPage([], 'รายละเอียดพนักงาน')` ส่วนอาร์กิวเมนต์ title
เป็นตัวเลือก หากไม่ระบุจะไม่มี `data-spa-title`

`spaPage()` ไม่ได้กำหนด `section('title')` ให้ layout: สำหรับการเปิดหน้าแบบปกติ
ยังต้องกำหนด title ใน section หรือด้วยวิธีที่ layout ใช้ โดยให้ค่าตรงกับ title
สำหรับ SPA

ลำดับการเลือก title:
- ระบบตรวจ `X-SimpleBiz-Title` ก่อน ตามด้วย `<title>` และ `data-spa-title` จาก response;
  หาก marker มีค่าว่างจะใช้ข้อความภายใน marker หรือ heading แต่หากไม่มี marker
  เลย ระบบไม่ใช้ heading เป็น fallback
- title ถูกพิจารณาสำหรับ partial load ด้วย ไม่ใช่เฉพาะ navigation

## ข้อมูลหน้าสำหรับ SPA

View สามารถส่งข้อมูลให้ JavaScript ของแอปผ่าน metadata ได้ โดยวาง marker
ใน view ที่ส่งกลับเมื่อเปลี่ยนหน้า (ไม่ใช่เฉพาะใน layout):

```php
<?= $this->spaPage(['page' => 'my-drive']) ?>
```

`spaPage()` คืนค่า HTML marker โดยแปลง array เป็น JSON object และ escape สำหรับ
HTML attribute; หากแปลง JSON ไม่ได้จะส่ง `JsonException` ข้อมูลนี้มองเห็นได้ใน
เบราว์เซอร์ จึงไม่ควรใส่ข้อมูลลับ และแต่ละ response ควรมี marker ไม่เกินหนึ่งรายการ

```js
document.addEventListener('spa:after-render', function (event) {
    const meta = event.detail.pageMeta;
    if (meta) {
        console.log(meta.page);
    }
});
```

`pageMeta` เป็น object เมื่อมี marker และเป็น `null` เมื่อไม่มี marker หรือไม่ใช่
การเปลี่ยนหน้าหลัก การเปลี่ยนหน้าหลักหมายถึง navigation ด้วยลิงก์ `data-spa`,
`SimpleBiz.router.navigate()` หรือ Back/Forward ที่ใช้ target เริ่มต้นและ swap แบบ
`innerHTML`/`outerHTML` โดยการส่งฟอร์ม, `data-spa-load` และ `router.load()` ไม่ส่ง
`pageMeta` เพื่อไม่ให้ส่วนย่อยเปลี่ยนสถานะหน้าหลัก หาก metadata ผิดรูปแบบหรือมี
หลาย marker การเปลี่ยนหน้าจะล้มเหลวก่อน swap และแจ้ง `spa:error`

### อัปเดตข้อความและ class โดยไม่เขียน JavaScript

```php
<?= $this->spaPage(['page' => 'my-drive', 'heading' => 'ไฟล์ของฉัน']) ?>
```

```html
<a href="/my-drive" data-spa
   data-spa-key="page" data-spa-equals="my-drive"
   data-spa-class="menu-selected" data-spa-aria-current>My Drive</a>
<h1 data-spa-text="heading">ไฟล์ของฉัน</h1>
```

--เมื่อ navigation หรือ history เปลี่ยนหน้าหลักสำเร็จ framework จะนำ `heading`
ไปแสดงเป็นข้อความ และเพิ่มหรือลบ class `menu-selected` ตามว่า `page` ตรงกับ
`my-drive` หรือไม่ โดย `data-spa-aria-current` กำหนด `aria-current="page"`
เมื่อค่าตรงกัน class ที่ใช้สามารถตั้งชื่อและเขียน CSS เองได้

- `data-spa-text` ระบุ key สำหรับข้อความ ใช้ `textContent` ไม่แปลเป็น HTML
- `data-spa-key` และ `data-spa-equals` ระบุ key และค่าที่จะเปรียบเทียบเท่านั้น
- `data-spa-class` ระบุ class หนึ่งชื่อบน element นั้น
- `data-spa-aria-current` เป็นตัวเลือกสำหรับสถานะลิงก์หน้าปัจจุบัน
- การใส่แค่ `data-spa-key` กับ `data-spa-equals` จะยังไม่เปลี่ยนข้อความหรือหน้าตา
  ต้องเพิ่ม `data-spa-class` เพื่อ toggle class หรือใช้ `data-spa-text` กับ element
  ที่ต้องการให้เปลี่ยนข้อความ
- key ใช้เฉพาะระดับบนสุด; string, number, boolean เปรียบเทียบเป็นข้อความ ส่วน null เป็นข้อความว่าง
  หากไม่มี key จะคงค่าเดิม; object/array หรือชื่อ class ไม่ถูกต้องจะข้าม binding และแจ้งเตือนใน console
- `data-spa-text` แทนข้อความ **และลูกทั้งหมด** ของ element นั้น จึงไม่ควรใช้กับ element ที่มีปุ่มหรือ markup ที่ต้องเก็บไว้
- กำหนดสถานะเริ่มต้นด้วย PHP/HTML สำหรับการโหลดหน้าแบบปกติ
- กำหนด `data-spa-title` ผ่านอาร์กิวเมนต์ที่สองของ `spaPage()` ได้ตามหัวข้อ title ข้างต้น

`spa:after-bind` เกิดหลัง binding และก่อน `spa:after-render` เมื่อมี metadata;
event ทั้งสองมี `detail.operation` เป็น `navigation`, `partial`, `history` หรือ
`null` สำหรับ request อื่น เช่น ฟอร์ม ค่า `history` ไม่แยก Back กับ Forward
เมื่อใช้ `data-spa-bind` กับ partial load metadata จะอยู่ใน `detail.partialMeta`
โดย `detail.pageMeta` ยังคงเป็น `null`

## Attribute Reference (คืออะไร / ใช้ทำอะไร)

| Attribute | ใช้กับ | คืออะไร | ใช้ทำอะไร |
|---|---|---|---|
| `data-spa` | `<a>` | เปิดโหมด SPA navigation | เปลี่ยนหน้าโดยไม่ reload ทั้งหน้า |
| `data-spa-load` | `<a>` | เปิดโหมด partial HTML load | โหลดเฉพาะบางส่วนของหน้า โดยไม่เปลี่ยน URL |
| `data-spa-bind="#selector"` | `<a data-spa-load>` | เลือกขอบเขต binding | bind element แรกที่ตรง selector และลูกของมันจาก metadata ใน response |
| `data-spa-form` | `<form>` | เปิดโหมด submit ฟอร์มผ่าน SPA | ส่งฟอร์มแบบไม่ reload หน้า |
| `data-spa-target="#selector"` | link/form | ระบุตำแหน่งเป้าหมาย | บอกว่าจะ render HTML ที่โหลดมาไว้ตรงไหน; ค่าเริ่มต้นคือ `#app-content` |
| `data-spa-replace` | `<a data-spa>`, `<form>` | ใช้ replace history | ใช้ `history.replaceState` แทน `pushState`; ไม่มีผลกับ `data-spa-load` |
| `data-spa-ignore` | `<a>` | ปิด SPA interception | ให้ browser ทำงานปกติ (MPA/default behavior) |
| `data-spa-swap="..."` | link/form | วิธีแทรก HTML | เลือก `innerHTML`, `outerHTML`, `beforebegin`, `afterend`; ค่าเริ่มต้นคือ `innerHTML` |
| `data-spa-loading="#selector"` | link/form | กำหนด loading indicator target | ติดสถานะ loading ระหว่าง request; ค่าเริ่มต้นคือ target |
| `data-spa-disabled` | link/form | สถานะ disabled ระหว่าง request | ฟอร์ม disable controls; ลิงก์ได้รับ `aria-disabled` แต่ไม่ได้ป้องกันการคลิกซ้ำ |
| `data-spa-confirm="..."` | link/form | ข้อความยืนยันก่อนทำงาน | ให้ผู้ใช้ยืนยันก่อนยิง request |
| `data-spa-scroll="top"` | link/form | เลื่อนหน้าขึ้นบนหลังสำเร็จ | navigation และ form เลื่อนขึ้นบนเป็นค่าเริ่มต้น; partial ไม่เลื่อนเป็นค่าเริ่มต้น |
| `data-spa-reset` | `<form>` | reset form หลังสำเร็จ | ใช้กับ `data-spa-form` ที่ method ไม่ใช่ GET |
| `data-spa-busy="1"` | `<form>` | สถานะภายในที่ระบบกำหนดระหว่างส่งฟอร์ม | ป้องกันการส่งซ้ำ; ระบบลบเมื่อ request สิ้นสุด ไม่ควรกำหนดเอง |

### Attribute สำหรับ `spaPage()` และ metadata binding

`spaPage()` สร้าง marker สำหรับ metadata และ title ใน response ส่วน attribute
สำหรับ binding ให้กำหนดบน element ที่ต้องการอัปเดต

| Attribute | ใช้กับ | คืออะไร | ใช้ทำอะไร |
|---|---|---|---|
| `data-spa-meta="..."` | marker ใน HTML response | JSON object ของ metadata | ให้ระบบอ่านข้อมูลหน้าเพื่อ binding และส่งใน event; สร้างผ่าน `spaPage()` |
| `data-spa-title="..."` | marker ใน HTML response | ชื่อหน้าสำหรับ SPA | ใช้อัปเดตชื่อแท็บ; กำหนดผ่านอาร์กิวเมนต์ที่สองของ `spaPage()` |
| `data-spa-text="key"` | element ที่ต้องการแสดงข้อความ | key ใน metadata | แทนข้อความและลูกของ element ด้วยค่า metadata ผ่าน `textContent` |
| `data-spa-key="key"` | element สำหรับ binding | key ใน metadata | เลือกค่าที่จะเปรียบเทียบร่วมกับ `data-spa-equals` |
| `data-spa-equals="value"` | element สำหรับ binding | ค่าที่ต้องการเปรียบเทียบ | ใช้ร่วมกับ `data-spa-key` และ `data-spa-class` หรือ `data-spa-aria-current` |
| `data-spa-class="class-name"` | element สำหรับ binding | ชื่อ class หนึ่งชื่อ | เพิ่มหรือลบ class ตามผลการเปรียบเทียบ key และ value |
| `data-spa-aria-current` | element สำหรับ binding | สถานะหน้าปัจจุบัน | เพิ่ม `aria-current="page"` เมื่อตรงกัน และลบเมื่อไม่ตรงกัน |

### หมายเหตุการใช้งาน

`data-spa-scroll="none"` ไม่ได้ปิด scroll สำหรับ navigation หรือ form ในระบบปัจจุบัน
หากต้องการ navigation โดยไม่เลื่อน ใช้ `SimpleBiz.router.navigate(url, { scroll: 'none' })`;
partial load ไม่เลื่อนเป็นค่าเริ่มต้น

Router intercept เฉพาะ `<a>` ที่มี `data-spa` หรือ `data-spa-load`; ไม่ intercept
button ทั่วไป, ลิงก์ anchor (`#...`), download, ลิงก์ต่าง origin, target แท็บอื่น
หรือการคลิกร่วมกับ Ctrl/Meta/Shift/Alt ตัว browser จัดการกรณีเหล่านี้ตามปกติ

`data-spa-bind` เป็น opt-in: เมื่อ response มี marker `spaPage()` ใน source
ระบบ bind เฉพาะขอบเขตที่เลือกหลัง swap; หากไม่มี marker จะไม่ bind
selector หรือ metadata ผิดจะเกิด `spa:error` ก่อน swap; หากไม่พบขอบเขตหลัง swap
จะเกิด `spa:error` โดยเนื้อหาอาจถูกเปลี่ยนแล้ว ไม่ใช้กับ form หรือ `router.load()`
เช่น `<a href="/spa" data-spa-load data-spa-bind="#file-status">โหลด</a>`
จะอัปเดต binding ภายใน `#file-status` จาก metadata ของ response โดยไม่เปลี่ยน URL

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

`navigate(url, { target, swap, replace, scroll })` คืน Promise และค่าเริ่มต้นคือ
`#app-content`, `innerHTML`, `replace: false`, `scroll: 'top'`;
`load(url, { target, swap, scroll })` ไม่เปลี่ยน history และ scroll เริ่มต้นเป็น `none`
การเรียกด้วย API ควรจัดการ Promise rejection ด้วย `try/catch` หรือ `.catch()`;
ดูตัวอย่างใน [examples.md](./examples.md)

## Lifecycle Events

| Event | คืออะไร | ใช้ทำอะไร |
|---|---|---|
| `spa:before-navigate` | ก่อนเริ่ม SPA request | เตรียมสถานะก่อนโหลด; เกิดกับ partial และ form ด้วย ไม่ได้หมายความว่า URL จะเปลี่ยนเสมอ |
| `spa:before-request` | ก่อนส่ง request | เตรียม UI หรือบันทึกข้อมูล request |
| `spa:after-bind` | หลังนำ metadata ไป bind แล้ว | ทำงานต่อหลัง binding หน้าหลักหรือ partial เสร็จ; ไม่เกิดเมื่อไม่มี metadata ที่นำมา bind |
| `spa:after-render` | หลัง swap HTML และ binding ที่เกี่ยวข้องสำเร็จ | re-init component ในเนื้อหาใหม่ โดยตรวจ `detail.target` ก่อนใช้ |
| `spa:after-navigate` | หลัง render สำเร็จ | ทำงานหลัง request เสร็จ; เกิดกับ partial และ form ด้วย ไม่ได้หมายความว่า URL เปลี่ยนเสมอ |
| `spa:error` | เมื่อเกิดข้อผิดพลาดใน SPA request หรือการจัดการ link/form | แสดงหรือบันทึกข้อผิดพลาดจาก `detail.message` และ `detail.status` เมื่อมีค่า |
| `spa:abort` | เมื่อ request ถูกยกเลิกด้วย `AbortError` | ติดตาม request ที่ถูกยกเลิก; non-GET/HEAD อาจส่ง `spa:error` ด้วย |

ฟัง event ผ่าน `SimpleBiz.router.on()` โดยใช้ชื่อเต็มหรือไม่ใส่ `spa:` ก็ได้
และใช้ callback ตัวเดิมกับ `off()` เมื่อต้องการหยุดฟัง:

```js
function onRender(event) {
  console.log(event.detail.url, event.detail.target);
}

SimpleBiz.router.on('after-render', onRender);
// เมื่อต้องการหยุดฟัง:
SimpleBiz.router.off('after-render', onRender);
```

หมายเหตุ:
- event ส่งบน `document`; ข้อมูลเพิ่มเติมอยู่ใน `event.detail` โดยแต่ละ event มีข้อมูลต่างกัน
- `spa:before-navigate`, `spa:before-request` และ `spa:abort` มี `detail.url`, `targetSelector`, `trigger`
- `spa:after-bind` มี `detail.url`, `targetSelector`, `operation` และ `pageMeta`;
  สำหรับ partial binding มี `partialMeta` เพิ่ม และ `pageMeta` เป็น `null`
- `spa:after-render` มี `detail.url`, `targetSelector`, `trigger`, `target`, `pageMeta`, `partialMeta`, `operation`;
  `target` เป็นผลการค้นหา selector หลัง swap และอาจเป็น `null` หลัง `outerHTML`
- `spa:after-navigate` มี `detail.url`, `targetSelector`, `trigger`, `operation`
- `spa:error` อาจมี `status`, `message`, `url`, `targetSelector`, `trigger`;
  401 ที่ middleware ยืนยันและกำลัง redirect ไม่ส่ง `spa:error`
- `operation` แสดงชนิด request (`navigation`, `partial`, `history`, หรือ `null` สำหรับฟอร์ม)
  ไม่ได้หมายความว่ามี metadata เสมอ: target และ swap ต้องตรงเงื่อนไขหน้าหลักด้วย

## พฤติกรรม fallback

- เมื่อ `AuthMiddleware` ปฏิเสธ web SPA request จะส่ง 401 พร้อม
  `X-SimpleBiz-Auth-Required: 1` และ `X-SimpleBiz-Auth-Redirect` ตามค่า
  `auth.auth_redirect_to` (ค่าเริ่มต้น `/login`) เพื่อให้ SPA เปิดหน้าเข้าสู่ระบบ
  ทั้งหน้า โดยรับเฉพาะ response ที่ไม่ผ่าน redirect และปลายทาง origin เดียวกัน
  ส่วน web MPA ยังคง redirect และ API ยังคงตอบ 401 ตามเดิม
- การเปิดหน้า login เกิดเมื่อแท็บส่ง SPA request หลังหมด session เท่านั้น;
  แท็บที่เปิดค้างและยังไม่ส่ง request จะไม่เปลี่ยนหน้าทันที
- 401 อื่นที่ไม่มี marker ยังคงแจ้ง error ตามปกติ และไม่มีการส่งฟอร์มซ้ำ
- ลิงก์หรือฟอร์มที่ไม่ผ่านเงื่อนไข SPA จะทำงานแบบ MPA
- หาก request ของลิงก์หรือฟอร์มล้มเหลวก่อน swap ระบบคงเนื้อหาเดิมและแจ้ง error;
  ปัญหาหลัง swap อาจทำให้เนื้อหาเปลี่ยนไปแล้ว ไม่ควรสมมติว่าทุก error ย้อน DOM กลับ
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
- การกรองนี้เป็นเพียงการป้องกันเบื้องต้น ไม่ใช่ HTML sanitizer ที่ครอบคลุม XSS ทั้งหมด;
  server ยังต้อง escape ข้อมูลตามบริบท และไม่ควรเชื่อถือ HTML ที่รับจากผู้ใช้
- เมื่อส่งฟอร์มที่เปลี่ยนข้อมูลล้มเหลวหรือหมดเวลา ผลฝั่ง server อาจไม่แน่นอน
  ไม่ควรกดส่งซ้ำโดยไม่ตรวจสอบ; ข้อยกเว้นการ retry 419 ระบุไว้ข้างต้น

ทดสอบพฤติกรรม error ของ SPA ด้วย `node --test tests/js/spa-error.test.js`

## ตัวอย่างใช้งาน

ดูตัวอย่างเต็มได้ที่:

- [ตัวอย่างการใช้งาน SPA](./examples.md)
