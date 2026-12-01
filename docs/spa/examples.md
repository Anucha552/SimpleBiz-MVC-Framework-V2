# SPA Usage Examples

เอกสารนี้รวมตัวอย่างการใช้งานจริงของ Hybrid SPA ใน SimpleBiz

## 1) MPA (ปกติ)

ไม่ใส่ attribute ใด ๆ:

```html
<a href="/employees">Employees</a>
```

ผลลัพธ์: browser reload ตามปกติ

---

## 2) SPA Navigation

```html
<a href="/employees" data-spa data-spa-scroll="top">Employees</a>
```

ผลลัพธ์:
- ไม่ reload ทั้งหน้า
- เปลี่ยน URL
- push history

---

## 3) SPA Navigation แบบ replace history

```html
<a href="/login" data-spa data-spa-replace>Login</a>
```

ผลลัพธ์:
- ไม่ reload ทั้งหน้า
- ใช้ `history.replaceState` แทน `pushState`

---

## 4) ข้าม SPA intercept

```html
<a href="/download/report.pdf" data-spa-ignore>Download</a>
```

ผลลัพธ์: browser จัดการปกติ (MPA/default behavior)

---

## 5) Partial Load เข้าพื้นที่เฉพาะ

```html
<a href="/employees"
   data-spa-load
   data-spa-target="#employee-table"
   data-spa-swap="innerHTML"
   data-spa-loading="#employee-table"
   data-spa-disabled
   data-spa-scroll="none">
  รีเฟรชตาราง
</a>

<div id="employee-table"></div>
```

ผลลัพธ์:
- ไม่เปลี่ยน URL
- ไม่เพิ่ม history
- โหลดเฉพาะ target

---

## 6) SPA Form

```html
<form action="/employees"
      method="POST"
      data-spa-form
      data-spa-target="#app-content"
      data-spa-loading="#app-content"
      data-spa-disabled
      data-spa-confirm="ยืนยันการบันทึกข้อมูล?"
      data-spa-scroll="top">
  <input type="text" name="first_name" />
  <button type="submit">Save</button>
</form>
```

ผลลัพธ์:
- submit ผ่าน Fetch + FormData
- ใช้ CSRF header อัตโนมัติ
- ถ้าสำเร็จ render กลับตาม target

---

## 7) Reset form หลังสำเร็จ

```html
<form action="/employees"
      method="POST"
      data-spa-form
      data-spa-target="#app-content"
      data-spa-reset>
  ...
</form>
```

---

## 8) ใช้งานผ่าน JavaScript API

```js
// navigate (push state)
SimpleBiz.router.navigate('/employees');

// navigate (replace state)
SimpleBiz.router.navigate('/login', { replace: true });

// partial load
SimpleBiz.router.load('/employees', {
  target: '#employee-table',
  swap: 'innerHTML'
});

// event hook
SimpleBiz.router.on('after-render', (event) => {
  console.log('Rendered:', event.detail);
});
```

---

## 9) Event Lifecycle ที่ใช้บ่อย

```js
document.addEventListener('spa:before-request', () => {
  console.log('request start');
});

document.addEventListener('spa:after-render', () => {
  console.log('render done');
});

document.addEventListener('spa:error', (e) => {
  console.error(e.detail);
});
```
