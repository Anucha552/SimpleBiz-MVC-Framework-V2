
/**
 * SimpleBiz SPA Core Utilities
 *
 * ชุดฟังก์ชันพื้นฐานสำหรับระบบ SPA (Single Page Application)
 * ของ SimpleBiz MVC Framework
 *
 * หน้าที่หลัก:
 * - constants              : กำหนดค่าคงที่ของระบบ SPA
 * - emit()                 : ส่ง Custom Event ภายในระบบ
 * - getCsrfToken()         : อ่าน CSRF Token จาก HTML Meta Tag
 * - isSameOriginUrl()      : ตรวจสอบว่า URL อยู่ใน Origin เดียวกันหรือไม่
 * - parseHtml()            : แปลง HTML String ให้เป็น Document Object
 * - getTargetSelector()    : ระบุ Element เป้าหมายสำหรับแสดงเนื้อหา
 * - getSwapMode()          : กำหนดรูปแบบการเปลี่ยนเนื้อหา DOM
 * - getScrollMode()        : กำหนดรูปแบบการเลื่อนหน้าจอ
 * - getLoadingSelector()   : ระบุ Element สำหรับแสดงสถานะ Loading
 * - shouldDisableTrigger() : ตรวจสอบว่าต้องปิดการใช้งาน Trigger หรือไม่
 * - shouldConfirm()        : ตรวจสอบว่าต้องยืนยันการทำงานหรือไม่
 * - confirmAction()        : แสดงหน้าต่างยืนยันการทำงาน
 * - setElementLoading()    : จัดการสถานะ Loading ของ Element
 * - setTriggerDisabled()   : จัดการสถานะ Disabled ของ Trigger
 * - buildRequestHeaders()  : สร้าง HTTP Headers สำหรับ SPA Request
 * - shouldBypassLink()     : ตรวจสอบว่า Link ควรข้ามการทำงานของ SPA หรือไม่
 */
