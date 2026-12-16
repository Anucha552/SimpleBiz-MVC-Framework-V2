<?php
/**
 * SpaOnlyMiddleware
 *
 * จุดประสงค์: จำกัดการเข้าถึงเฉพาะ Single Page Application (SPA) เท่านั้น
 */

namespace App\Middleware;

use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use App\Core\ErrorHandler;

class SpaOnlyMiddleware extends Middleware
{
    /**
     * กำหนดค่าเริ่มต้นหรือบริการที่ต้องการ
     * กรณีจะส่งพารามิเตอร์ตอนสร้าง Route ให้เพิ่มพารามิเตอร์ใน 
     * constructor และจัดการตามต้องการ
     */
    public function __construct()
    {
        // คุณสามารถเพิ่มการตั้งค่าเริ่มต้นหรือบริการที่ต้องการได้ที่นี่
    }

    /**
     * จัดการคำขอ
     *
     * @param Request|null $request
     * @return bool|Response คืนค่า true เพื่อดำเนินการต่อ, false เพื่อหยุด หรือ Response เพื่อส่งกลับทันที
     */
    public function handle(?Request $request = null): bool|Response
    {
        // ตรวจสอบว่าเป็นคำขอจาก SPA หรือไม่ ถ้าไม่ใช่จะส่งกลับ 404
        if ($request->isSpaRequest() === false) {
            return ErrorHandler::response(404);
        }

        return true;
    }

    /**
     * ทำงานหลังจากตัวควบคุมเสร็จสิ้น (post-processing)
     * จุดประสงค์: ใช้สำหรับ log, ปรับแต่ง response, หรือ cleanup หลังจบคำขอ
     * 
     * @param Request|null $request คำขอที่ส่งเข้ามา
     * @param Response|string|null $response ผลลัพธ์จาก controller (ถ้ามี)
     * @return Response|string|null ส่งคืน response เดิมหรือ response ใหม่ (ถ้ามี)
     */
    public function after(?Request $request = null, Response|string|null $response = null): Response|string|null
    {
        return $response;
    }

}