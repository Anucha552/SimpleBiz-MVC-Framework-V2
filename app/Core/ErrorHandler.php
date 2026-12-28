<?php
/**
 * คราส ErrorHandler สำหรับจัดการข้อผิดพลาด
 * 
 * จุดประสงค์: จัดการข้อผิดพลาดทั้งหมดในแอปพลิเคชัน
 * ErrorHandler ควรใช้กับอะไร: เมื่อคุณต้องการสร้างการตอบกลับข้อผิดพลาดในรูปแบบ HTML หรือ JSON ขึ้นอยู่กับประเภทคำขอ
 * 
 * ฟีเจอร์หลัก:
 * - สร้างการตอบกลับข้อผิดพลาดในรูปแบบ HTML สำหรับเว็บ
 * - สร้างการตอบกลับข้อผิดพลาดในรูปแบบ JSON สำหรับ API
 * - รองรับรหัสข้อผิดพลาดทั่วไป: 404, 403, 405, 500, 503
 * - แสดงหน้าข้อผิดพลาดที่กำหนดเองหากมี
 * 
 * ตัวอย่างการใช้งานโดยรวม:
 * ```php
 * return ErrorHandler::response(404, 'ไม่พบหน้า');
 * ```
 */

namespace App\Core;

use App\Core\Response;

class ErrorHandler
{
    /**
     * กำหนดว่าอยู่ในโหมด production หรือไม่
     */
    private static bool $production = true;

    /**
     * กำหนดว่าอยู่ในโหมด debug หรือไม่
     */
    private static bool $debug = false;

    /**
     * ตรวจสอบว่ามีการกำหนดค่า ErrorHandler หรือไม่
     */
    private static bool $configured = false;

    /**
     * เก็บคำขอปัจจุบัน
     */
    private static ?Request $request = null;

    /**
     * ตรวจสอบว่าควรส่ง Error Response เป็น JSON หรือ HTML
     *
     * ใช้กฎ APP_MODE จาก Request เพื่อลดการเขียนเงื่อนไขซ้ำ
     *
     * @return bool true = JSON, false = HTML
     */
    private static function isApiRequest(): bool
    {
        return Request::isApiRequest();
    }

    /**
     * ลงทะเบียน handler สำหรับ PHP error, exception และ fatal error
     * จุดประสงค์: บันทึกข้อผิดพลาดที่ไม่ได้จัดการและส่ง response เมื่อคำขอล้มเหลว
     * ใน production warning จะถูกบันทึกและทำงานต่อ ส่วน development เปลี่ยนเป็น exception
     * error ที่ถูก suppress หรือปิดใน error_reporting จะไม่ถูกจัดการ
     * ตัวอย่างการใช้งาน:
     * ```php
     * ErrorHandler::register();
     * ```
     *
     * @return void ไม่มีค่าที่ส่งกลับ
     */
    public static function register(): void
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            if (!self::$production || in_array($severity, [E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
                throw new \ErrorException($message, 0, $severity, $file, $line);
            }

            self::log('application.warning', [
                'severity' => $severity,
                'message' => $message,
                'file' => $file,
                'line' => $line,
            ]);
            return true;
        });

