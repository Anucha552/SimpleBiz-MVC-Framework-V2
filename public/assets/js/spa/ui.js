
/**
 * SimpleBiz SPA UI Helpers
 *
 * จัดการองค์ประกอบ UI และพฤติกรรมการแสดงผลของเว็บไซต์
 * สำหรับ SimpleBiz SPA
 *
 * ความสามารถหลัก:
 * - Smooth Scroll: เลื่อนหน้าจอไปยัง Element ที่ต้องการอย่างนุ่มนวล
 * - Scroll Animations: แสดง Animation เมื่อ Element ปรากฏบนหน้าจอ
 * - Toast Helper: แสดงข้อความแจ้งเตือนให้ผู้ใช้งาน
 * - Re-init Hooks: เรียกใช้งาน UI ใหม่หลังจาก SPA Render
 *
 * การทำงาน:
 * - เริ่มต้น UI เมื่อ Browser โหลด DOM เสร็จ
 * - เรียกใช้งาน UI อีกครั้งหลังจาก SPA เปลี่ยนเนื้อหา
 * - แสดง Toast เมื่อเกิดข้อผิดพลาดจาก SPA
 *
 * Dependencies:
 * - Bootstrap 5 (Toast Component)
 * - IntersectionObserver API
 */
(function () {
    'use strict';

    /**
     * เริ่มต้นระบบ Scroll Animations
     *
     * ตรวจจับ Element ที่มี Class .animate-on-scroll
     * เมื่อ Element ปรากฏบนหน้าจอ จะเพิ่ม Class .fade-in-up
     * เพื่อแสดง Animation
     *
     * ใช้ IntersectionObserver แทนการตรวจจับ Scroll Event
     * เพื่อช่วยลดการทำงานที่ไม่จำเป็นของ Browser
     *
     * @returns {void}
     */
    function initScrollAnimations() {

        // กำหนดตัวเลือกสำหรับ IntersectionObserver
        const observerOptions = {

            // เริ่มทำงานเมื่อ Element ปรากฏในพื้นที่มองเห็นอย่างน้อย 10%
            threshold: 0.1,

            // ปรับขอบเขตการตรวจจับ
            // ลดพื้นที่ด้านล่างลง 50px เพื่อให้ Animation เริ่มก่อน Element เข้าสู่จอเต็มที่
            rootMargin: '0px 0px -50px 0px'
        };

        // สร้าง IntersectionObserver สำหรับตรวจจับ Element
        const observer = new IntersectionObserver(function (entries) {

            // วนตรวจสอบ Element ทั้งหมดที่มีการเปลี่ยนแปลงสถานะการมองเห็น
            entries.forEach(function (entry) {

                // ตรวจสอบว่า Element ปรากฏอยู่ในพื้นที่มองเห็นหรือไม่
                if (entry.isIntersecting) {

                    // เพิ่ม Class สำหรับแสดง Animation
                    entry.target.classList.add('fade-in-up');

                    // หยุดตรวจจับ Element นี้
                    // เนื่องจากต้องการให้ Animation ทำงานเพียงครั้งเดียว
                    observer.unobserve(entry.target);
                }
            });

        }, observerOptions);

        // ค้นหา Element ทั้งหมดที่ต้องการให้แสดง Animation
        document.querySelectorAll('.animate-on-scroll').forEach(function (el) {

            // ตรวจสอบว่า Element นี้เคยผูกกับระบบ Animation แล้วหรือไม่
            // ป้องกันการลงทะเบียนซ้ำเมื่อมีการเรียก init หลัง SPA Render
            if (el.dataset.animationBound === '1') {
                return;
            }

            // กำหนดสถานะว่า Element นี้ผ่านการลงทะเบียนแล้ว
            el.dataset.animationBound = '1';

            // เพิ่ม Element เข้าไปในระบบตรวจจับของ Observer
            observer.observe(el);
        });
    }

    /**
     * เริ่มต้นระบบ Smooth Scroll
     *
     * ตรวจจับ Link ที่มี href ขึ้นต้นด้วย #
     * เมื่อผู้ใช้งานคลิก Link ระบบจะเลื่อนไปยัง Element
     * ที่มี ID ตรงกับ href โดยใช้การเลื่อนแบบ Smooth
     *
     * ตัวอย่าง:
     * <a href="#about">เกี่ยวกับเรา</a>
     * <a href="#contact">ติดต่อเรา</a>
     *
     * @returns {void}
     */
    function initSmoothScroll() {

        // ค้นหา Link ทั้งหมดที่มี href เป็น Anchor Link
        document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {

            // ตรวจสอบว่า Link นี้เคยลงทะเบียน Smooth Scroll แล้วหรือไม่
            // ป้องกันการเพิ่ม Event Listener ซ้ำ
            if (anchor.dataset.smoothScrollBound === '1') {
                return;
            }

            // กำหนดสถานะว่า Link นี้ผ่านการลงทะเบียนแล้ว
            anchor.dataset.smoothScrollBound = '1';

            // เพิ่ม Click Event ให้กับ Anchor Link
            anchor.addEventListener('click', function (e) {

                // อ่านค่า href ของ Link ที่ถูกคลิก
                const href = this.getAttribute('href');

                // หาก href เป็นเพียง # โดยไม่มีเป้าหมาย
                // ให้หยุดการทำงานของ Smooth Scroll
                if (href === '#') {
                    return;
                }

                // ยกเลิกพฤติกรรมการเปลี่ยน URL ตามปกติของ Anchor Link
                e.preventDefault();

                // ค้นหา Element ที่มี Selector ตรงกับ href
                const target = document.querySelector(href);

                // ตรวจสอบว่าพบ Element เป้าหมายหรือไม่
                if (target) {

                    // เลื่อนหน้าจอไปยัง Element เป้าหมาย
                    target.scrollIntoView({

                        // กำหนดให้เลื่อนอย่างนุ่มนวล
                        behavior: 'smooth',

                        // จัดตำแหน่ง Element ให้อยู่ด้านบนของพื้นที่แสดงผล
                        block: 'start'
                    });
                }
            });
        });
    }

    /**
     * แสดง Toast Notification
     *
     * ใช้สำหรับแสดงข้อความแจ้งเตือนให้ผู้ใช้งาน
     * โดยใช้ Bootstrap 5 Toast Component
     *
     * ประเภทข้อความที่สามารถกำหนดได้ เช่น:
     * - success: แจ้งเตือนเมื่อดำเนินการสำเร็จ
     * - danger: แจ้งเตือนเมื่อเกิดข้อผิดพลาด
     * - warning: แจ้งเตือนคำเตือน
     * - info: แจ้งเตือนข้อมูลทั่วไป
     *
     * ตัวอย่าง:
     * showToast('บันทึกข้อมูลสำเร็จ', 'success');
     * showToast('ไม่สามารถโหลดข้อมูลได้', 'danger');
     *
     * @param {string} message - ข้อความที่ต้องการแสดง
     * @param {string} type - ประเภทของ Toast
     * @returns {void}
     */
    function showToast(message, type) {

        // กำหนดประเภทของ Toast
        // หากไม่ได้ระบุ จะใช้ success เป็นค่าเริ่มต้น
        const toastType = type || 'success';

        // สร้าง HTML สำหรับ Toast Notification
        // โดยใช้ Class ของ Bootstrap 5
        const toastHtml = [

            // กำหนด Container หลักของ Toast
            // bg- ใช้กำหนดสีพื้นหลังตามประเภทที่ระบุ
            '<div class="toast align-items-center text-white bg-' + toastType + ' border-0" role="alert" aria-live="assertive" aria-atomic="true">',

            // Container สำหรับจัดวางข้อความและปุ่มปิดในแนวนอน
            '<div class="d-flex">',

            // ส่วนแสดงข้อความแจ้งเตือน
            '<div class="toast-body"></div>',

            // ปุ่มสำหรับปิด Toast
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>',

            // ปิด Container แนวนอน
            '</div>',

            // ปิด Container หลักของ Toast
            '</div>'

        // รวม HTML ทุกส่วนให้เป็น String เดียว
        ].join('');

        // ค้นหา Container สำหรับจัดเก็บ Toast Notification
        let container = document.getElementById('toast-container');

        // ตรวจสอบว่ามี Toast Container อยู่ในหน้าเว็บแล้วหรือไม่
        if (!container) {

            // สร้าง Element ใหม่สำหรับจัดเก็บ Toast
            container = document.createElement('div');

            // กำหนด ID สำหรับใช้ค้นหา Container
            container.id = 'toast-container';

            // กำหนด Class ของ Bootstrap
            // position-fixed: กำหนดตำแหน่งแบบ Fixed
            // top-0: จัดให้อยู่ด้านบน
            // end-0: จัดให้อยู่ด้านขวา
            // p-3: กำหนดระยะห่างภายใน
            container.className = 'toast-container position-fixed top-0 end-0 p-3';

            // เพิ่ม Toast Container เข้าไปใน Body ของหน้าเว็บ
            document.body.appendChild(container);
        }

        // เพิ่ม HTML ของ Toast เข้าไปใน Container
        // ใช้ beforeend เพื่อเพิ่มต่อท้าย Toast ที่มีอยู่แล้ว
        container.insertAdjacentHTML('beforeend', toastHtml);

        // อ้างอิง Element ของ Toast ที่เพิ่งสร้างขึ้น
        const toastElement = container.lastElementChild;
        toastElement.querySelector('.toast-body').textContent = message;

        if (typeof bootstrap === 'undefined' || !bootstrap.Toast) {
            toastElement.classList.add('show');
            toastElement.querySelector('button').addEventListener('click', function () {
                toastElement.remove();
            });
            window.setTimeout(function () {
                toastElement.remove();
            }, 10000);
            return;
        }

        // สร้าง Bootstrap Toast Instance
        const toast = new bootstrap.Toast(toastElement);

        // สั่งให้ Toast แสดงผลบนหน้าจอ
        toast.show();

        // เพิ่ม Event Listener เมื่อ Toast ถูกซ่อนเรียบร้อยแล้ว
        toastElement.addEventListener('hidden.bs.toast', function () {

            // ลบ Toast Element ออกจาก DOM
            // เพื่อไม่ให้มี Element ที่ไม่ได้ใช้งานสะสมอยู่
            toastElement.remove();
        });
    }

    /**
     * เริ่มต้นระบบ Custom UI ทั้งหมด
     *
     * เรียกใช้งานฟังก์ชัน UI ที่ SimpleBiz SPA ต้องการ
     * หลังจากโหลดหน้าเว็บหรือมีการ Render เนื้อหาใหม่
     *
     * @returns {void}
     */
    function initCustomUi() {

        // เริ่มต้นระบบ Scroll Animations
        initScrollAnimations();

        // เริ่มต้นระบบ Smooth Scroll
        initSmoothScroll();
    }

    // สร้าง Public API สำหรับให้ JavaScript ส่วนอื่นเรียกใช้งาน
    window.SimpleBizSpaUI = {

        // ฟังก์ชันสำหรับเริ่มต้นระบบ UI ทั้งหมด
        init: initCustomUi,

        // ฟังก์ชันสำหรับแสดง Toast Notification
        showToast: showToast
    };

    // ลงทะเบียน DOMContentLoaded Event
    // ทำงานเมื่อ Browser โหลดและ Parse HTML เสร็จแล้ว
    document.addEventListener('DOMContentLoaded', function () {

        // เริ่มต้นระบบ Custom UI ครั้งแรก
        initCustomUi();
    });

    // ลงทะเบียน Event สำหรับ SPA หลังจาก Render เนื้อหาเสร็จ
    document.addEventListener('spa:after-render', function () {

        // เรียกใช้งาน UI อีกครั้ง
        // เพื่อให้ Element ที่เพิ่งโหลดเข้ามาใหม่สามารถใช้งาน UI ได้
        initCustomUi();
    });

    // ลงทะเบียน Event เมื่อ SPA เกิดข้อผิดพลาด
    document.addEventListener('spa:error', function (event) {

        // อ่านข้อความ Error จาก Event Detail
        // หากไม่มีข้อความ Error จะใช้ข้อความภาษาไทยเป็นค่าเริ่มต้น
        const message = (event.detail && event.detail.message)
            ? event.detail.message
            : 'เกิดข้อผิดพลาดในการโหลดข้อมูล';

        // แสดง Toast แจ้งเตือนข้อผิดพลาด
        showToast(message, 'danger');
    });

})();
