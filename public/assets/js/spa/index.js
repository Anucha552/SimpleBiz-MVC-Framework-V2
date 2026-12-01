
/**
 * SimpleBiz SPA Bootstrap
 *
 * ไฟล์เริ่มต้นการทำงานของระบบ SPA (Single Page Application)
 * ของ SimpleBiz MVC Framework
 *
 * หน้าที่หลัก:
 * - ป้องกันการ Initialize ระบบ SPA ซ้ำ
 * - เริ่มต้นระบบ Router
 * - เริ่มต้นระบบ Form Handler
 * - ตรวจสอบสถานะ DOM ก่อนเริ่มต้นระบบ
 *
 * ไฟล์นี้ทำหน้าที่เป็นจุดเริ่มต้น (Entry Point)
 * สำหรับเรียกใช้งาน Module ต่าง ๆ ของระบบ SPA
 */
(function () {
    'use strict';


    // --------------------------------------------------
    // Prevent Duplicate Initialization
    // --------------------------------------------------

    // ตรวจสอบว่าระบบ SPA เคยเริ่มต้นทำงานไปแล้วหรือไม่
    //
    // ใช้ Global Flag บน window เพื่อป้องกัน
    // การลงทะเบียน Event Listener ซ้ำ
    //
    // หากเคย Initialize แล้ว ให้หยุดการทำงานทันที
    if (window.__simpleBizSpaBooted === true) {
        return;
    }

    // กำหนดสถานะว่าระบบ SPA เริ่มต้นทำงานแล้ว
    // เพื่อป้องกันการ Initialize ซ้ำในครั้งถัดไป
    window.__simpleBizSpaBooted = true;


    // --------------------------------------------------
    // Initialize SPA Root
    // --------------------------------------------------

    // อ้างอิง Object หลักของระบบ SPA
    // ซึ่งเก็บ Module และ Utility Functions ต่าง ๆ
    const root = window.SimpleBizSpa || {};


    // --------------------------------------------------
    // SPA Initialization
    // --------------------------------------------------

    /**
     * เริ่มต้นการทำงานของ Module ต่าง ๆ ภายในระบบ SPA
     *
     * Module ที่เรียกใช้งาน:
     *
     * 1. Router
     *    จัดการการเปลี่ยนหน้าเว็บโดยไม่ Reload Browser
     *
     * 2. Form Handler
     *    จัดการการ Submit Form ผ่านระบบ SPA
     *
     * ใช้ typeof ตรวจสอบว่าฟังก์ชันมีอยู่จริงหรือไม่
     * ก่อนเรียกใช้งาน เพื่อป้องกัน JavaScript Error
     * กรณี Module ยังไม่ได้โหลดหรือไม่ได้ติดตั้ง
     */
    function init() {

        // --------------------------------------------------
        // Initialize SPA Router
        // --------------------------------------------------

        // ตรวจสอบว่ามีฟังก์ชัน initRouter() หรือไม่
        if (typeof root.initRouter === 'function') {

            // เริ่มต้นระบบ Router
            // สำหรับจัดการ Link Navigation และ Browser History
            root.initRouter();
        }


        // --------------------------------------------------
        // Initialize SPA Form Handler
        // --------------------------------------------------

        // ตรวจสอบว่ามีฟังก์ชัน initFormHandler() หรือไม่
        if (typeof root.initFormHandler === 'function') {

            // เริ่มต้นระบบ Form Handler
            // สำหรับตรวจจับและจัดการ Form Submit ผ่าน SPA
            root.initFormHandler();
        }
    }


    // --------------------------------------------------
    // DOM Ready Detection
    // --------------------------------------------------

    // ตรวจสอบสถานะการโหลด HTML Document
    //
    // readyState มีสถานะสำคัญดังนี้:
    //
    // loading:
    // Browser กำลังอ่านและสร้าง HTML DOM
    //
    // interactive:
    // HTML DOM สร้างเสร็จแล้ว แต่ Resource บางส่วนอาจยังโหลดไม่เสร็จ
    //
    // complete:
    // หน้าเว็บและ Resource ต่าง ๆ โหลดเสร็จแล้ว

    if (document.readyState === 'loading') {

        // กรณี HTML Document ยังโหลดไม่เสร็จ
        // รอให้ DOMContentLoaded เกิดขึ้นก่อน
        // แล้วจึงเรียก init() เพื่อเริ่มต้นระบบ SPA
        document.addEventListener('DOMContentLoaded', init);

    } else {

        // กรณี HTML DOM พร้อมใช้งานแล้ว
        // สามารถเริ่มต้นระบบ SPA ได้ทันที
        init();
    }

})();