        set_exception_handler(static function (\Throwable $e): void {
            self::log('application.exception', [
                'type' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            self::sendUnhandled(get_class($e), $e->getMessage(), $e->getFile(), $e->getLine());
        });

        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if (!$error || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                return;
            }

            self::log('application.fatal', [
                'type' => $error['type'],
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line'],
            ]);
            $type = [
                E_ERROR => 'E_ERROR',
                E_PARSE => 'E_PARSE',
                E_CORE_ERROR => 'E_CORE_ERROR',
                E_COMPILE_ERROR => 'E_COMPILE_ERROR',
            ][$error['type']];
            self::sendUnhandled($type, $error['message'], $error['file'], $error['line']);
        });
    }

    /**
     * กำหนดโหมดการจัดการข้อผิดพลาดหลังโหลด config
     * จุดประสงค์: ควบคุมการจัดการ warning และการแสดงรายละเอียด error
     * production จะไม่แสดงรายละเอียด debug แม้กำหนด $debug เป็น true
     * ตัวอย่างการใช้งาน:
     * ```php
     * ErrorHandler::configure(false, true);
     * ```
     *
     * @param bool $production ระบุว่าแอปทำงานใน production หรือไม่
     * @param bool $debug ระบุว่าต้องการแสดงรายละเอียดในโหมดที่ไม่ใช่ production หรือไม่
     * @return void ไม่มีค่าที่ส่งกลับ
     */
    public static function configure(bool $production, bool $debug): void
    {
        self::$production = $production;
        self::$debug = !$production && $debug;
        self::$configured = true;
    }

    /**
     * เก็บ request สำหรับใช้เมื่อส่ง unhandled error
     * จุดประสงค์: แนบ response headers ที่ middleware กำหนดไว้กับการตอบกลับข้อผิดพลาด
     * ตัวอย่างการใช้งาน:
     * ```php
     * ErrorHandler::setRequest($request);
     * ```
     *
     * @param Request $request คำขอที่กำลังประมวลผล
     * @return void ไม่มีค่าที่ส่งกลับ
     */
    public static function setRequest(Request $request): void
    {
        self::$request = $request;
    }

    /**
     * บันทึกเหตุการณ์ข้อผิดพลาดพร้อมบริบท
     * ใช้ PHP error log เมื่อยังไม่ได้โหลด config หรือ logger ถูกปิดหรือทำงานไม่ได้
     *
     * @param string $event ชื่อเหตุการณ์สำหรับบันทึก
     * @param array $context ข้อมูลประกอบเหตุการณ์
     * @return void ไม่มีค่าที่ส่งกลับ
     */
    private static function log(string $event, array $context): void
    {
        if (self::$configured) {
            try {
                if (Config::get('logging.enabled', true)) {
                    $logger = new Logger();
                    if ($event === 'application.warning') {
                        $logger->warning($event, $context);
                    } else {
                        $logger->error($event, $context);
                    }
                    return;
                }
            } catch (\Throwable $loggingError) {
                error_log('Application logger failed: ' . $loggingError->getMessage());
            }
        }

        $context['route'] = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
        $context['request_id'] = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
        error_log($event . ' ' . json_encode($context, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * ส่ง HTTP 500 สำหรับ exception หรือ fatal error ที่ไม่ได้จัดการ
     * เว็บแสดงหน้า error ทั่วไป ส่วน API ส่ง JSON และ development debug แสดงรายละเอียด
     * หากสร้าง response ไม่สำเร็จ จะบันทึกปัญหาและใช้ response สำรอง
     *
     * @param string $type ชนิดของข้อผิดพลาด
     * @param string $message ข้อความข้อผิดพลาด
     * @param string $file ไฟล์ที่เกิดข้อผิดพลาด
     * @param int $line บรรทัดที่เกิดข้อผิดพลาด
     * @return void ไม่มีค่าที่ส่งกลับ
     */
    private static function sendUnhandled(string $type, string $message, string $file, int $line): void
    {
        self::clearOutputBuffers();

        try {
            $isApiRequest = self::isApiRequest();
            if (self::$debug && !$isApiRequest) {
                ob_start();
                require __DIR__ . '/../Views/errors/500-development.php';
                $response = Response::html((string) ob_get_clean(), 500);
            } else {
                $details = self::$debug ? $message . ' in ' . $file . ':' . $line : '';
                $response = $isApiRequest
                    ? self::buildJsonError(500, $details)
                    : self::buildHtmlError(500, $details);
            }
            if (self::$request !== null) {
                $response = $response->withHeaders(self::$request->getResponseHeaders(), false);
                $response = $response->withHeader(
                    'X-CSRF-TOKEN',
                    Session::getCsrfToken() ?? Session::generateCsrfToken()
                );
            }
            $response->send();
        } catch (\Throwable $handlingError) {
            error_log('Error response failed: ' . $handlingError->getMessage());

            self::clearOutputBuffers();

            // ตรวจสอบประเภท Request สำหรับ Fallback
            $isApiRequest = false;

            try {
                $isApiRequest = self::isApiRequest();
            } catch (\Throwable $modeError) {
                error_log('Error mode detection failed: ' . $modeError->getMessage());

                // ตรวจสอบ APP_MODE โดยตรงเมื่อ Request ตรวจสอบไม่ได้
                $mode = strtolower(trim((string) (
                    $_ENV['APP_MODE'] ?? getenv('APP_MODE') ?: 'hybrid'
                )));

                $isApiRequest = $mode === 'api';

                // หากไม่ใช่ API Mode ให้ตรวจสอบ API URI เพิ่มเติม
                if (!$isApiRequest) {
                    try {
                        $isApiRequest = Request::isApiUri(
                            $_SERVER['REQUEST_URI'] ?? ''
                        );
                    } catch (\Throwable $uriError) {
                        error_log('Error URI detection failed: ' . $uriError->getMessage());
                    }
                }
            }

            // กำหนด HTTP Status และ Content-Type
            if (!headers_sent()) {
                http_response_code(500);

                header(
                    'Content-Type: ' . (
                        $isApiRequest
                            ? 'application/json; charset=UTF-8'
                            : 'text/html; charset=UTF-8'
                    )
                );

                header('Cache-Control: no-store');
            }

            // ส่ง Fallback Response โดยไม่พึ่ง Response Class
            if ($isApiRequest) {
                echo json_encode([
                    'success' => false,
                    'message' => 'เกิดข้อผิดพลาดภายในเซิร์ฟเวอร์',
                ], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            } else {
                echo '<!DOCTYPE html>
        <html lang="th">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>500 Internal Server Error</title>
        </head>
        <body>
            <h1>500 Internal Server Error</h1>
            <p>เกิดข้อผิดพลาดภายในเซิร์ฟเวอร์ กรุณาลองใหม่อีกครั้ง</p>
        </body>
        </html>';
            }
        }
    }

    /**
     * ล้าง output buffers ก่อนส่ง response ข้อผิดพลาด
     * หาก buffer ถอดไม่ได้ จะพยายามล้างเนื้อหาและหยุดเพื่อป้องกันการวนซ้ำไม่สิ้นสุด
     *
     * @return void ไม่มีค่าที่ส่งกลับ
     */
    private static function clearOutputBuffers(): void
    {
        while (ob_get_level() > 0) {
            if (!@ob_end_clean()) {
                if (!@ob_clean()) {
                    error_log('Error response: unable to clear output buffer');
                }
                break;
            }
        }
    }

    /**
     * สร้างการตอบกลับข้อผิดพลาด
     * จุดประสงค์: สร้างการตอบกลับข้อผิดพลาดในรูปแบบ HTML หรือ JSON ขึ้นอยู่กับประเภทคำขอ
     * response() ควรใช้กับอะไร: เมื่อคุณต้องการสร้างการตอบกลับข้อผิดพลาดในตัวควบคุม
     * เมื่อรหัสเป็น 500 จะบันทึกข้อความ; production แสดงข้อความทั่วไปโดยไม่เผยรายละเอียด
     * ตัวอย่างการใช้งาน:
     * ```php
     * return ErrorHandler::response(404, 'ไม่พบหน้า');
     * ```
     * 
     * @param int $code กำหนดรหัส HTTP error เช่น 404, 500
     * @param string $message กำหนดข้อความ error (optional)
     * @return Response คืนค่า Response ข้อผิดพลาดในรูปแบบ HTML หรือ JSON
     */
    public static function response(int $code, string $message = ''): Response
    {
        if ($code === 500) {
            self::log('application.error_response', ['message' => $message]);
            if (!self::$debug) {
                $message = '';
            }
        }

        // ตรวจสอบรูปแบบ Response ตาม APP_MODE
        $isApiRequest = self::isApiRequest();

        if ($isApiRequest) {
            return self::buildJsonError($code, $message);
        }

        return self::buildHtmlError($code, $message);
    }

    /**
     * ส่ง response ข้อผิดพลาดและหยุดการทำงาน
     * จุดประสงค์: ล้าง output buffers แล้วส่ง HTML หรือ JSON ตามประเภทคำขอ
     * show() ควรใช้กับอะไร: เมื่อคุณต้องการส่งข้อผิดพลาดทันทีและหยุดสคริปต์
     * ตัวอย่างการใช้งาน:
     * ```php
     * ErrorHandler::show(404, 'ไม่พบหน้า');
     * ```
     * 
     * @param int $code กำหนดรหัส HTTP error เช่น 404, 500
     * @param string $message กำหนดข้อความ error (optional)
     * @return void ไม่คืนค่าอะไร
     */
    public static function show(int $code, string $message = ''): void
    {
        self::clearOutputBuffers();

        // ส่ง response และหยุดสคริปต์เพื่อไม่ให้ output อื่นปะปน
        self::response($code, $message)->send();
        exit;
    }

    /**
     * สร้าง error แบบ JSON
     * จุดประสงค์: สร้างการตอบกลับข้อผิดพลาดในรูปแบบ JSON สำหรับ API
     * สามารถสร้างเพิ่มเองได้ตามรหัสข้อผิดพลาดที่ต้องการ
     * buildJsonError() ควรใช้กับอะไร: สร้าง JSON response ภายใน ErrorHandler
     * ตัวอย่างการใช้งาน:
     * ```php
     * return self::buildJsonError(404, 'ไม่พบข้อมูล');
     * ```
     * 
     * @param int $code กำหนดรหัส HTTP error เช่น 404, 500
     * @param string $message กำหนดข้อความ error (optional)
     * @return Response คืนค่า Response ข้อผิดพลาดในรูปแบบ JSON
     */
    private static function buildJsonError(int $code, string $message): Response
    {
        $errors = [
            404 => 'ไม่พบข้อมูลที่ต้องการ',
            403 => 'ไม่มีสิทธิ์เข้าถึง',
            405 => 'เมธอดไม่ถูกต้องสำหรับเส้นทางนี้',
            500 => 'เกิดข้อผิดพลาดภายในเซิร์ฟเวอร์',
            503 => 'ปิดปรับปรุงระบบชั่วคราว',
        ];

        $finalMessage = $message ?: ($errors[$code] ?? 'เกิดข้อผิดพลาด');

        return Response::apiError($finalMessage, [], $code);
    }

    /**
     * สร้าง error แบบ HTML
     * จุดประสงค์: สร้างการตอบกลับข้อผิดพลาดในรูปแบบ HTML สำหรับเว็บ
     * buildHtmlError() ควรใช้กับอะไร: สร้าง HTML response ภายใน ErrorHandler โดยใช้ template ที่ตรงกับรหัส
     * ตัวอย่างการใช้งาน:
     * ```php
     * return self::buildHtmlError(404, 'ไม่พบหน้า');
     * ```
     * 
     * @param int $code กำหนดรหัส HTTP error เช่น 404, 500
     * @param string $message กำหนดข้อความ error (optional)
     * @return Response คืนค่า Response ข้อผิดพลาดในรูปแบบ HTML
     */
    private static function buildHtmlError(int $code, string $message): Response
    {
        $viewPath = __DIR__ . "/../Views/errors/{$code}.php";
        
        // ถ้าไม่มี view สำหรับ error code นี้ ใช้หน้า error ทั่วไปโดยคงสถานะเดิม
        if (!file_exists($viewPath)) {
            $viewPath = __DIR__ . '/../Views/errors/error.php';
        }

        $error = $message;
        ob_start();
        require $viewPath;
        $html = ob_get_clean();

        return Response::html($html ?: '', $code);
    }

    /**
     * จัดการ 404 Not Found
     * จุดประสงค์: แสดงหน้าข้อผิดพลาด 404 Not Found
     * notFound() ควรใช้กับอะไร: เมื่อคุณต้องการแสดงหน้าข้อผิดพลาด 404 Not Found
     * ตัวอย่างการใช้งาน:
     * ```php
     * ErrorHandler::notFound('ไม่พบหน้า');
     * ```
     * @param string $message กำหนดข้อความ error (optional)
     * @return void ไม่คืนค่าอะไร
     */
    public static function notFound(string $message = ''): void
    {
        self::show(404, $message);
    }

    /**
     * จัดการ 403 Forbidden
     * จุดประสงค์: แสดงหน้าข้อผิดพลาด 403 Forbidden
     * forbidden() ควรใช้กับอะไร: เมื่อคุณต้องการแสดงหน้าข้อผิดพลาด 403 Forbidden
     * ตัวอย่างการใช้งาน:
     * ```php
     * ErrorHandler::forbidden('ไม่มีสิทธิ์เข้าถึง');
     * ```
     * 
     * @param string $message กำหนดข้อความ error (optional)
     * @return void ไม่คืนค่าอะไร
     */
    public static function forbidden(string $message = ''): void
    {
        self::show(403, $message);
    }

    /**
     * จัดการ 405 Method Not Allowed
     * จุดประสงค์: แสดงหน้าข้อผิดพลาด 405 Method Not Allowed
     * methodNotAllowed() ควรใช้กับอะไร: เมื่อคุณต้องการแสดงหน้าข้อผิดพลาด 405 Method Not Allowed
     * ตัวอย่างการใช้งาน:
     * ```php
     * ErrorHandler::methodNotAllowed('เมธอดไม่ถูกต้อง');
     * ```
     * 
     * @param string $message กำหนดข้อความ error (optional)
     * @return void ไม่คืนค่าอะไร
     */
    public static function methodNotAllowed(string $message = ''): void
    {
        self::show(405, $message);
    }

    /**
     * จัดการ 500 Internal Server Error
     * จุดประสงค์: บันทึกและส่งข้อผิดพลาด 500 Internal Server Error แล้วหยุดสคริปต์
     * serverError() ควรใช้กับอะไร: เมื่อคุณต้องการส่งข้อผิดพลาด 500 ทันที
     * ตัวอย่างการใช้งาน:
     * ```php
     * ErrorHandler::serverError('เกิดข้อผิดพลาดภายในเซิร์ฟเวอร์');
     * ```
     * 
     * @param string $message กำหนดข้อความ error (optional)
     * @return void ไม่คืนค่าอะไร
     */
    public static function serverError(string $message = ''): void
    {
        self::show(500, $message);
    }

    /**
     * จัดการ 503 Service Unavailable
     * จุดประสงค์: แสดงหน้าข้อผิดพลาด 503 Service Unavailable
     * maintenance() ควรใช้กับอะไร: เมื่อคุณต้องการแสดงหน้าข้อผิดพลาด 503 Service Unavailable
     * ตัวอย่างการใช้งาน:
     * ```php
     * ErrorHandler::maintenance('ปิดปรับปรุงระบบชั่วคราว');
     * ```
     * 
     * @param string $message กำหนดข้อความ error (optional)
     * @return void ไม่คืนค่าอะไร
     */
    public static function maintenance(string $message = ''): void
    {
        self::show(503, $message);
    }
}
