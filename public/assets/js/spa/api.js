
/**
 * SimpleBiz SPA Public API
 *
 * API สาธารณะสำหรับจัดการระบบ SPA (Single Page Application)
 * ของ SimpleBiz MVC Framework
 *
 * หน้าที่หลัก:
 * - navigate() : เปลี่ยนหน้าเว็บโดยไม่ Reload หน้าเว็บ และบันทึก History
 * - load()     : โหลดเนื้อหาเข้ามาแสดงโดยไม่เปลี่ยน History
 * - on()       : ลงทะเบียน Event Listener สำหรับ SPA
 * - off()      : ยกเลิก Event Listener ของ SPA
 */
(function () {
    'use strict';

    // --------------------------------------------------
    // Initialize SPA Root
    // --------------------------------------------------

    // อ้างอิง Object หลักของระบบ SPA
    // หากยังไม่มี Object นี้ ให้สร้างเป็น Object ว่าง
    const root = window.SimpleBizSpa || {};

    // ตรวจสอบว่ามี Namespace SimpleBiz หรือไม่
    // หากยังไม่มี ให้สร้าง Object สำหรับเก็บ Public API
    window.SimpleBiz = window.SimpleBiz || {};


    // --------------------------------------------------
    // Event Helper
    // --------------------------------------------------

    /**
     * แปลงชื่อ Event ให้เป็นรูปแบบมาตรฐานของ SPA
     *
     * หากชื่อ Event มี Prefix "spa:" อยู่แล้ว
     * จะใช้ชื่อเดิมโดยไม่เปลี่ยนแปลง
     *
     * หากยังไม่มี Prefix จะเพิ่ม "spa:" เข้าไป
     *
     * ตัวอย่าง:
     * toEventName('loaded')    => 'spa:loaded'
     * toEventName('spa:loaded') => 'spa:loaded'
     *
     * @param {string} name ชื่อ Event
     * @returns {string} ชื่อ Event ที่ผ่านการจัดรูปแบบแล้ว
     */
    function toEventName(name) {
        return name.startsWith('spa:') ? name : 'spa:' + name;
    }


    // --------------------------------------------------
    // SimpleBiz SPA Public Router API
    // --------------------------------------------------

    /**
     * Router API สำหรับให้ส่วนอื่นของระบบเรียกใช้งาน SPA
     *
     * เปิดให้ Controller, View หรือ JavaScript ภายนอก
     * สามารถสั่งเปลี่ยนหน้าและจัดการ Event ของ SPA ได้
     */
    window.SimpleBiz.router = {

        /**
         * เปลี่ยนหน้าเว็บโดยไม่ Reload Browser
         *
         * ทำงานโดย:
         * 1. รับ URL ปลายทาง
         * 2. กำหนด Element เป้าหมายที่ต้องการเปลี่ยนเนื้อหา
         * 3. ส่ง HTTP GET Request ผ่าน performRequest()
         * 4. เปลี่ยนเนื้อหาภายใน Element เป้าหมาย
         * 5. เพิ่ม URL ใหม่ลงใน Browser History
         * 6. เลื่อนหน้าจอกลับไปด้านบนตามค่าเริ่มต้น
         *
         * Options:
         * - target  : CSS Selector ของ Element เป้าหมาย
         * - swap    : รูปแบบการเปลี่ยนเนื้อหา เช่น innerHTML
         * - replace : true = แทนที่ History ปัจจุบัน
         *             false = เพิ่ม History รายการใหม่
         * - scroll  : none = ไม่เลื่อนหน้าจอ
         *             ค่าอื่น = เลื่อนหน้าจอขึ้นด้านบน
         *
         * @param {string} url URL ปลายทางที่ต้องการเปลี่ยนหน้า
         * @param {Object} options ตัวเลือกเพิ่มเติม
         * @returns {Promise} ผลลัพธ์จาก performRequest()
         */
        navigate: function navigate(url, options) {

            // กำหนด Options ที่ได้รับ
            // หากไม่ได้ส่งเข้ามา ให้ใช้ Object ว่าง
            const opts = options || {};

            // กำหนด Element เป้าหมายที่ต้องการเปลี่ยนเนื้อหา
            // หากไม่ได้ระบุ จะใช้ Selector เริ่มต้นของระบบ SPA
            const targetSelector = opts.target || root.constants.defaultTargetSelector;

            // กำหนดรูปแบบการเปลี่ยนเนื้อหาภายใน Element
            // ค่าเริ่มต้นคือ innerHTML
            const swapMode = opts.swap || 'innerHTML';

            // ตรวจสอบว่าต้องการแทนที่ History ปัจจุบันหรือไม่
            // true  = ใช้ replaceState()
            // false = ใช้ pushState()
            const replaceHistory = opts.replace === true;

            // กำหนดรูปแบบการเลื่อนหน้าจอ
            // none = ไม่เลื่อนหน้าจอ
            // ค่าอื่น = เลื่อนกลับไปด้านบน
            const scrollMode = opts.scroll === 'none' ? 'none' : 'top';

            // ส่งคำขอไปยังระบบ SPA เพื่อดำเนินการเปลี่ยนหน้า
            return root.performRequest({

                // URL ปลายทางที่ต้องการโหลด
                url: url,

                // CSS Selector ของ Element ที่ต้องการเปลี่ยนเนื้อหา
                targetSelector: targetSelector,

                // รูปแบบการเปลี่ยนเนื้อหา
                swapMode: swapMode,

                // Element ที่ใช้แสดงสถานะ Loading
                loadingSelector: targetSelector,

                // รูปแบบการเลื่อนหน้าจอหลังโหลดเสร็จ
                scrollMode: scrollMode,

                // เพิ่ม URL ลงใน Browser History เมื่อไม่ได้ใช้ replace
                pushHistory: !replaceHistory,

                // แทนที่ URL ใน Browser History หากกำหนด replace = true
                replaceHistory: replaceHistory,

                pageNavigation: true,
                operation: 'navigation',

                // ใช้ HTTP GET สำหรับโหลดหน้าเว็บ
                method: 'GET'
            });
        },


        /**
         * โหลดเนื้อหาเข้ามาแสดงภายใน Element ที่กำหนด
         * โดยไม่เพิ่มหรือเปลี่ยนแปลง Browser History
         *
         * เหมาะสำหรับ:
         * - โหลดข้อมูลบางส่วนของหน้าเว็บ
         * - อัปเดตเนื้อหาภายใน Component
         * - โหลดเนื้อหาเพิ่มเติมโดยไม่เปลี่ยน URL
         *
         * Options:
         * - target : CSS Selector ของ Element เป้าหมาย
         * - swap   : รูปแบบการเปลี่ยนเนื้อหา
         * - scroll : top = เลื่อนหน้าจอขึ้นด้านบน
         *            ค่าอื่น = ไม่เลื่อนหน้าจอ
         *
         * @param {string} url URL ที่ต้องการโหลด
         * @param {Object} options ตัวเลือกเพิ่มเติม
         * @returns {Promise} ผลลัพธ์จาก performRequest()
         */
        load: function load(url, options) {

            // กำหนด Options ที่ได้รับ
            // หากไม่ได้ส่งเข้ามา ให้ใช้ Object ว่าง
            const opts = options || {};

            // กำหนด Element เป้าหมาย
            // หากไม่ได้ระบุ จะใช้ Selector เริ่มต้นของ SPA
            const targetSelector = opts.target || root.constants.defaultTargetSelector;

            // กำหนดรูปแบบการเปลี่ยนเนื้อหา
            // ค่าเริ่มต้นคือ innerHTML
            const swapMode = opts.swap || 'innerHTML';

            // กำหนดรูปแบบการเลื่อนหน้าจอ
            // หากระบุ top จะเลื่อนหน้าจอขึ้นด้านบน
            // ค่าอื่นจะไม่เปลี่ยนตำแหน่ง Scroll
            const scrollMode = opts.scroll === 'top' ? 'top' : 'none';

            // ส่งคำขอโหลดเนื้อหาผ่านระบบ SPA
            return root.performRequest({

                // URL ที่ต้องการโหลด
                url: url,

                // Element เป้าหมายที่ต้องการแสดงเนื้อหา
                targetSelector: targetSelector,

                // รูปแบบการเปลี่ยนเนื้อหา
                swapMode: swapMode,

                // Element ที่ใช้แสดงสถานะ Loading
                loadingSelector: targetSelector,

                // รูปแบบการเลื่อนหน้าจอ
                scrollMode: scrollMode,

                // ไม่เพิ่ม URL ใหม่ลงใน Browser History
                pushHistory: false,

                // ไม่แทนที่ URL ใน Browser History
                replaceHistory: false,

                operation: 'partial',

                // ใช้ HTTP GET สำหรับโหลดข้อมูล
                method: 'GET'
            });
        },


        /**
         * ลงทะเบียน Event Listener สำหรับ SPA
         *
         * ใช้สำหรับตรวจจับเหตุการณ์ที่เกิดขึ้นภายในระบบ SPA
         *
         * ตัวอย่าง:
         * SimpleBiz.router.on('loaded', function (event) {
         *     console.log('SPA Loaded', event.detail);
         * });
         *
         * สามารถใช้ชื่อ Event ได้ทั้งแบบ:
         * - loaded
         * - spa:loaded
         *
         * @param {string} name ชื่อ Event ที่ต้องการรับฟัง
         * @param {Function} callback ฟังก์ชันที่จะทำงานเมื่อเกิด Event
         */
        on: function on(name, callback) {

            // ลงทะเบียน Event Listener บน document
            // โดยแปลงชื่อ Event ให้เป็นรูปแบบมาตรฐานก่อน
            document.addEventListener(toEventName(name), callback);
        },


        /**
         * ยกเลิก Event Listener ที่เคยลงทะเบียนไว้
         *
         * ต้องส่งชื่อ Event และ callback ตัวเดิม
         * ที่เคยใช้ใน on() เพื่อให้สามารถยกเลิกได้
         *
         * ตัวอย่าง:
         * function handleLoaded(event) {
         *     console.log('SPA Loaded');
         * }
         *
         * SimpleBiz.router.on('loaded', handleLoaded);
         * SimpleBiz.router.off('loaded', handleLoaded);
         *
         * @param {string} name ชื่อ Event ที่ต้องการยกเลิก
         * @param {Function} callback ฟังก์ชันที่ต้องการยกเลิก
         */
        off: function off(name, callback) {

            // ยกเลิก Event Listener บน document
            // โดยใช้ชื่อ Event และ callback ที่ตรงกับตอนลงทะเบียน
            document.removeEventListener(toEventName(name), callback);
        }
    };

})();

