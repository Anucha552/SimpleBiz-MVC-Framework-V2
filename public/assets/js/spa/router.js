
/**
 * SimpleBiz SPA Router (link + popstate)
 *
 * จัดการระบบ Routing สำหรับ Single Page Application (SPA)
 *
 * หน้าที่หลัก:
 * - ตรวจจับการคลิก Link ภายในเว็บไซต์
 * - เปลี่ยนหน้าโดยไม่ต้อง Reload Browser ทั้งหน้า
 * - รองรับการกำหนด Target และ Swap Mode ผ่าน HTML Attributes
 * - รองรับการเปลี่ยน URL ผ่าน Browser History API
 * - รองรับปุ่ม Back และ Forward ของ Browser
 * - รองรับ binding แบบระบุขอบเขตสำหรับ data-spa-load
 * - แจ้งข้อผิดพลาดจากการคลิกลิงก์ผ่าน spa:error
 * - ใช้ MPA เมื่อ Back/Forward ไม่สามารถโหลดผ่าน SPA ได้
 *
 * ทำงานร่วมกับ:
 * - SimpleBiz SPA Loader
 * - SimpleBiz SPA Core Utilities
 */
(function () {
    'use strict';

    // เรียกใช้งาน Object หลักของ SimpleBiz SPA
    // หากยังไม่มี Object นี้ จะสร้าง Object เปล่าขึ้นมา
    const root = window.SimpleBizSpa || {};

    /**
     * เปลี่ยนกลับไปใช้รูปแบบ MPA (Multi Page Application)
     *
     * ใช้เมื่อ Back/Forward โหลดหน้าไม่สำเร็จและ request ไม่ถูกยกเลิก
     * โดยสั่งให้ Browser โหลด URL ปัจจุบันใหม่ตามปกติ
     *
     * @param {string} url - URL ที่ต้องการเปิด
     */
    function fallbackToMpa(url) {

        // เปลี่ยน URL และโหลดหน้าเว็บใหม่ทั้งหน้า
        window.location.assign(url);
    }

    /**
     * จัดการการคลิก Link ที่ต้องการให้ทำงานผ่าน SPA
     *
     * ขั้นตอนการทำงาน:
     * 1. อ่าน URL จาก Link
     * 2. ตรวจสอบการตั้งค่า SPA Attributes
     * 3. อ่าน Target Selector และ Swap Mode
     * 4. กำหนดรูปแบบ Scroll และ Loading
     * 5. ส่ง Request ไปยัง SPA Loader
     *
     * @param {HTMLAnchorElement} anchor - Link ที่ผู้ใช้คลิก
     * @returns {Promise<void>}
     */
    async function handleSpaLink(anchor) {

        // อ่าน URL จาก href ของ Link
        // รองรับทั้ง Relative URL และ Absolute URL
        const url = new URL(
            anchor.getAttribute('href'),
            window.location.href
        ).toString();

        // ตรวจสอบว่ามี Attribute data-spa-load หรือไม่
        // ใช้สำหรับโหลดเนื้อหาเฉพาะส่วนโดยไม่เปลี่ยน Browser History
        const isPartialLoad = anchor.hasAttribute('data-spa-load');

        // ตรวจสอบว่ามี Attribute data-spa-replace หรือไม่
        // ใช้สำหรับแทนที่รายการ URL ปัจจุบันใน Browser History
        const replaceHistory = anchor.hasAttribute('data-spa-replace');

        // อ่าน CSS Selector ของ Element เป้าหมาย
        // หากไม่ได้กำหนด จะใช้ค่าเริ่มต้นของระบบ
        const targetSelector = root.getTargetSelector(anchor);

        // อ่านรูปแบบการแทนที่ HTML
        // เช่น innerHTML, outerHTML, beforebegin และ afterend
        const swapMode = root.getSwapMode(anchor);

        // อ่านรูปแบบการเลื่อน Scroll หลังจากโหลดเนื้อหา
        // โดยพิจารณาจาก Attribute ของ Link และรูปแบบการโหลด
        const scrollMode = root.getScrollMode(anchor, isPartialLoad);

        // อ่าน CSS Selector ของ Element ที่ต้องการแสดง Loading
        // หากไม่ได้กำหนด จะใช้ Target Selector เป็นค่าเริ่มต้น
        const loadingSelector = root.getLoadingSelector(
            anchor,
            targetSelector
        );

        // ส่งข้อมูลไปยัง SPA Loader เพื่อดำเนินการ Request
        await root.performRequest({

            // URL ปลายทางที่ต้องการโหลด
            url: url,

            // Element ที่เป็นตัวเริ่มต้น Request
            trigger: anchor,

            // Element ที่ต้องการนำ HTML มาแสดง
            targetSelector: targetSelector,

            // รูปแบบการแทนที่ HTML
            swapMode: swapMode,

            // Element ที่ต้องการแสดงสถานะ Loading
            loadingSelector: loadingSelector,

            // รูปแบบการเลื่อน Scroll
            scrollMode: scrollMode,

            // เพิ่ม URL ใหม่ใน Browser History
            // เฉพาะกรณีที่ไม่ใช่ Partial Load และไม่ได้ใช้ Replace
            pushHistory: !isPartialLoad && !replaceHistory,

            // แทนที่ URL ปัจจุบันใน Browser History
            // เฉพาะกรณีที่ไม่ใช่ Partial Load และมี data-spa-replace
            replaceHistory: !isPartialLoad && replaceHistory,

            // ระบุชนิดการทำงานให้ loader เลือกจัดการ metadata
            pageNavigation: !isPartialLoad,
            operation: isPartialLoad ? 'partial' : 'navigation',

            // Partial load เลือกขอบเขต binding ได้ผ่าน data-spa-bind
            bindSelector: isPartialLoad ? anchor.getAttribute('data-spa-bind') : null,

            // ใช้ GET สำหรับการโหลดหน้าเว็บผ่าน Link
            method: 'GET'
        });
    }

    /**
     * จัดการ Event เมื่อมีการคลิกภายใน Document
     *
     * ใช้ Event Delegation โดยติด Event Listener
     * ไว้ที่ Document เพียงจุดเดียว
     *
     * ทำให้สามารถตรวจจับ Link ที่ถูกสร้างขึ้นใหม่
     * หลังจาก SPA Render เนื้อหาได้ด้วย
     *
     * @param {MouseEvent} event - Click Event
     */
    function onDocumentClick(event) {

        // ค้นหา Element <a> ที่ถูกคลิก
        // closest() ช่วยให้คลิก Element ภายใน Link ก็ตรวจจับ Link ได้
        const anchor = event.target.closest('a');

        // ตรวจสอบว่าเป็น Link ที่ต้องการข้ามการทำงานของ SPA หรือไม่
        // เช่น External Link, Download, Target Blank หรือ Link ที่ถูกยกเว้น
        if (!anchor || root.shouldBypassLink(anchor, event)) {
            return;
        }

        // ตรวจสอบว่าต้องการให้ผู้ใช้ยืนยันก่อนเปลี่ยนหน้าหรือไม่
        // เช่น การออกจากหน้าเว็บที่ยังมีข้อมูลไม่ได้บันทึก
        if (!root.confirmAction(anchor)) {
            event.preventDefault();
            event.stopPropagation();
            return;
        }

        // ยกเลิกพฤติกรรมปกติของ Link
        // เพื่อป้องกัน Browser Reload หน้าเว็บ
        event.preventDefault();

        // แจ้ง error ที่ loader ยังไม่ได้แจ้ง โดยไม่โหลดหน้าใหม่
        handleSpaLink(anchor).catch(function (error) {
            if (!error || (!error.cancelled && !error.spaNotified)) {
                root.emit('spa:error', {
                    trigger: anchor,
                    message: 'ไม่สามารถโหลดหน้าได้ กรุณาลองใหม่อีกครั้ง'
                });
            }
        });
    }

    /**
     * จัดการ Browser History เมื่อผู้ใช้กด Back หรือ Forward
     *
     * Event popstate จะทำงานเมื่อ Browser History เปลี่ยนแปลง
     * โดยไม่จำเป็นต้องมีการ Reload หน้าเว็บ
     *
     * ขั้นตอนการทำงาน:
     * 1. อ่าน State จาก Browser History
     * 2. ตรวจสอบว่าเป็น History ที่สร้างโดย SPA หรือไม่
     * 3. โหลด HTML จาก URL ปัจจุบัน
     * 4. นำเนื้อหามาแสดงใน Target Element
     * 5. อัปเดตหน้าเว็บโดยไม่เพิ่ม History ใหม่
     */
    function onPopState() {

        // อ่านข้อมูล State ของ History ปัจจุบัน
        const state = window.history.state;

        // ตรวจสอบว่า History นี้ถูกจัดการโดย SPA หรือไม่
        // หากไม่มี State หรือไม่ได้กำหนด spa เป็น true
        // จะไม่ดำเนินการโหลดหน้าเว็บผ่าน SPA
        if (!state || state.spa !== true) {
            return;
        }

        // เรียกใช้งาน SPA Loader เพื่อโหลดเนื้อหาของ URL ปัจจุบัน
        root.performRequest({

            // ใช้ URL ปัจจุบันจาก Browser Address Bar
            url: window.location.href,

            // ใช้ Target Selector ที่บันทึกไว้ใน History
            // หากไม่มีข้อมูล จะใช้ Target Selector เริ่มต้น
            targetSelector: state.targetSelector || root.constants.defaultTargetSelector,

            // ใช้ innerHTML เพื่อแทนที่เนื้อหาภายใน Element
            swapMode: 'innerHTML',

            // กำหนด Element สำหรับแสดง Loading
            loadingSelector: state.targetSelector || root.constants.defaultTargetSelector,

            // เลื่อนหน้าจอกลับไปด้านบนหลังโหลดเสร็จ
            scrollMode: 'top',

            // ใช้ replaceHistory เพื่อไม่สร้าง History ซ้ำ
            // เนื่องจาก Browser ได้เปลี่ยน History ไปแล้ว
            replaceHistory: true,

            // ไม่เพิ่ม History ใหม่
            pushHistory: false,

            // ให้ loader จัดการ metadata ตามเงื่อนไขการเปลี่ยนหน้าหลัก
            pageNavigation: true,
            operation: 'history',

            // ใช้ GET เพื่อโหลด HTML จาก Server
            method: 'GET'

        }).catch(function (error) {

            // หาก Request ถูกยกเลิก ไม่ต้องดำเนินการเพิ่มเติม
            if (error && error.cancelled) {
                return;
            }

            // หากไม่สามารถโหลดหน้าเว็บผ่าน SPA ได้
            // ให้ Browser โหลด URL ปัจจุบันใหม่แบบ MPA
            fallbackToMpa(window.location.href);
        });
    }

    /**
     * เริ่มต้นการทำงานของ SimpleBiz SPA Router
     *
     * หน้าที่:
     * - ลงทะเบียน Click Event สำหรับตรวจจับ Link
     * - ลงทะเบียน PopState Event สำหรับ Back / Forward
     * - กำหนด History State เริ่มต้นของ SPA
     *
     * ควรเรียกใช้งานฟังก์ชันนี้เพียงครั้งเดียว
     * หลังจากโหลด JavaScript ของ SimpleBiz SPA ครบแล้ว
     *
     * @returns {void}
     */
    root.initRouter = function initRouter() {

        // ลงทะเบียน Click Event ที่ Document
        // เพื่อให้ SPA สามารถตรวจจับการคลิก Link ทั่วทั้งเว็บไซต์
        document.addEventListener('click', onDocumentClick);

        // ลงทะเบียน PopState Event ที่ Window
        // เพื่อรองรับปุ่ม Back และ Forward ของ Browser
        window.addEventListener('popstate', onPopState);

        // ตรวจสอบว่า History ปัจจุบันมี SPA State หรือยัง
        // หากยังไม่มี ให้กำหนด State เริ่มต้น
        if (!window.history.state || window.history.state.spa !== true) {

            // บันทึกข้อมูล History เริ่มต้นของ SPA
            // ใช้ replaceState เพื่อไม่เพิ่มรายการ History ใหม่
            window.history.replaceState(
                {
                    // ระบุว่า History นี้ถูกจัดการโดย SPA
                    spa: true,

                    // บันทึก URL ปัจจุบัน
                    url: window.location.href,

                    // บันทึก Target Selector เริ่มต้นของระบบ
                    targetSelector: root.constants.defaultTargetSelector
                },
                '',
                window.location.href
            );
        }
    };

    // นำ Object SimpleBiz SPA กลับไปผูกไว้กับ Window
    // เพื่อให้ JavaScript Module อื่นสามารถเรียกใช้งาน Router ได้
    window.SimpleBizSpa = root;

})();
