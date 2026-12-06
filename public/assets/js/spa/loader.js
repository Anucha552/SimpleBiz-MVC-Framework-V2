
/**
 * SimpleBiz SPA Loader
 *
 * โมดูลสำหรับจัดการการโหลดและแสดงผลหน้าเว็บแบบ SPA
 * (Single Page Application) โดยใช้ Fetch API
 *
 * ทำงานร่วมกับ PHP View System ของ SimpleBiz MVC Framework
 * เพื่อดึง HTML จาก Server และอัปเดตเฉพาะส่วนของหน้าเว็บ
 * โดยไม่จำเป็นต้อง Reload Browser ทั้งหน้า
 *
 * ความสามารถหลัก:
 * - โหลด HTML จาก Server ผ่าน Fetch API
 * - รองรับ HTTP Method เช่น GET, POST, PUT และ DELETE
 * - รองรับการเปลี่ยนแปลง DOM หลายรูปแบบ (Swap Mode)
 * - ยกเลิก Request ก่อนหน้าของ Target เดียวกันด้วย AbortController
 * - ป้องกัน Request เก่าทับเนื้อหาของ Target หรือ binding selector เดียวกัน
 * - จัดการ Loading State แยกตาม Selector
 * - จัดการสถานะ Disabled ของ Trigger
 * - กรอง HTML เบื้องต้นก่อนนำไปแสดงผล
 * - bind metadata ของหน้าหลักหรือ Partial Load ที่ระบุขอบเขต
 * - จัดการ Page Title อัตโนมัติ
 * - รองรับ Browser History API
 * - รองรับ Event Lifecycle สำหรับการทำงานร่วมกับโมดูลอื่น
 */
