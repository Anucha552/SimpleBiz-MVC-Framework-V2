
/**
 * SimpleBiz SPA Form Handler
 *
 * ระบบจัดการการส่งข้อมูล HTML Form ผ่าน SPA
 * ของ SimpleBiz MVC Framework
 *
 * หน้าที่หลัก:
 * - handleSpaForm()    : จัดการการส่งข้อมูล Form ผ่าน SPA
 * - onDocumentSubmit() : ตรวจจับเหตุการณ์ Submit ของ Form
 * - initFormHandler()  : เริ่มต้นระบบดักจับ Form Submit
 *
 * ความสามารถ:
 * - รองรับ HTTP GET และ Method อื่น ๆ
 * - รองรับการส่งข้อมูลด้วย FormData
 * - รองรับ CSRF Token
 * - รองรับการกำหนด Target และ Swap Mode
 * - รองรับ Loading และ Scroll Behavior
 * - รองรับการยืนยันก่อน Submit
 * - ป้องกันการ Submit ซ้ำ
 * - รองรับการ Reset Form หลังส่งข้อมูลสำเร็จ
 */
(function () {
    'use strict';

    // --------------------------------------------------
    // Initialize SPA Root
    // --------------------------------------------------

    // อ้างอิง Object หลักของระบบ SPA
    // เพื่อเรียกใช้งาน Core Utilities และ Request Handler
    const root = window.SimpleBizSpa || {};


    // --------------------------------------------------
    // SPA Form Submission Handler
    // --------------------------------------------------

    /**
     * จัดการส่งข้อมูล HTML Form ผ่านระบบ SPA
     *
     * ขั้นตอนการทำงาน:
     * 1. อ่าน HTTP Method และ URL ปลายทางจาก Form
     * 2. อ่านค่าการตั้งค่า SPA จาก Form Attributes
     * 3. รวบรวมข้อมูล Form ด้วย FormData
     * 4. ตรวจสอบ HTTP Method
     * 5. หากเป็น GET จะนำข้อมูลไปต่อท้าย URL ในรูปแบบ Query String
     * 6. หากเป็น Method อื่น จะส่งข้อมูลผ่าน Request Body
     * 7. เพิ่ม CSRF Token สำหรับป้องกัน CSRF
     * 8. ส่ง Request ผ่าน performRequest()
     * 9. Reset Form หากกำหนด data-spa-reset
     *
     * @param {HTMLFormElement} form Form ที่ต้องการส่งข้อมูล
     * @returns {Promise<void>} Promise เมื่อดำเนินการเสร็จสิ้น
     */
    async function handleSpaForm(form) {

        // --------------------------------------------------
        // Read Form Configuration
        // --------------------------------------------------

        // อ่าน HTTP Method จาก Attribute method
        // หากไม่ได้กำหนด จะใช้ GET เป็นค่าเริ่มต้น
        // แปลงเป็นตัวพิมพ์ใหญ่เพื่อให้ตรวจสอบได้ง่าย
        const method = (form.getAttribute('method') || 'GET').toUpperCase();

        // อ่าน URL ปลายทางจาก Attribute action
        // หากไม่ได้กำหนด จะใช้ URL ปัจจุบันของ Browser
        const action = form.getAttribute('action') || window.location.href;

        // กำหนด Element เป้าหมายสำหรับแสดงผลลัพธ์จาก Server
        // อ่านค่าจาก data-spa-target หรือใช้ค่าเริ่มต้นของระบบ
        const targetSelector = root.getTargetSelector(form);

        // กำหนดรูปแบบการเปลี่ยนเนื้อหา DOM
        // เช่น innerHTML, outerHTML, beforebegin และ afterend
        const swapMode = root.getSwapMode(form);

        // กำหนด Element สำหรับแสดงสถานะ Loading
        // หากไม่ได้กำหนด จะใช้ Element เป้าหมายแทน
        const loadingSelector = root.getLoadingSelector(form, targetSelector);

        // กำหนดรูปแบบการเลื่อนหน้าจอหลัง Request เสร็จสิ้น
        // สำหรับ Form ในที่นี้กำหนดให้เป็น Full Navigation
        const scrollMode = root.getScrollMode(form, false);

        // ตรวจสอบว่าต้องการแทนที่ URL ใน Browser History หรือไม่
        // หากมี data-spa-replace จะใช้ replaceState()
        const replaceHistory = form.hasAttribute('data-spa-replace');

        // ตรวจสอบว่าต้องการ Reset Form หลังส่งข้อมูลสำเร็จหรือไม่
        const shouldReset = form.hasAttribute('data-spa-reset');


        // --------------------------------------------------
        // Collect Form Data
        // --------------------------------------------------

        // รวบรวมข้อมูลทั้งหมดจาก Form
        // รองรับ Input, Select, Textarea และไฟล์ที่แนบมา
        const formData = new FormData(form);


        // --------------------------------------------------
        // Handle GET Request
        // --------------------------------------------------

        // ตรวจสอบว่า Form ใช้ HTTP GET หรือไม่
        if (method === 'GET') {

            // สร้าง URL Object จาก Action
            // รองรับทั้ง Absolute URL และ Relative URL
            const url = new URL(action, window.location.href);

            // สร้าง Object สำหรับจัดการ Query String
            const params = new URLSearchParams();

            // วนลูปอ่านข้อมูลทั้งหมดจาก FormData
            formData.forEach(function (value, key) {

                // GET Request จะนำเฉพาะข้อมูลประเภท String
                // ไปสร้างเป็น Query Parameters
                // ไม่รวมข้อมูลประเภท File
                if (typeof value === 'string') {

                    // เพิ่มชื่อ Field และค่าเข้าไปใน Query Parameters
                    // รองรับ Field ที่มีชื่อซ้ำกัน
                    params.append(key, value);
                }
            });

            // กำหนด Query String ให้กับ URL
            // ตัวอย่าง: /products?keyword=phone&category=1
            url.search = params.toString();


            // --------------------------------------------------
            // Execute GET Request
            // --------------------------------------------------

            // ส่ง Request ผ่านระบบ SPA
            // โดยไม่ต้อง Reload หน้าเว็บ
            await root.performRequest({

                // URL พร้อม Query String ที่สร้างจาก FormData
                url: url.toString(),

                // ระบุ Form ที่เป็นตัวเริ่มต้น Request
                // เพื่อให้ Request Handler สามารถจัดการสถานะ Form ได้
                trigger: form,

                // Element เป้าหมายสำหรับแสดงเนื้อหา
                targetSelector: targetSelector,

                // รูปแบบการเปลี่ยนเนื้อหา DOM
                swapMode: swapMode,

                // Element สำหรับแสดงสถานะ Loading
                loadingSelector: loadingSelector,

                // รูปแบบการเลื่อนหน้าจอ
                scrollMode: scrollMode,

                // เพิ่ม URL ใหม่ลงใน Browser History
                // เมื่อไม่ได้กำหนดให้แทนที่ History เดิม
                pushHistory: !replaceHistory,

                // กำหนดการแทนที่ URL ใน Browser History
                replaceHistory: replaceHistory,

                // ใช้ HTTP GET
                method: 'GET'
            });

            // จบการทำงานของ GET Request
            // ไม่ต้องดำเนินการส่วน POST หรือ Request Body ต่อ
            return;
        }


        // --------------------------------------------------
        // Handle CSRF Token
        // --------------------------------------------------

        // สร้าง Object สำหรับเก็บ HTTP Headers เพิ่มเติม
        const headers = {};

        // อ่าน CSRF Token จาก Meta Tag ภายในหน้า HTML
        const csrfToken = root.getCsrfToken();

        // หากพบ CSRF Token ให้เพิ่มลงใน HTTP Headers
        // เพื่อส่งไปตรวจสอบกับฝั่ง Server
        if (csrfToken) {
            headers['X-CSRF-TOKEN'] = csrfToken;
        }


        // --------------------------------------------------
        // Execute Non-GET Request
        // --------------------------------------------------

        // สำหรับ HTTP Method อื่น เช่น POST, PUT, PATCH และ DELETE
        // จะส่งข้อมูล FormData ผ่าน Request Body
        await root.performRequest({

            // URL ปลายทางที่กำหนดใน Form Action
            url: action,

            // ระบุ Form ที่เป็นตัวเริ่มต้น Request
            trigger: form,

            // Element เป้าหมายสำหรับแสดงผลลัพธ์
            targetSelector: targetSelector,

            // รูปแบบการเปลี่ยนเนื้อหา DOM
            swapMode: swapMode,

            // Element สำหรับแสดงสถานะ Loading
            loadingSelector: loadingSelector,

            // รูปแบบการเลื่อนหน้าจอ
            scrollMode: scrollMode,

            // เพิ่ม URL ใหม่ลงใน Browser History
            pushHistory: !replaceHistory,

            // กำหนดการแทนที่ URL ใน Browser History
            replaceHistory: replaceHistory,

            // HTTP Method ที่อ่านมาจาก Form
            method: method,

            // ส่งข้อมูล Form ผ่าน Request Body
            // FormData รองรับข้อมูลทั่วไปและไฟล์
            body: formData,

            // HTTP Headers เพิ่มเติม เช่น CSRF Token
            headers: headers
        });


        // --------------------------------------------------
        // Reset Form After Successful Request
        // --------------------------------------------------

        // ตรวจสอบว่าผู้ใช้กำหนด data-spa-reset หรือไม่
        if (shouldReset) {

            // ล้างค่าข้อมูลทั้งหมดภายใน Form
            // จะทำงานเมื่อ performRequest() สำเร็จเท่านั้น
            form.reset();
        }
    }


    // --------------------------------------------------
    // Document Submit Event Handler
    // --------------------------------------------------

    /**
     * ตรวจจับเหตุการณ์ Submit ของ HTML Form
     *
     * ใช้ Event Delegation โดยลงทะเบียน Event ไว้ที่ document
     * ทำให้สามารถตรวจจับ Form ที่ถูกเพิ่มเข้ามาภายหลังได้
     *
     * เงื่อนไขการทำงาน:
     * 1. ต้องเป็น HTMLFormElement
     * 2. ต้องมี Attribute data-spa-form
     * 3. ต้องผ่านการยืนยันจาก confirmAction()
     * 4. ต้องไม่อยู่ในสถานะกำลังส่งข้อมูล
     * 5. ป้องกัน Browser Submit แบบปกติ
     * 6. เรียก handleSpaForm() เพื่อส่งข้อมูลผ่าน SPA
     *
     * @param {SubmitEvent} event เหตุการณ์ Submit ของ Form
     */
    function onDocumentSubmit(event) {

        // อ่าน Element ที่เป็นต้นเหตุของ Submit Event
        const form = event.target;


        // --------------------------------------------------
        // Validate Form Element
        // --------------------------------------------------

        // ตรวจสอบว่า Element เป็น HTML Form จริงหรือไม่
        // และต้องมี Attribute data-spa-form
        //
        // หากไม่ผ่านเงื่อนไข จะปล่อยให้ Browser
        // จัดการ Form Submit ตามปกติ
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-spa-form')) {
            return;
        }


        // --------------------------------------------------
        // Confirmation Before Submit
        // --------------------------------------------------

        // ตรวจสอบว่าต้องแสดงหน้าต่างยืนยันก่อนส่งข้อมูลหรือไม่
        //
        // หากผู้ใช้กดยกเลิก จะหยุดการทำงาน
        // และไม่เรียก preventDefault()
        if (!root.confirmAction(form)) {
            event.preventDefault();
            event.stopPropagation();
            return;
        }


        // --------------------------------------------------
        // Prevent Default Form Submission
        // --------------------------------------------------

        // ยกเลิกพฤติกรรม Submit ปกติของ Browser
        // เพื่อให้ระบบ SPA เข้ามาจัดการการส่งข้อมูลแทน
        event.preventDefault();


        // --------------------------------------------------
        // Prevent Duplicate Form Submission
        // --------------------------------------------------

        // ตรวจสอบว่า Form กำลังส่งข้อมูลอยู่หรือไม่
        // ป้องกันการ Submit ซ้ำจากการคลิกหลายครั้ง
        if (form.getAttribute('data-spa-busy') === '1') {
            return;
        }

        // กำหนดสถานะให้ Form เป็นกำลังส่งข้อมูล
        // เพื่อป้องกันการ Submit ซ้ำในระหว่าง Request
        form.setAttribute('data-spa-busy', '1');


        // --------------------------------------------------
        // Execute SPA Form Request
        // --------------------------------------------------

        // เรียกใช้ handleSpaForm() เพื่อส่งข้อมูลผ่าน SPA
        handleSpaForm(form)

            // --------------------------------------------------
            // Error Handling
            // --------------------------------------------------

            .catch(function (error) {

                // หาก Request ถูกยกเลิกโดยระบบ SPA
                // จะไม่ดำเนินการ Fallback ไปยัง Form Submit ปกติ
                if (error && error.cancelled) {
                    return;
                }

                // หากเกิดข้อผิดพลาดระหว่าง SPA Request
                // ให้ส่ง Form แบบปกติผ่าน Browser แทน
                //
                // form.submit() จะส่งข้อมูลโดยตรง
                // และไม่เรียก Submit Event นี้ซ้ำ
                form.submit();
            })


            // --------------------------------------------------
            // Cleanup After Request
            // --------------------------------------------------

            .finally(function () {

                // ลบสถานะกำลังส่งข้อมูลออกจาก Form
                // เพื่อให้สามารถ Submit ได้อีกครั้ง
                //
                // ทำงานทั้งกรณี Request สำเร็จ ล้มเหลว หรือถูกยกเลิก
                form.removeAttribute('data-spa-busy');
            });
    }


    // --------------------------------------------------
    // Initialize SPA Form Handler
    // --------------------------------------------------

    /**
     * เริ่มต้นระบบ SPA Form Handler
     *
     * ลงทะเบียน Submit Event Listener ที่ document
     * เพื่อให้ระบบสามารถตรวจจับ Form ที่มี data-spa-form
     *
     * ควรเรียกใช้งานเมื่อเริ่มต้นระบบ SPA
     *
     * ตัวอย่าง:
     * root.initFormHandler();
     */
    root.initFormHandler = function initFormHandler() {

        // ลงทะเบียน Event Listener สำหรับตรวจจับ Form Submit
        // ใช้ Event Delegation เพื่อรองรับ Form ที่ถูกสร้างภายหลัง
        document.addEventListener('submit', onDocumentSubmit);
    };


    // --------------------------------------------------
    // Expose SPA Form Handler
    // --------------------------------------------------

    // นำ Object root ไปผูกไว้กับ window
    // เพื่อให้ไฟล์ JavaScript ส่วนอื่นสามารถเรียกใช้งานได้
    //
    // ตัวอย่าง:
    // window.SimpleBizSpa.initFormHandler();
    window.SimpleBizSpa = root;

})();