(function () {
    'use strict';

    // --------------------------------------------------
    // Initialize SPA Root
    // --------------------------------------------------

    // อ้างอิง Object หลักของระบบ SPA
    // หากยังไม่มี ให้สร้าง Object ว่างขึ้นมา
    // เพื่อใช้เก็บ Constants และ Utility Functions
    const root = window.SimpleBizSpa || {};


    // --------------------------------------------------
    // SPA Constants
    // --------------------------------------------------

    /**
     * กำหนดค่าคงที่สำหรับการทำงานของระบบ SPA
     *
     * ใช้ Object.assign() เพื่อรวมค่าคงที่ใหม่เข้ากับค่าเดิม
     * โดยไม่ลบ Properties ที่อาจถูกกำหนดไว้ก่อนหน้านี้
     *
     * Properties:
     *
     * defaultTargetSelector : Element เริ่มต้นที่ใช้แสดงเนื้อหา SPA
     * spaHeader             : ชื่อ HTTP Header สำหรับระบุ SPA Request
     * csrfMetaSelector      : CSS Selector สำหรับค้นหา CSRF Token
     * requestTimeoutMs      : ระยะเวลาสูงสุดที่อนุญาตให้ Request ทำงาน (ms)
     * swapModes             : รูปแบบการเปลี่ยนเนื้อหา DOM ที่รองรับ
     */
    root.constants = Object.assign({}, root.constants || {}, {

        // Element หลักสำหรับแสดงเนื้อหาของหน้าเว็บ
        defaultTargetSelector: '#app-content',

        // ชื่อ HTTP Header ที่ใช้ระบุว่า Request นี้มาจากระบบ SPA
        spaHeader: 'X-SimpleBiz-SPA',

        // CSS Selector สำหรับค้นหา Meta Tag ที่เก็บ CSRF Token
        csrfMetaSelector: 'meta[name="csrf-token"]',

        // กำหนด Timeout ของ Request เท่ากับ 20,000 มิลลิวินาที (20 วินาที)
        requestTimeoutMs: 20000,

        // รูปแบบการเปลี่ยนเนื้อหา DOM ที่ระบบ SPA รองรับ
        swapModes: ['innerHTML', 'outerHTML', 'beforebegin', 'afterend']
    });


    // --------------------------------------------------
    // Custom Event Utility
    // --------------------------------------------------

    /**
     * ส่ง Custom Event เพื่อแจ้งเหตุการณ์ให้ส่วนอื่นของระบบรับทราบ
     *
     * ใช้ document.dispatchEvent() เพื่อกระจาย Event
     * ให้ Event Listener ที่ลงทะเบียนไว้สามารถตรวจจับได้
     *
     * ตัวอย่าง:
     * root.emit('spa:loaded', { url: '/products' });
     *
     * @param {string} name ชื่อ Event ที่ต้องการส่ง
     * @param {Object} detail ข้อมูลเพิ่มเติมที่ต้องการส่งไปกับ Event
     */
    root.emit = function emit(name, detail) {

        // สร้างและส่ง CustomEvent พร้อมข้อมูลเพิ่มเติม
        // หากไม่ได้ส่ง detail เข้ามา จะใช้ Object ว่างแทน
        document.dispatchEvent(new CustomEvent(name, { detail: detail || {} }));
    };


    // --------------------------------------------------
    // CSRF Token Utility
    // --------------------------------------------------

    /**
     * อ่าน CSRF Token จาก Meta Tag ภายในหน้า HTML
     *
     * ใช้สำหรับดึง Token ไปประกอบการส่ง Request
     * เพื่อช่วยป้องกันการโจมตีประเภท Cross-Site Request Forgery (CSRF)
     *
     * ตัวอย่าง HTML:
     * <meta name="csrf-token" content="your-token">
     *
     * @returns {string} ค่า CSRF Token หรือ String ว่างหากไม่พบ
     */
    root.getCsrfToken = function getCsrfToken() {

        // ค้นหา Meta Tag ตาม Selector ที่กำหนดไว้ใน Constants
        const el = document.querySelector(root.constants.csrfMetaSelector);

        // หากพบ Meta Tag ให้ดึงค่า content
        // หากไม่พบ ให้ส่งคืน String ว่าง
        return el ? el.getAttribute('content') : '';
    };

    /**
     * อัปเดต CSRF Token ใน meta tag และ hidden fields ของฟอร์ม
     *
     * @param {string} token ค่า token ใหม่
     */
    root.setCsrfToken = function setCsrfToken(token) {
        if (typeof token !== 'string' || token.trim() === '') {
            return;
        }

        const normalized = token.trim();
        let el = document.querySelector(root.constants.csrfMetaSelector);

        if (!el) {
            el = document.createElement('meta');
            el.setAttribute('name', 'csrf-token');
            document.head.appendChild(el);
        }

        el.setAttribute('content', normalized);
        document.querySelectorAll('form input[type="hidden"][name="_csrf_token"], form input[type="hidden"][name="csrf_token"]').forEach(function (input) {
            input.value = normalized;
        });
    };


    // --------------------------------------------------
    // URL Origin Validation
    // --------------------------------------------------

    /**
     * ตรวจสอบว่า URL ปลายทางอยู่ใน Origin เดียวกับเว็บไซต์ปัจจุบันหรือไม่
     *
     * Origin ประกอบด้วย:
     * - Protocol เช่น https:
     * - Hostname เช่น example.com
     * - Port เช่น 443 หรือ 8080 (หากมี)
     *
     * ใช้สำหรับตรวจสอบ Link ก่อนส่ง Request ผ่าน SPA
     *
     * @param {URL} url URL Object ที่ต้องการตรวจสอบ
     * @returns {boolean} true หากเป็น Origin เดียวกัน
     */
    root.isSameOriginUrl = function isSameOriginUrl(url) {

        // เปรียบเทียบ Origin ของ URL ปลายทาง
        // กับ Origin ของเว็บไซต์ที่กำลังเปิดอยู่
        return url.origin === window.location.origin;
    };


    // --------------------------------------------------
    // HTML Parser Utility
    // --------------------------------------------------

    /**
     * แปลง HTML String ให้เป็น HTML Document Object
     *
     * ใช้ DOMParser เพื่อแปลงข้อความ HTML ที่ได้รับจาก Server
     * ให้สามารถค้นหา Element และจัดการ DOM ได้
     *
     * ตัวอย่าง:
     * const doc = root.parseHtml(responseText);
     * const content = doc.querySelector('#app-content');
     *
     * @param {string} text ข้อความ HTML ที่ได้รับจาก Server
     * @returns {Document} HTML Document Object
     */
    root.parseHtml = function parseHtml(text) {

        // แปลง HTML String เป็น Document Object
        // โดยกำหนดชนิดเอกสารเป็น text/html
        return new DOMParser().parseFromString(text, 'text/html');
    };


    // --------------------------------------------------
    // Target Selector Utility
    // --------------------------------------------------

    /**
     * ระบุ Element เป้าหมายสำหรับแสดงเนื้อหาที่โหลดจาก Server
     *
     * อ่านค่าจาก Attribute data-spa-target ของ Element ที่เรียกใช้งาน
     *
     * ตัวอย่าง HTML:
     * <a href="/products" data-spa-target="#product-content">
     *     Products
     * </a>
     *
     * หากไม่ได้กำหนด Attribute หรือกำหนดเป็นค่าว่าง
     * จะใช้ defaultTargetSelector จาก Constants
     *
     * @param {HTMLElement} trigger Element ที่เป็นตัวเริ่มต้น Request
     * @returns {string} CSS Selector ของ Element เป้าหมาย
     */
    root.getTargetSelector = function getTargetSelector(trigger) {

        // อ่านค่า CSS Selector จาก data-spa-target
        const selector = trigger.getAttribute('data-spa-target');

        // หากมีค่าและไม่ใช่ข้อความว่าง ให้ใช้ค่าที่กำหนด
        // มิฉะนั้นให้ใช้ Selector เริ่มต้นของระบบ SPA
        return selector && selector.trim() !== ''
            ? selector.trim()
            : root.constants.defaultTargetSelector;
    };


    // --------------------------------------------------
    // DOM Swap Mode Utility
    // --------------------------------------------------

    /**
     * กำหนดรูปแบบการเปลี่ยนเนื้อหา DOM
     *
     * อ่านค่าจาก Attribute data-spa-swap
     *
     * รูปแบบที่รองรับ:
     *
     * innerHTML   : เปลี่ยนเฉพาะเนื้อหาภายใน Element
     * outerHTML   : เปลี่ยน Element ทั้งตัว
     * beforebegin : แทรกเนื้อหาก่อน Element เป้าหมาย
     * afterend    : แทรกเนื้อหาหลัง Element เป้าหมาย
     *
     * หากไม่ได้กำหนดหรือใช้รูปแบบที่ไม่รองรับ
     * จะเลือกใช้ innerHTML เป็นค่าเริ่มต้น
     *
     * @param {HTMLElement} trigger Element ที่เริ่มต้น Request
     * @returns {string} รูปแบบการเปลี่ยนเนื้อหา DOM
     */
    root.getSwapMode = function getSwapMode(trigger) {

        // อ่านรูปแบบการเปลี่ยน DOM จาก Attribute
        // หากไม่มีการกำหนด ให้ใช้ innerHTML
        const mode = (trigger.getAttribute('data-spa-swap') || 'innerHTML').trim();

        // ตรวจสอบว่ารูปแบบที่ได้รับอยู่ในรายการที่ระบบรองรับหรือไม่
        // หากรองรับ ให้คืนค่ารูปแบบนั้น
        // หากไม่รองรับ ให้ใช้ innerHTML
        return root.constants.swapModes.includes(mode) ? mode : 'innerHTML';
    };


    // --------------------------------------------------
    // Scroll Behavior Utility
    // --------------------------------------------------

    /**
     * กำหนดพฤติกรรมการเลื่อนหน้าจอหลังโหลดเนื้อหา
     *
     * อ่านค่าจาก Attribute data-spa-scroll
     *
     * รูปแบบที่รองรับ:
     * top  : เลื่อนหน้าจอกลับไปด้านบน
     * none : ไม่เปลี่ยนตำแหน่ง Scroll
     *
     * เงื่อนไข:
     * - หากระบุ top จะเลื่อนขึ้นด้านบน
     * - หากเป็น Partial Load จะไม่เลื่อนหน้าจอโดยค่าเริ่มต้น
     * - หากเป็นการเปลี่ยนหน้าปกติ จะเลื่อนขึ้นด้านบนโดยค่าเริ่มต้น
     *
     * @param {HTMLElement} trigger Element ที่เริ่มต้น Request
     * @param {boolean} isPartialLoad ระบุว่าเป็นการโหลดเฉพาะบางส่วนหรือไม่
     * @returns {string} รูปแบบการเลื่อนหน้าจอ
     */
    root.getScrollMode = function getScrollMode(trigger, isPartialLoad) {

        // อ่านค่า Scroll Mode จาก Attribute
        // แปลงข้อความเป็นตัวพิมพ์เล็กเพื่อให้ตรวจสอบได้ง่าย
        const mode = (trigger.getAttribute('data-spa-scroll') || '').trim().toLowerCase();

        // หากกำหนดให้เลื่อนขึ้นด้านบน ให้คืนค่า top
        if (mode === 'top') {
            return 'top';
        }

        // หากเป็น Partial Load จะไม่เลื่อนหน้าจอ
        // แต่หากเป็นการเปลี่ยนหน้าปกติ จะเลื่อนขึ้นด้านบน
        return isPartialLoad ? 'none' : 'top';
    };


    // --------------------------------------------------
    // Loading Selector Utility
    // --------------------------------------------------

    /**
     * ระบุ Element ที่ต้องการแสดงสถานะ Loading
     *
     * อ่านค่าจาก Attribute data-spa-loading
     *
     * หากมีการกำหนด Selector ไว้ จะใช้ Element ตามที่กำหนด
     * หากไม่ได้กำหนด จะใช้ Element เป้าหมายของ Request แทน
     *
     * @param {HTMLElement} trigger Element ที่เริ่มต้น Request
     * @param {string} targetSelector Selector ของ Element เป้าหมาย
     * @returns {string} CSS Selector สำหรับแสดงสถานะ Loading
     */
    root.getLoadingSelector = function getLoadingSelector(trigger, targetSelector) {

        // อ่าน Selector สำหรับแสดง Loading
        const selector = trigger.getAttribute('data-spa-loading');

        // หากมีการกำหนด Selector และไม่ใช่ค่าว่าง ให้ใช้ค่านั้น
        if (selector && selector.trim() !== '') {
            return selector.trim();
        }

        // หากไม่ได้กำหนด ให้ใช้ Selector ของ Element เป้าหมาย
        return targetSelector;
    };


    // --------------------------------------------------
    // Trigger Configuration Utility
    // --------------------------------------------------

    /**
     * ตรวจสอบว่า Trigger ถูกกำหนดให้ปิดการใช้งานระหว่าง Request หรือไม่
     *
     * อ่านจาก Attribute data-spa-disabled
     *
     * ตัวอย่าง HTML:
     * <button data-spa data-spa-disabled>
     *     Submit
     * </button>
     *
     * @param {HTMLElement} trigger Element ที่เริ่มต้น Request
     * @returns {boolean} true หากมี Attribute data-spa-disabled
     */
    root.shouldDisableTrigger = function shouldDisableTrigger(trigger) {

        // ตรวจสอบว่ามี Attribute สำหรับปิดการใช้งานหรือไม่
        return trigger.hasAttribute('data-spa-disabled');
    };


    /**
     * ตรวจสอบว่า Trigger ต้องแสดงหน้าต่างยืนยันก่อนทำงานหรือไม่
     *
     * อ่านจาก Attribute data-spa-confirm
     *
     * ตัวอย่าง HTML:
     * <button data-spa-confirm="ยืนยันการลบข้อมูลหรือไม่?">
     *     Delete
     * </button>
     *
     * @param {HTMLElement} trigger Element ที่เริ่มต้น Request
     * @returns {boolean} true หากต้องยืนยันก่อนดำเนินการ
     */
    root.shouldConfirm = function shouldConfirm(trigger) {

        // ตรวจสอบว่ามี Attribute data-spa-confirm หรือไม่
        return trigger.hasAttribute('data-spa-confirm');
    };


    // --------------------------------------------------
    // Confirmation Utility
    // --------------------------------------------------

    /**
     * แสดงหน้าต่างยืนยันก่อนดำเนินการ
     *
     * หาก Trigger ไม่ได้กำหนด data-spa-confirm
     * จะอนุญาตให้ดำเนินการต่อทันที
     *
     * หากมีการกำหนด จะเรียก window.confirm()
     * เพื่อให้ผู้ใช้เลือกยืนยันหรือยกเลิก
     *
     * @param {HTMLElement} trigger Element ที่เริ่มต้น Request
     * @returns {boolean} true หากอนุญาตให้ดำเนินการต่อ
     */
    root.confirmAction = function confirmAction(trigger) {

        // หากไม่ได้กำหนดให้ยืนยัน ให้ดำเนินการต่อทันที
        if (!root.shouldConfirm(trigger)) {
            return true;
        }

        // อ่านข้อความยืนยันจาก Attribute
        // หากไม่มีข้อความ ให้ใช้ข้อความเริ่มต้น
        const message = trigger.getAttribute('data-spa-confirm') || 'Are you sure?';

        // แสดงหน้าต่างยืนยัน
        // คืนค่า true เมื่อผู้ใช้กดยืนยัน
        // คืนค่า false เมื่อผู้ใช้ยกเลิก
        return window.confirm(message);
    };


    // --------------------------------------------------
    // Element Loading State Utility
    // --------------------------------------------------

    /**
     * จัดการสถานะ Loading ของ Element เป้าหมาย
     *
     * เมื่อเริ่ม Request:
     * - เพิ่ม Class spa-loading
     * - กำหนด aria-busy="true"
     *
     * เมื่อ Request เสร็จสิ้น:
     * - ลบ Class spa-loading
     * - ลบ Attribute aria-busy
     *
     * @param {string} selector CSS Selector ของ Element เป้าหมาย
     * @param {boolean} loading true = กำลังโหลด, false = โหลดเสร็จ
     */
    root.setElementLoading = function setElementLoading(selector, loading) {

        // ค้นหา Element ตาม Selector ที่ได้รับ
        const target = document.querySelector(selector);

        // หากไม่พบ Element ให้หยุดการทำงาน
        if (!target) {
            return;
        }

        // ตรวจสอบสถานะ Loading
        if (loading) {

            // เพิ่ม CSS Class เพื่อให้สามารถกำหนด Loading Style ได้
            target.classList.add('spa-loading');

            // แจ้งสถานะการโหลดให้ Assistive Technology ทราบ
            target.setAttribute('aria-busy', 'true');

        } else {

            // ลบ CSS Class เมื่อโหลดเสร็จสิ้น
            target.classList.remove('spa-loading');

            // ลบ Attribute แสดงสถานะกำลังโหลด
            target.removeAttribute('aria-busy');
        }
    };


    // --------------------------------------------------
    // Trigger Disabled State Utility
    // --------------------------------------------------

    /**
     * จัดการสถานะ Disabled ของ Trigger ระหว่าง Request
     *
     * ทำงานเฉพาะ Element ที่กำหนด data-spa-disabled
     *
     * รองรับ:
     * - Button
     * - Input
     * - Select
     * - Textarea
     * - Form
     *
     * กรณีเป็น Form จะปิดหรือเปิดใช้งาน Controls ภายใน Form ทั้งหมด
     *
     * @param {HTMLElement} trigger Element ที่เริ่มต้น Request
     * @param {boolean} disabled true = ปิดใช้งาน, false = เปิดใช้งาน
     */
    root.setTriggerDisabled = function setTriggerDisabled(trigger, disabled) {

        // ตรวจสอบก่อนว่า Element ต้องการใช้ระบบ Disabled หรือไม่
        // หากไม่ได้กำหนด data-spa-disabled จะไม่ดำเนินการ
        if (!root.shouldDisableTrigger(trigger)) {
            return;
        }

        // ตรวจสอบว่า Trigger เป็น HTML Form Element หรือไม่
        if (trigger instanceof HTMLFormElement) {

            // ค้นหา Form Controls ทั้งหมดภายใน Form
            const controls = trigger.querySelectorAll('button, input, select, textarea');

            // วนลูปกำหนดสถานะ Disabled ให้กับแต่ละ Control
            controls.forEach(function (control) {
                control.disabled = disabled;
            });
        }

        // ตรวจสอบว่า Element มี Property disabled หรือไม่
        // หากมี ให้กำหนดสถานะตามค่าที่ได้รับ
        if ('disabled' in trigger) {
            trigger.disabled = disabled;
        }

        // อัปเดต ARIA Attribute เพื่อให้เทคโนโลยีช่วยเหลือรับทราบสถานะ
        if (disabled) {

            // แจ้งว่า Element ไม่พร้อมใช้งาน
            trigger.setAttribute('aria-disabled', 'true');

        } else {

            // ลบ Attribute เมื่อกลับมาใช้งานได้ตามปกติ
            trigger.removeAttribute('aria-disabled');
        }
    };


    // --------------------------------------------------
    // HTTP Request Headers Utility
    // --------------------------------------------------

    /**
     * สร้าง HTTP Headers สำหรับส่ง SPA Request ไปยัง Server
     *
     * Headers ที่กำหนด:
     *
     * X-Requested-With : ระบุว่าเป็น AJAX Request
     * Accept           : ระบุประเภท Response ที่ต้องการรับ
     * X-SimpleBiz-SPA  : ระบุว่า Request มาจาก SimpleBiz SPA
     * X-SimpleBiz-Target : ระบุ Element เป้าหมายที่ต้องการเปลี่ยนเนื้อหา
     *
     * @param {string} targetSelector CSS Selector ของ Element เป้าหมาย
     * @returns {Object} HTTP Headers สำหรับ Request
     */
    root.buildRequestHeaders = function buildRequestHeaders(targetSelector) {

        // กำหนด HTTP Headers พื้นฐานสำหรับ AJAX Request
        const headers = {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'text/html, application/xhtml+xml'
        };

        // เพิ่ม Custom Header เพื่อระบุว่าเป็น Request จาก SimpleBiz SPA
        headers[root.constants.spaHeader] = '1';

        // เพิ่ม Header สำหรับระบุ Element เป้าหมาย
        // เฉพาะกรณีที่มีการส่ง Selector ที่ไม่ใช่ค่าว่าง
        if (targetSelector && targetSelector.trim() !== '') {
            headers['X-SimpleBiz-Target'] = targetSelector.trim();
        }

        // ส่งคืน Headers ที่พร้อมใช้งาน
        return headers;
    };


    // --------------------------------------------------
    // Link Navigation Validation Utility
    // --------------------------------------------------

    /**
     * ตรวจสอบว่า Link สามารถใช้ SPA Navigation ได้หรือไม่
     *
     * ฟังก์ชันนี้ใช้คัดกรอง Link ก่อนที่ระบบ SPA
     * จะเข้ามาจัดการการเปลี่ยนหน้าเว็บ
     *
     * กรณีที่ต้องข้ามการทำงานของ SPA:
     *
     * 1. ไม่มี Attribute data-spa หรือ data-spa-load
     * 2. มี Attribute data-spa-ignore
     * 3. Event ถูกยกเลิกไปแล้ว
     * 4. ไม่ใช่การคลิกปุ่มหลักของเมาส์
     * 5. มีการกด Modifier Keys เช่น Ctrl, Shift, Alt, Meta
     * 6. ไม่มี href หรือเป็น Link สำหรับ Anchor ภายในหน้า
     * 7. เป็น Link ประเภท mailto:, tel: หรือ javascript:
     * 8. มี Attribute download
     * 9. กำหนด target เป็นหน้าต่างหรือแท็บอื่น
     * 10. URL ปลายทางเป็นคนละ Origin กับเว็บไซต์ปัจจุบัน
     *
     * @param {HTMLAnchorElement} anchor Link Element ที่ถูกคลิก
     * @param {MouseEvent} event เหตุการณ์การคลิก Link
     * @returns {boolean} true = ข้าม SPA, false = ให้ SPA จัดการ
     */
    root.shouldBypassLink = function shouldBypassLink(anchor, event) {

        // ตรวจสอบว่า Link ถูกกำหนดให้ทำงานผ่าน SPA หรือไม่
        // หากไม่มีทั้งสอง Attribute ให้ใช้ Browser Navigation ปกติ
        if (!anchor.hasAttribute('data-spa') && !anchor.hasAttribute('data-spa-load')) {
            return true;
        }

        // หากมี data-spa-ignore ให้ข้ามการทำงานของ SPA
        // เพื่อให้ Browser จัดการ Link ตามปกติ
        if (anchor.hasAttribute('data-spa-ignore')) {
            return true;
        }

        // ตรวจสอบสถานะ Event
        // defaultPrevented = Event ถูกยกเลิกไปแล้ว
        // button !== 0 = ไม่ใช่การคลิกปุ่มหลักของเมาส์
        if (event.defaultPrevented || event.button !== 0) {
            return true;
        }

        // หากมีการกดปุ่มพิเศษร่วมกับการคลิก
        // ให้ Browser จัดการตามพฤติกรรมปกติ
        //
        // Meta  = Command บน macOS
        // Ctrl  = Control
        // Shift = Shift
        // Alt   = Alt
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return true;
        }

        // อ่าน URL จาก Attribute href
        const href = anchor.getAttribute('href');

        // ข้ามกรณีที่ไม่มี href หรือเป็น Anchor ภายในหน้า
        // เช่น #section หรือ #
        if (!href || href === '#' || href.startsWith('#')) {
            return true;
        }

        // แปลง URL เป็นตัวพิมพ์เล็กเพื่อใช้ตรวจสอบ Protocol
        const lowerHref = href.toLowerCase();

        // ข้าม Link ที่ใช้สำหรับการส่งอีเมล โทรศัพท์
        // หรือเรียกใช้ JavaScript โดยตรง
        if (
            lowerHref.startsWith('mailto:') ||
            lowerHref.startsWith('tel:') ||
            lowerHref.startsWith('javascript:')
        ) {
            return true;
        }

        // หาก Link มี Attribute download
        // ให้ Browser จัดการดาวน์โหลดไฟล์ตามปกติ
        if (anchor.hasAttribute('download')) {
            return true;
        }

        // อ่านค่า target ของ Link
        const target = (anchor.getAttribute('target') || '').toLowerCase();

        // หากกำหนด target และไม่ใช่ _self
        // ให้ Browser จัดการเปิดหน้าต่างหรือแท็บตามปกติ
        if (target && target !== '_self') {
            return true;
        }

        // แปลง href ให้เป็น URL Object
        // รองรับทั้ง Absolute URL และ Relative URL
        const url = new URL(href, window.location.href);

        // ตรวจสอบ Origin ของ URL ปลายทาง
        // หากเป็นคนละ Origin ให้ข้าม SPA
        // หากเป็น Origin เดียวกัน จะอนุญาตให้ SPA จัดการต่อ
        return !root.isSameOriginUrl(url);
    };


    // --------------------------------------------------
    // Expose SPA Core Utilities
    // --------------------------------------------------

    // นำ Object root ไปผูกไว้กับ window
    // เพื่อให้ไฟล์ JavaScript ส่วนอื่นสามารถเรียกใช้งานได้
    //
    // ตัวอย่าง:
    // window.SimpleBizSpa.getCsrfToken();
    // window.SimpleBizSpa.parseHtml(html);
    // window.SimpleBizSpa.shouldBypassLink(anchor, event);
    window.SimpleBizSpa = root;

})();