(function () {
    'use strict';

    // อ้างอิง Object หลักของ SimpleBiz SPA
    // หากยังไม่มี Object จะสร้าง Object ใหม่ขึ้นมา
    const root = window.SimpleBizSpa || {};

    // เก็บ AbortController ของ Request ที่กำลังทำงาน
    // โดยแยกตาม Target Selector
    // ใช้สำหรับยกเลิก Request ก่อนหน้าเมื่อมี Request ใหม่
    const activeControllers = new Map();

    // เก็บ Request ID ล่าสุดของแต่ละ Target
    // ใช้ตรวจสอบว่า Request ที่กำลังทำงานยังเป็น Request ล่าสุดหรือไม่
    // ป้องกัน Response เก่าที่กลับมาทีหลังทับข้อมูลใหม่
    const latestRequestIdByTarget = new Map();

    // เก็บ Request ID ล่าสุดของแต่ละ Loading Selector
    // ใช้ป้องกัน Request เก่าปิด Loading State ของ Request ใหม่
    const loadingRequestIdBySelector = new Map();

    // ป้องกัน Request เก่าทับ binding ที่ใช้ Selector เดียวกัน
    const latestRequestIdByBindSelector = new Map();

    // เก็บ Request ID ของ Trigger แต่ละ Element
    // ใช้ WeakMap เนื่องจาก Trigger เป็น DOM Element
    // และไม่จำเป็นต้องเก็บ Element ไว้ในหน่วยความจำถาวร
    const triggerRequestId = new WeakMap();

    // ตัวนับลำดับ Request สำหรับสร้าง Request ID ที่ไม่ซ้ำกัน
    let requestSequence = 0;

    /**
     * ค้นหา Element ต้นทางจาก HTML Response
     *
     * ลำดับการค้นหา:
     * 1. ค้นหาด้วย Target Selector ที่กำหนด
     * 2. หากไม่พบ ให้ใช้ Default Target Selector
     * 3. หากยังไม่พบ ให้ใช้ Body ทั้งหมด
     *
     * @param {Document} parsed - HTML Document ที่ผ่านการ Parse แล้ว
     * @param {string} targetSelector - Selector ของ Element ที่ต้องการ
     * @returns {Element|null} Element ต้นทางสำหรับนำไป Render
     */
    function readSourceFromResponse(parsed, targetSelector) {

        // ค้นหา Element ตาม Target Selector
        // หากไม่พบจะค้นหาด้วย Default Target Selector
        // หากยังไม่พบจะส่งคืน Body ของ Document
        return parsed.querySelector(targetSelector)
            || parsed.querySelector(root.constants.defaultTargetSelector)
            || parsed.body;
    }

    /**
     * อ่าน metadata จาก marker ภายใน source สำหรับ navigation หรือ partial binding
     * คืน null หากไม่มี marker และแจ้งข้อผิดพลาดหากมีหลาย marker หรือ JSON ไม่ถูกต้อง
     */
    function readPageMeta(source) {
        const markers = source.querySelectorAll('[data-spa-meta]');
        if (markers.length === 0) {
            return null;
        }
        if (markers.length !== 1) {
            throw new Error('Expected exactly one SPA page metadata marker');
        }

        const meta = JSON.parse(markers[0].getAttribute('data-spa-meta'));
        
        if (meta === null || typeof meta !== 'object' || Array.isArray(meta)) {
            throw new Error('SPA page metadata must be a JSON object');
        }

        if (Object.keys(meta).length === 0) {
            return null;
        }

        return meta;
    }

    /**
     * อัปเดต element ที่เลือกใช้ binding ภายใน scope รวมถึง scope เอง
     * เฉพาะ key ที่มีใน metadata และเป็น scalar หรือ null
     * ข้อความใช้ textContent เพื่อไม่ตีความข้อมูลจาก server เป็น HTML
     */
    function bindPageMeta(meta, scope) {
        function scalar(key) {
            if (!Object.prototype.hasOwnProperty.call(meta, key)) {
                return undefined;
            }
            const value = meta[key];
            if (value !== null && typeof value !== 'string'
                && typeof value !== 'number' && typeof value !== 'boolean') {
                console.warn('SPA binding requires a scalar value for key:', key);
                return undefined;
            }
            return value === null ? '' : String(value);
        }

        function elements(selector) {
            const descendants = Array.from(scope.querySelectorAll(selector));
            if (scope !== document && scope.matches(selector)) {
                descendants.unshift(scope);
            }
            return descendants;
        }

        elements('[data-spa-text]').forEach(function (element) {
            const value = scalar(element.getAttribute('data-spa-text'));
            if (value !== undefined) {
                element.textContent = value;
            }
        });

        elements('[data-spa-key][data-spa-equals]').forEach(function (element) {
            const value = scalar(element.getAttribute('data-spa-key'));
            if (value === undefined) {
                return;
            }
            const active = value === element.getAttribute('data-spa-equals');
            if (element.hasAttribute('data-spa-class')) {
                const className = element.getAttribute('data-spa-class').trim();
                if (!className || /\s/.test(className)) {
                    console.warn('SPA binding requires one non-empty class name:', className);
                } else {
                    element.classList.toggle(className, active);
                }
            }
            if (element.hasAttribute('data-spa-aria-current')) {
                if (active) {
                    element.setAttribute('aria-current', 'page');
                } else {
                    element.removeAttribute('aria-current');
                }
            }
        });
    }

    /**
     * นำ HTML จาก Source ไปแสดงผลใน Target
     *
     * ก่อนนำ HTML ไป Render จะทำการ Clone Element
     * และส่งผ่านกระบวนการกรอง HTML เบื้องต้น
     * เพื่อป้องกัน Element และ Attribute ที่มีความเสี่ยง
     *
     * รองรับ Swap Mode:
     * - innerHTML: แทนที่เนื้อหาภายใน Target
     * - outerHTML: แทนที่ Target ทั้ง Element
     * - beforebegin: แทรก HTML ก่อน Target
     * - afterend: แทรก HTML หลัง Target
     *
     * @param {string} targetSelector - Selector ของ Element ปลายทาง
     * @param {string} swapMode - รูปแบบการเปลี่ยนแปลง DOM
     * @param {Element} source - Element ต้นทางจาก HTML Response
     * @returns {void}
     */
    function applySwap(targetSelector, swapMode, source) {

        // ค้นหา Element ปลายทางภายในหน้าเว็บปัจจุบัน
        const target = document.querySelector(targetSelector);

        // หากไม่พบ Target ให้แจ้งข้อผิดพลาด
        if (!target) {
            throw new Error('SPA target not found: ' + targetSelector);
        }

        // Clone Source เพื่อไม่แก้ไข Element ต้นฉบับจาก Document ที่ Parse มา
        const safeSource = source.cloneNode(true);

        // กรอง HTML ก่อนนำไปแสดงผล
        sanitizeHtmlNode(safeSource);

        // ตรวจสอบ Tag ของ Source ว่าเป็น Body หรือไม่
        const sourceTag = safeSource.tagName
            ? safeSource.tagName.toLowerCase()
            : '';

        // เตรียม HTML สำหรับนำไป Render
        // หากเป็น Body จะใช้เฉพาะเนื้อหาภายใน Body
        // หากเป็น Element ทั่วไป จะใช้ Outer HTML
        const sourceMarkup = sourceTag === 'body'
            ? safeSource.innerHTML
            : (safeSource.outerHTML || safeSource.innerHTML);

        // แทนที่ Target ทั้ง Element
        if (swapMode === 'outerHTML') {
            target.outerHTML = sourceMarkup;
            return;
        }

        // แทรก HTML ก่อน Target
        if (swapMode === 'beforebegin') {
            target.insertAdjacentHTML('beforebegin', sourceMarkup);
            return;
        }

        // แทรก HTML หลัง Target
        if (swapMode === 'afterend') {
            target.insertAdjacentHTML('afterend', sourceMarkup);
            return;
        }

        // รูปแบบเริ่มต้น: แทนที่เนื้อหาภายใน Target
        target.innerHTML = safeSource.innerHTML;
    }

    /**
     * กรอง HTML ที่มีความเสี่ยงก่อนนำไปแสดงผล
     *
     * การกรองเบื้องต้น:
     * 1. ลบ Script Element ที่เป็นลูกของ Root
     * 2. ลบ Event Handler Attribute เช่น onclick, onerror
     * 3. ลบ Attribute srcdoc
     * 4. ลบ URL ที่ขึ้นต้นด้วย javascript: ใน href, src, xlink:href และ formaction
     *
     * หมายเหตุ:
     * ฟังก์ชันนี้เป็นเพียงการกรอง HTML เบื้องต้น
     * ไม่ใช่ HTML Sanitizer ที่ครอบคลุมทุกช่องทางของ XSS
     *
     * @param {Element} rootNode - Element ที่ต้องการตรวจสอบ
     * @returns {void}
     */
    function sanitizeHtmlNode(rootNode) {

        // ตรวจสอบว่า Input เป็น Element หรือไม่
        // หากไม่ใช่ Element จะไม่ดำเนินการต่อ
        if (!(rootNode instanceof Element)) {
            return;
        }

        // ค้นหาและลบ Script Element ทั้งหมดภายใน Root
        rootNode.querySelectorAll('script').forEach(function (scriptEl) {
            scriptEl.remove();
        });

        // สร้างรายการ Element ที่ต้องการตรวจสอบ
        // รวม Root Element และ Element ลูกทั้งหมด
        const candidateElements = [rootNode];

        rootNode.querySelectorAll('*').forEach(function (el) {
            candidateElements.push(el);
        });

        // ตรวจสอบ Attribute ของแต่ละ Element
        candidateElements.forEach(function (el) {

            // แปลง NamedNodeMap เป็น Array เพื่อวนตรวจสอบ Attribute
            Array.from(el.attributes).forEach(function (attr) {

                // แปลงชื่อ Attribute และค่าให้เป็นตัวพิมพ์เล็ก
                // เพื่อลดปัญหาการตรวจสอบที่แตกต่างกันของตัวพิมพ์
                const name = attr.name.toLowerCase();
                const value = (attr.value || '').trim().toLowerCase();

                // ลบ Attribute ที่เป็น Event Handler
                // เช่น onclick, onload, onerror
                // รวมถึง Attribute srcdoc
                if (name.startsWith('on') || name === 'srcdoc') {
                    el.removeAttribute(attr.name);
                    return;
                }

                // ตรวจสอบ URL ใน Attribute ที่สามารถนำทางหรือโหลด Resource ได้
                // หากขึ้นต้นด้วย javascript: ให้ลบ Attribute นั้น
                if ((name === 'href' || name === 'src' || name === 'xlink:href' || name === 'formaction')
                    && value.startsWith('javascript:')) {
                    el.removeAttribute(attr.name);
                }
            });
        });
    }

    /**
     * ค้นหา Title ของหน้าเว็บจาก HTML Response
     *
     * ลำดับความสำคัญ:
     * 1. HTTP Header: X-SimpleBiz-Title
     * 2. HTML Document Title
     * 3. Attribute data-spa-title หรือข้อความภายใน marker
     * 4. Heading h1 - h6 เฉพาะเมื่อพบ marker แต่ไม่มีค่าและข้อความ
     *
     * @param {Response} response - Fetch Response
     * @param {Document} parsed - HTML Document ที่ผ่านการ Parse
     * @param {Element} source - Element ต้นทาง
     * @returns {string} Title ของหน้าเว็บ
     */
    function resolveTitle(response, parsed, source) {

        // ตรวจสอบ Title จาก HTTP Response Header ก่อน
        const headerTitle = response.headers.get('X-SimpleBiz-Title');

        if (headerTitle && headerTitle.trim() !== '') {
            return headerTitle.trim();
        }

        // ตรวจสอบ Title จาก HTML Document
        if (parsed.title && parsed.title.trim() !== '') {
            return parsed.title.trim();
        }

        // ค้นหา Element ที่มี Attribute data-spa-title
        const marker = parsed.querySelector('[data-spa-title]')
            || source.querySelector('[data-spa-title]');

        if (!marker) {
            return '';
        }

        // อ่านค่า Title จาก Attribute
        const markerValue = marker.getAttribute('data-spa-title');

        if (markerValue && markerValue.trim() !== '') {
            return markerValue.trim();
        }

        // หากไม่มีค่าใน Attribute ให้อ่านข้อความภายใน Element
        const markerText = marker.textContent || '';

        if (markerText.trim() !== '') {
            return markerText.trim();
        }

        // หาก marker ว่าง ให้ค้นหา Heading เพื่อใช้เป็น Title สำรอง
        const heading = source.querySelector('h1, h2, h3, h4, h5, h6')
            || parsed.querySelector('h1, h2, h3, h4, h5, h6');

        if (!heading) {
            return '';
        }

        // ส่งคืนข้อความจาก Heading
        const headingText = heading.textContent || '';
        return headingText.trim();
    }

    /**
     * ส่ง CSRF token จาก response origin เดียวกันให้ core อัปเดต meta tag และฟอร์ม
     *
     * @param {Response} response - Fetch Response
     * @returns {void}
     */
    function syncCsrfTokenFromResponse(response) {
        if (!response || !response.headers
            || new URL(response.url || window.location.href, window.location.href).origin !== window.location.origin) {
            return;
        }

        const headerToken = response.headers.get('X-CSRF-TOKEN')
            || response.headers.get('X-Csrf-Token')
            || '';

        if (headerToken && typeof root.setCsrfToken === 'function') {
            root.setCsrfToken(headerToken);
        }
    }

    /**
     * สร้างข้อความแจ้งผู้ใช้ตาม HTTP status หรือกรณี request หมดเวลา
     * สำหรับ method อื่นที่ไม่ใช่ GET/HEAD จะแนะนำให้ตรวจสอบผลก่อนส่งอีกครั้ง
     * ยกเว้นกรณี CSRF rejection ที่ server ยืนยันแล้ว
     * โดยไม่แสดงรายละเอียดภายในของ error
     *
     * @param {Error|null} error - ข้อผิดพลาดที่อาจมี status, timedOut หรือ csrfRejected
     * @param {string} method - HTTP method ของคำขอ
     * @returns {string} ข้อความสำหรับแจ้งผู้ใช้
     */
    function errorMessage(error, method) {
        const messages = {
            400: 'คำขอไม่ถูกต้อง กรุณาตรวจสอบข้อมูล',
            401: 'กรุณาเข้าสู่ระบบอีกครั้ง',
            403: 'คุณไม่มีสิทธิ์ดำเนินการนี้',
            404: 'ไม่พบหน้าหรือข้อมูลที่ต้องการ',
            405: 'ไม่รองรับคำขอนี้',
            419: 'เซสชันหรือ CSRF token หมดอายุ กรุณาลองใหม่',
            422: 'ข้อมูลไม่ถูกต้อง กรุณาตรวจสอบข้อมูล',
            429: 'ส่งคำขอบ่อยเกินไป กรุณารอสักครู่',
            500: 'เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้ง',
            502: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง',
            503: 'ระบบไม่พร้อมใช้งานชั่วคราว กรุณาลองใหม่ภายหลัง',
            504: 'เซิร์ฟเวอร์ตอบกลับล่าช้า กรุณาลองใหม่อีกครั้ง'
        };
        let message = error && error.timedOut
            ? 'คำขอใช้เวลานานเกินไป กรุณาตรวจสอบการเชื่อมต่อ'
            : (error && messages[error.status]) || 'ไม่สามารถดำเนินการได้ กรุณาตรวจสอบการเชื่อมต่อหรือลองใหม่';
        if (!['GET', 'HEAD'].includes(String(method).toUpperCase())
            && !(error && error.csrfRejected)) {
            message += ' ผลการส่งข้อมูลอาจไม่แน่นอน กรุณาตรวจสอบก่อนส่งอีกครั้ง';
        }
        return message;
    }

    /**
     * ดึงข้อมูล HTML จาก Server ด้วย Fetch API
     *
     * ความสามารถ:
     * - ยกเลิก Request ก่อนหน้าของ Target เดียวกัน
     * - สร้าง AbortController สำหรับ Request ใหม่
     * - กำหนด Request Timeout
     * - ส่ง Cookie และ Session ไปยัง Server
     * - ตรวจสอบ HTTP Response Status
     *
     * @param {string} url - URL ที่ต้องการเรียกใช้งาน
     * @param {Object} options - ตัวเลือกสำหรับ Fetch API
     * @param {string} targetSelector - Selector ของ Target
     * @returns {Promise<Object>} Response และ HTML Response Text
     */
    async function fetchHtml(url, options, targetSelector) {

        // ตรวจสอบว่ามี Request ก่อนหน้าทำงานอยู่หรือไม่
        const previousController = activeControllers.get(targetSelector);

        // ยกเลิก Request ก่อนหน้า
        if (previousController) {
            previousController.abort();
        }

        // สร้าง Controller สำหรับควบคุม Request ใหม่
        const controller = new AbortController();

        // บันทึก Controller ตาม Target Selector
        activeControllers.set(targetSelector, controller);

        // กำหนด Timeout สำหรับ Request
        // หากเกินเวลาที่กำหนดจะยกเลิก Request อัตโนมัติ
        let timedOut = false;
        const timeoutId = window.setTimeout(function () {
            timedOut = true;
            controller.abort();
        }, root.constants.requestTimeoutMs);

        try {

            // ส่ง HTTP Request ไปยัง Server
            const response = await fetch(url, Object.assign({

                // ส่ง Cookie และ Session ของเว็บไซต์ไปด้วย
                credentials: 'same-origin',

                // อนุญาตให้ติดตาม HTTP Redirect
                redirect: 'follow',

                // เชื่อมต่อ AbortController กับ Fetch Request
                signal: controller.signal

            }, options || {}));

            syncCsrfTokenFromResponse(response);

            // ตรวจสอบสถานะ HTTP Response
            if (!response.ok) {
                const error = new Error('HTTP ' + response.status);
                error.status = response.status;
                error.authRedirect = response.status === 401
                    && !response.redirected
                    && new URL(url, window.location.href).origin === window.location.origin
                    && new URL(response.url || url, window.location.href).origin === window.location.origin
                    && response.headers.get('X-SimpleBiz-Auth-Required') === '1'
                    ? response.headers.get('X-SimpleBiz-Auth-Redirect')
                    : null;
                error.authRedirectBase = new URL(response.url || url, window.location.href).href;
                error.csrfRejected = response.status === 419
                    && !response.redirected
                    && new URL(url, window.location.href).origin === window.location.origin
                    && new URL(response.url || url, window.location.href).origin === window.location.origin
                    && response.headers.get('X-SimpleBiz-CSRF-Rejected') === '1';
                error.csrfToken = response.headers.get('X-CSRF-TOKEN') || '';
                throw error;
            }

            // อ่าน Response Body ในรูปแบบข้อความ HTML
            const responseText = await response.text();

            // ส่งคืน Response และ HTML ที่ได้รับ
            return {
                response: response,
                responseText: responseText
            };

        } catch (error) {
            if (timedOut && error && error.name === 'AbortError') {
                const timeoutError = new Error('SPA request timed out');
                timeoutError.timedOut = true;
                throw timeoutError;
            }
            throw error;
        } finally {

            // ยกเลิก Timeout เมื่อ Request สิ้นสุด
            window.clearTimeout(timeoutId);

            // ลบ Controller เฉพาะตัวที่ยังเป็น Request ปัจจุบัน
            // ป้องกัน Request เก่าลบ Controller ของ Request ใหม่
            if (activeControllers.get(targetSelector) === controller) {
                activeControllers.delete(targetSelector);
            }
        }
    }

    /**
     * ฟังก์ชันหลักสำหรับดำเนินการ SPA Request
     *
     * รับ Options จาก SPA Router, Form Handler หรือ API แล้วดำเนินการโหลด HTML
     * และอัปเดตเนื้อหาบนหน้าเว็บตาม Target ที่กำหนด
     *
     * ขั้นตอนการทำงาน:
     * 1. เตรียมค่าต่าง ๆ จาก Options
     * 2. สร้าง Request ID
     * 3. สร้าง HTTP Headers
     * 4. แจ้ง Event ก่อนเริ่ม Request
     * 5. เปิด Loading State และปิด Trigger
     * 6. ส่ง Request ไปยัง Server
     * 7. ลองส่งฟอร์มซ้ำหนึ่งครั้งเมื่อ CSRF rejection และ token ใหม่ผ่านเงื่อนไข
     * 8. ตรวจสอบ Request ID และ Parse HTML Response
     * 9. ตรวจ metadata และ selector ก่อน Render
     * 10. Render HTML อัปเดต Title และจัดการ Browser History
     * 11. Bind metadata ตามขอบเขตและแจ้ง Event หลัง Render สำเร็จ
     * 12. จัดการ Error และคืนค่าสถานะ Element
     *
     * @param {Object} options - ตัวเลือกสำหรับ SPA Request
     * @returns {Promise<void>}
     */
    root.performRequest = async function performRequest(options) {

        // URL ที่ต้องการเรียกใช้งาน
        const url = options.url;

        // Element ที่เป็นตัวเริ่มต้น Request เช่น Link หรือ Button
        const trigger = options.trigger || null;

        // Target ที่ต้องการนำ HTML ไปแสดงผล
        const targetSelector = options.targetSelector
            || root.constants.defaultTargetSelector;

        // สร้าง Request ID ใหม่
        const requestId = ++requestSequence;

        // บันทึก Request ID ล่าสุดของ Target นี้
        latestRequestIdByTarget.set(targetSelector, requestId);

        // รูปแบบการเปลี่ยนแปลง DOM
        const swapMode = options.swapMode || 'innerHTML';

        // Element ที่ต้องการแสดง Loading State
        const loadingSelector = options.loadingSelector || targetSelector;

        // รูปแบบการเลื่อนหน้าจอหลัง Render
        const scrollMode = options.scrollMode || 'none';

        // กำหนดว่าจะเพิ่ม URL ลง Browser History หรือไม่
        const pushHistory = options.pushHistory === true;

        // กำหนดว่าจะเขียนทับ URL ปัจจุบันหรือไม่
        const replaceHistory = options.replaceHistory === true;

        // HTTP Method เช่น GET, POST, PUT, DELETE
        const method = options.method || 'GET';
        const operation = options.operation || (options.pageNavigation === true ? 'navigation' : null);

        // Partial binding ใช้เฉพาะ Request ล่าสุดที่ระบุ Selector เดียวกัน
        const bindSelector = operation === 'partial' ? options.bindSelector : null;
        if (bindSelector !== null && bindSelector !== undefined) {
            latestRequestIdByBindSelector.set(bindSelector, requestId);
        }

        // ข้อมูลที่จะส่งไปยัง Server
        const body = options.body || null;

        // HTTP Headers เพิ่มเติมจากผู้เรียกใช้งาน
        const extraHeaders = options.headers || {};

        // รวม Headers พื้นฐานของ SPA กับ Headers เพิ่มเติม
        const headers = Object.assign(
            {},
            root.buildRequestHeaders(targetSelector),
            extraHeaders
        );

        // แจ้ง Event ก่อนเริ่มเปลี่ยนหน้า
        root.emit('spa:before-navigate', {
            url: url,
            targetSelector: targetSelector,
            trigger: trigger
        });

        // แจ้ง Event ก่อนส่ง HTTP Request
        root.emit('spa:before-request', {
            url: url,
            targetSelector: targetSelector,
            trigger: trigger
        });

        // บันทึก Request ID ล่าสุดของ Loading Selector
        // ใช้ตรวจสอบว่าใครเป็นผู้รับผิดชอบ Loading State ปัจจุบัน
        loadingRequestIdBySelector.set(loadingSelector, requestId);

        // เปิด Loading State
        root.setElementLoading(loadingSelector, true);

        // หากมี Trigger ให้บันทึก Request ID และปิดการใช้งานชั่วคราว
        if (trigger) {
            triggerRequestId.set(trigger, requestId);
            root.setTriggerDisabled(trigger, true);
        }

        try {

            // ส่ง Request และรอรับ HTML จาก Server
            let fetched;
            try {
                fetched = await fetchHtml(url, {
                    method: method,
                    body: body,
                    headers: headers
                }, targetSelector);
            } catch (error) {
                const upperMethod = String(method || 'GET').toUpperCase();
                const canRetry = error
                    && error.csrfRejected
                    && upperMethod !== 'GET'
                    && upperMethod !== 'HEAD'
                    && body instanceof FormData
                    && latestRequestIdByTarget.get(targetSelector) === requestId
                    && error.csrfToken
                    && error.csrfToken !== headers['X-CSRF-TOKEN'];

                if (!canRetry) {
                    throw error;
                }

                const retryHeaders = Object.assign({}, headers);
                const latestToken = error.csrfToken;
                ['_csrf_token', 'csrf_token'].forEach(function (name) {
                    if (body.has(name)) {
                        body.set(name, latestToken);
                    }
                });
                retryHeaders['X-CSRF-TOKEN'] = latestToken;

                fetched = await fetchHtml(url, {
                    method: method,
                    body: body,
                    headers: retryHeaders
                }, targetSelector);
            }

            // ตรวจสอบว่า Request นี้ยังเป็น Request ล่าสุดของ Target หรือไม่
            // หากมี Request ใหม่เกิดขึ้นแล้ว จะไม่ Render ข้อมูลเก่า
            if (latestRequestIdByTarget.get(targetSelector) !== requestId) {
                return;
            }

            // อ่าน URL จริงหลังจาก Server ทำ Redirect
            const finalUrl = fetched.response.url || url;

            // แปลง HTML Text ให้เป็น Document Object
            const parsed = root.parseHtml(fetched.responseText);

            // ค้นหา Element ต้นทางที่จะนำมา Render
            const source = readSourceFromResponse(parsed, targetSelector);

            // ตรวจสอบว่าพบเนื้อหาที่ต้องการ Render หรือไม่
            if (!source) {
                throw new Error('No source content found for SPA render');
            }

            // อ่าน metadata หน้าหลักเฉพาะ navigation ที่ใช้ Target และ Swap ที่รองรับ
            const pageMeta = options.pageNavigation === true
                && targetSelector === root.constants.defaultTargetSelector
                && (swapMode === 'innerHTML' || swapMode === 'outerHTML')
                ? readPageMeta(source)
                : null;
            const hasPartialBinding = bindSelector !== null && bindSelector !== undefined;
            if (hasPartialBinding) {
                // ตรวจรูปแบบ Selector ก่อน Swap โดยขอบเขตอาจถูกสร้างขึ้นหลัง Swap
                document.querySelector(bindSelector);
            }
            const partialMeta = hasPartialBinding ? readPageMeta(source) : null;

            // นำ HTML จาก Server ไปแสดงผลใน DOM
            // ภายในจะ Clone และกรอง HTML ก่อน Render
            applySwap(targetSelector, swapMode, source);
            syncCsrfTokenFromResponse(fetched.response);

            // ค้นหา Title ของหน้าเว็บ
            const resolvedTitle = resolveTitle(
                fetched.response,
                parsed,
                source
            );

            // อัปเดต Title ของ Browser Tab
            if (resolvedTitle !== '') {
                document.title = resolvedTitle;
            }

            // เขียนทับ URL ปัจจุบันใน Browser History
            if (replaceHistory) {
                window.history.replaceState(
                    {
                        spa: true,
                        url: finalUrl,
                        targetSelector: targetSelector
                    },
                    '',
                    finalUrl
                );

            // เพิ่ม URL ใหม่ลง Browser History
            } else if (pushHistory) {
                window.history.pushState(
                    {
                        spa: true,
                        url: finalUrl,
                        targetSelector: targetSelector
                    },
                    '',
                    finalUrl
                );
            }

            // เลื่อนหน้าจอกลับไปด้านบนหลัง Render
            if (scrollMode === 'top') {
                window.scrollTo({
                    top: 0,
                    behavior: 'auto'
                });
            }

            // ค้นหา Target อีกครั้งหลังจาก Render
            // เพื่อให้ได้ Element ตัวใหม่ในกรณีที่ใช้ outerHTML
            const renderedTarget = document.querySelector(targetSelector);

            // Bind หน้าหลักทั่ว Document หรือ Partial เฉพาะขอบเขตที่เลือก
            if (pageMeta !== null) {
                bindPageMeta(pageMeta, document);
                root.emit('spa:after-bind', {
                    url: finalUrl,
                    targetSelector: targetSelector,
                    operation: operation,
                    pageMeta: pageMeta
                });
            }
            if (partialMeta !== null && latestRequestIdByBindSelector.get(bindSelector) === requestId) {
                const bindScope = document.querySelector(bindSelector);
                if (!bindScope) {
                    throw new Error('SPA binding target not found: ' + bindSelector);
                }
                bindPageMeta(partialMeta, bindScope);
                root.emit('spa:after-bind', {
                    url: finalUrl,
                    targetSelector: targetSelector,
                    operation: operation,
                    pageMeta: null,
                    partialMeta: partialMeta
                });
            }

            // แจ้ง Event หลัง Render และ Binding พร้อม Target และ metadata ที่อ่านได้
            root.emit('spa:after-render', {
                url: finalUrl,
                targetSelector: targetSelector,
                trigger: trigger,
                target: renderedTarget,
                pageMeta: pageMeta,
                partialMeta: partialMeta,
                operation: operation
            });

            // แจ้ง Event เมื่อการเปลี่ยนหน้าสำเร็จ
            root.emit('spa:after-navigate', {
                url: finalUrl,
                targetSelector: targetSelector,
                trigger: trigger,
                operation: operation
            });

        } catch (error) {

            // ยอมรับปลายทางที่ middleware ยืนยันและอยู่ origin เดียวกันเท่านั้น
            if (error && error.authRedirect && latestRequestIdByTarget.get(targetSelector) === requestId) {
                let destination;
                try {
                    destination = new URL(error.authRedirect, error.authRedirectBase);
                } catch (urlError) {
                    if (!urlError || urlError.name !== 'TypeError') {
                        throw urlError;
                    }
                }
                if (destination && destination.origin === window.location.origin
                    && (destination.protocol === 'http:' || destination.protocol === 'https:')) {
                    error.cancelled = true;
                    window.location.assign(destination.href);
                    throw error;
                }
            }

            // ตรวจสอบว่า Request ถูกยกเลิกหรือไม่
            if (error && error.name === 'AbortError') {

                // แจ้ง Event เมื่อ Request ถูกยกเลิก
                root.emit('spa:abort', {
                    url: url,
                    targetSelector: targetSelector,
                    trigger: trigger
                });

                if (!['GET', 'HEAD'].includes(String(method).toUpperCase())) {
                    root.emit('spa:error', {
                        url: url,
                        targetSelector: targetSelector,
                        trigger: trigger,
                        message: errorMessage(error, method)
                    });
                }

                // เพิ่ม Property เพื่อระบุว่าเป็นการยกเลิก Request
                error.cancelled = true;

                // ส่ง Error กลับไปยังผู้เรียกใช้งาน
                throw error;
            }

            // แจ้ง Event เมื่อเกิดข้อผิดพลาดระหว่าง Request
            root.emit('spa:error', {
                url: url,
                targetSelector: targetSelector,
                trigger: trigger,
                status: error && error.status,
                message: errorMessage(error, method)
            });

            if (error && typeof error === 'object' && Object.isExtensible(error)) {
                error.spaNotified = true;
            }

            // ส่ง Error กลับไปยังผู้เรียกใช้งาน
            throw error;

        } finally {
            // ล้างเจ้าของ binding selector เฉพาะ Request ล่าสุด
            if (latestRequestIdByBindSelector.get(bindSelector) === requestId) {
                latestRequestIdByBindSelector.delete(bindSelector);
            }

            // ตรวจสอบว่า Request นี้ยังเป็นเจ้าของ Loading State หรือไม่
            // ป้องกัน Request เก่าปิด Loading ของ Request ใหม่
            if (loadingRequestIdBySelector.get(loadingSelector) === requestId) {

                // ลบ Request ID ออกจาก Loading Map
                loadingRequestIdBySelector.delete(loadingSelector);

                // ปิด Loading State
                root.setElementLoading(loadingSelector, false);
            }

            // ตรวจสอบว่า Request นี้ยังเป็นเจ้าของ Trigger หรือไม่
            // ป้องกัน Request เก่าเปิดใช้งาน Trigger ของ Request ใหม่
            if (trigger && triggerRequestId.get(trigger) === requestId) {

                // ลบ Request ID ออกจาก WeakMap
                triggerRequestId.delete(trigger);

                // เปิดใช้งาน Trigger กลับมาอีกครั้ง
                root.setTriggerDisabled(trigger, false);
            }
        }
    };

    // ส่ง Object หลักกลับไปยัง Window
    // เพื่อให้ไฟล์ JavaScript ส่วนอื่นของ SimpleBiz SPA เรียกใช้งานได้
    window.SimpleBizSpa = root;

})();
