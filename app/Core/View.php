<?php
/**
 * app/Core/View.php
 *
 * จุดประสงค์: จัดการการแสดงผลของเทมเพลตในระบบ MVC โดยรองรับฟีเจอร์เช่น การใช้เลย์เอาต์ การจัดการส่วนต่างๆ ของหน้า (sections) และการใช้คอมโพเนนต์
 *
 * ตัวอย่างการใช้งาน:
 * ```php
 * $view = new View('home.index', ['name' => 'John']);
 * $view->layout('main')->show();
 * ```
 */
namespace App\Core;
class View
{

    private Logger $logger;

    private bool $logInfoEvents = true;

    private string $view;

    private array $data;

    private ?string $layout = null;

    private array $sections = [];

    private array $sectionStack = [];

    private array $slots = [];

    private array $slotStack = [];

    private static array $shared = [];

    private static array $composers = [];

    private static string $basePath = '';

    private static bool $debug = true;

    private const MAX_LAYOUT_DEPTH = 10;

    /**
     * กำหนดค่าเริ่มต้นสำหรับ View และเตรียมค่าที่จำเป็นต่อการแสดงผล
     *
     * @param string $view ชื่อไฟล์ View ที่ต้องการแสดงผล
     * @param array $data ข้อมูลเริ่มต้นที่ส่งให้ View
     */
    public function __construct(string $view, array $data = [])
    {
        self::setDebug(Config::get('app.debug') === true);
        $this->logger = new Logger();
        $this->logInfoEvents = Config::get('logging.view_info', true) === true;
        if (self::$basePath === '') {
            $path = realpath(__DIR__ . '/../Views');
            if ($path === false) {
                throw new \RuntimeException('Invalid view base path.');
            }
            self::$basePath = $path;
        }
        $this->view = self::normalizeTemplateName($view);
        $this->data = $data;
    }

    /**
     * กำหนดไดเรกทอรีหลักที่ใช้ค้นหาไฟล์ View
     *
     * @param string $path ตำแหน่งไดเรกทอรีของ View
     * @return void
     * @throws \InvalidArgumentException เมื่อไม่พบหรือไม่สามารถแปลง path เป็น absolute path ได้
     */
    public static function setBasePath(string $path): void
    {
        $real = realpath($path);
        if ($real === false) {
            throw new \InvalidArgumentException('Invalid base path.');
        }
        self::$basePath = rtrim($real, '/');
    }

    /**
     * กำหนดสถานะ Debug สำหรับการจัดการข้อผิดพลาดและการบันทึก Log
     *
     * @param bool $debug true เพื่อเปิด Debug หรือ false เพื่อปิด Debug
     * @return void
     */
    public static function setDebug(bool $debug): void
    {
        self::$debug = $debug;
    }

    /**
     * ตรวจสอบว่าสถานะ Debug ถูกเปิดใช้งานอยู่หรือไม่
     *
     * @return bool คืนค่า true เมื่อเปิด Debug
     */
    public static function isDebug(): bool
    {
        return self::$debug;
    }

    /**
     * กำหนด Layout ที่จะใช้ครอบเนื้อหาของ View
     *
     * @param string $layout ชื่อ Layout ที่ต้องการใช้งาน
     * @return self คืนค่าออบเจ็กต์ปัจจุบันเพื่อให้เรียก Method ต่อเนื่องได้
     */
    public function layout(string $layout): self
    {
        $this->layout = self::normalizeTemplateName($layout, true);
        return $this;
    }

    /**
     * เริ่มบันทึกเนื้อหาของ Section ด้วย Output Buffer
     *
     * @param string $name ชื่อ Section ที่ต้องการสร้าง
     * @return void
     */
    public function section(string $name): void
    {
        $this->startBuffer($this->sectionStack, $name);
    }

    /**
     * สิ้นสุดการบันทึก Section และจัดเก็บเนื้อหาที่บันทึกไว้
     *
     * @return void
     */
    public function endSection(): void
    {
        $this->endBuffer($this->sectionStack, $this->sections);
    }

    /**
     * ดึงเนื้อหาของ Section ตามชื่อที่ระบุ
     *
     * @param string $name ชื่อ Section ที่ต้องการเรียกใช้
     * @param string $default ค่าที่ใช้เมื่อไม่พบ Section
     * @return string เนื้อหาของ Section หรือค่าเริ่มต้น
     */
    public function yield(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    /**
     * เริ่มบันทึกเนื้อหาของ Slot ด้วย Output Buffer
     *
     * @param string $name ชื่อ Slot ที่ต้องการสร้าง
     * @return void
     */
    public function slot(string $name): void
    {
        $this->startBuffer($this->slotStack, $name);
    }

    /**
     * สิ้นสุดการบันทึก Slot และจัดเก็บเนื้อหาที่บันทึกไว้
     *
     * @return void
     */
    public function endSlot(): void
    {
        $this->endBuffer($this->slotStack, $this->slots);
    }

    /**
     * ดึงเนื้อหาของ Slot ตามชื่อที่ระบุ
     *
     * @param string $name ชื่อ Slot ที่ต้องการแสดงผล
     * @param string $default ค่าที่ใช้เมื่อไม่พบ Slot
     * @return string เนื้อหาของ Slot หรือค่าเริ่มต้น
     */
    public function renderSlot(string $name, string $default = ''): string
    {
        return $this->slots[$name] ?? $default;
    }

    /**
     * เริ่ม Output Buffer และเพิ่มชื่อส่วนที่กำลังบันทึกลงใน Stack
     *
     * @param array $stack Stack สำหรับเก็บลำดับชื่อ Section หรือ Slot
     * @param string $name ชื่อส่วนที่ต้องการเริ่มบันทึก
     * @return void
     */
    private function startBuffer(array &$stack, string $name): void
    {
        $stack[] = $name;
        ob_start();
    }

    /**
     * ปิด Output Buffer ล่าสุดและนำเนื้อหาไปเก็บในอาร์เรย์ปลายทาง
     *
     * @param array $stack Stack ของ Section หรือ Slot ที่กำลังบันทึก
     * @param array $target อาร์เรย์สำหรับจัดเก็บเนื้อหาที่บันทึกได้
     * @return void
     */
    private function endBuffer(array &$stack, array &$target): void
    {
        if ($stack === []) {
            return;
        }

        $name = array_pop($stack);
        $content = ob_get_clean();
        $target[$name] = $content === false ? '' : $content;
    }

    /**
     * สร้าง metadata และ title สำหรับส่งข้อมูลหน้าปัจจุบันไปยัง SPA
     *
     * @param array $data ข้อมูลที่แอปต้องการรับหลังเปลี่ยนหน้า
     * @param string|null $title ชื่อเรื่องของหน้าปัจจุบัน (ถ้ามี)
     * @return string HTML marker ที่ปลอดภัยสำหรับ attribute
     * @throws \JsonException เมื่อแปลงข้อมูลเป็น JSON ไม่ได้
     */
    public function spaPage(array $data, ?string $title = null): string
    {
        $json = json_encode((object) $data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        
        $SPA_HTML = '<span data-spa-meta="' . $this->e($json);

        if ($title !== null) {
            $SPA_HTML .= '" data-spa-title="' . $this->e($title);
        }

        return $SPA_HTML . '" hidden></span>';
    }

    /**
     * แสดงผลไฟล์ Partial View โดยส่งข้อมูลเพิ่มเติมไปยังไฟล์นั้น
     *
     * @param string $view ชื่อ Partial View ที่ต้องการแสดงผล
     * @param array $data ข้อมูลเพิ่มเติมสำหรับ Partial View
     * @return void
     */
    public function partial(string $view, array $data = []): void
    {
        $this->includeView($view, $data);
    }

    /**
     * แสดงผล Component หรือ View ย่อยออกทาง Output โดยตรง
     *
     * @param string $view ชื่อ View หรือ Component ที่ต้องการแสดงผล
     * @param array $data ข้อมูลเพิ่มเติมที่ส่งให้ View
     * @return void
     */
    public function includeView(string $view, array $data = []): void
    {
        echo $this->component($view, $data);
    }

    /**
     * ประมวลผล Component และคืนค่า HTML โดยไม่แสดงผลออกทาง Output โดยตรง
     *
     * @param string $view ชื่อไฟล์ Component ที่ต้องการ Render
     * @param array $data ข้อมูลเพิ่มเติมสำหรับ Component
     * @return string HTML ที่ได้จากการ Render Component
     */
    public function component(string $view, array $data = []): string
    {
        if (self::$debug && $this->logInfoEvents) {
            $this->logger->info('view.component.render', ['component' => $view]);
        }

        $view = self::normalizeTemplateName($view);
        $data = $this->prepareData($view, $data);

        return $this->renderViewFile($view, $data, 'Component');
    }

    /**
     * กำหนดข้อมูลส่วนกลางที่สามารถนำไปใช้ร่วมกันในทุก View
     *
     * @param string $key ชื่อคีย์สำหรับอ้างอิงข้อมูล
     * @param mixed $value ค่าข้อมูลที่ต้องการแชร์
     * @return void
     */
    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    /**
     * ลงทะเบียน Callback สำหรับเตรียมข้อมูลก่อน Render View ที่ตรงกับรูปแบบที่กำหนด
     *
     * @param string $view ชื่อ View หรือ Pattern ของ View ที่ต้องการจับคู่
     * @param callable $callback Callback ที่รับ View instance และข้อมูลปัจจุบัน
     * @return void
     */
    public static function composer(string $view, callable $callback): void
    {
        self::$composers[$view][] = $callback;
    }

    /**
     * เรียกใช้ Composer ที่ตรงกับ View และรวมข้อมูลที่ Callback ส่งกลับเข้ากับข้อมูลเดิม
     *
     * @param string $view ชื่อ View ที่กำลังจะ Render
     * @param array $data ข้อมูลเริ่มต้นสำหรับ View
     * @return array ข้อมูลหลังจากผ่าน Composer ทั้งหมดแล้ว
     */
    private function applyComposers(string $view, array $data): array
    {
        foreach (self::$composers as $pattern => $callbacks) {
            if ($this->matchPattern($pattern, $view)) {
                if (self::$debug && $this->logInfoEvents) {
                    $this->logger->info('view.composer.apply', [
                        'view'    => $view,
                        'pattern' => $pattern
                    ]);
                }
                foreach ($callbacks as $callback) {
                    $extra = $callback($this, $data);
                    if (is_array($extra)) {
                        $data = array_merge($data, $extra);
                    }
                }
            }
        }
        return $data;
    }

    /**
     * ตรวจสอบชื่อ View ว่าตรงกับ Pattern ที่กำหนดหรือไม่ โดยรองรับเครื่องหมาย *
     *
     * @param string $pattern รูปแบบชื่อ View ที่ใช้สำหรับจับคู่
     * @param string $view ชื่อ View ที่ต้องการตรวจสอบ
     * @return bool คืนค่า true เมื่อชื่อ View ตรงกับ Pattern
     */
    private function matchPattern(string $pattern, string $view): bool
    {
        $pattern = str_replace('/', '.', $pattern);
        $view = str_replace('/', '.', $view);

        if ($pattern === $view) {
            return true;
        }

        if (!str_contains($pattern, '*')) {
            return false;
        }

        $regex = '#^' . str_replace('\\*', '.*', preg_quote($pattern, '#')) . '$#';
        return (bool) preg_match($regex, $view);
    }

    /**
     * รวมข้อมูลส่วนกลาง ข้อมูลของ View และข้อมูลเพิ่มเติมตามลำดับความสำคัญ
     *
     * @param array $extra ข้อมูลเพิ่มเติมที่ต้องการรวม
     * @return array ข้อมูลที่รวมแล้ว โดยข้อมูลที่มาทีหลังมีสิทธิ์ทับคีย์เดิม
     */
    private function mergeData(array $extra = []): array
    {
        return array_merge(self::$shared, $this->data, $extra);
    }

    /**
     * เตรียมข้อมูลสำหรับ View โดยรวมข้อมูลและเรียกใช้ Composer ที่เกี่ยวข้อง
     *
     * @param string $view ชื่อ View ที่ต้องการเตรียมข้อมูล
     * @param array $extra ข้อมูลเพิ่มเติมสำหรับ View
     * @return array ข้อมูลพร้อมใช้งานในไฟล์ View
     */
    private function prepareData(string $view, array $extra = []): array
    {
        return $this->applyComposers($view, $this->mergeData($extra));
    }

    /**
     * Render View หลักพร้อม Layout และจัดการ Log ระยะเวลาหรือข้อผิดพลาดระหว่างทำงาน
     *
     * @return string HTML ที่ Render เสร็จสมบูรณ์
     * @throws \Throwable ส่งต่อข้อผิดพลาดที่เกิดขึ้นระหว่างการ Render
     */
    public function render(): string
    {
        $configuredLayout = $this->layout;
        $start = microtime(true);

        if ($this->logInfoEvents) {
            $this->logger->info('view.render.start', ['view' => $this->view]);
        }

        try {
            $data = $this->prepareData($this->view);
            $html = $this->renderViewFile($this->view, $data);
            $html = $this->renderLayoutChain($html, $data);

            $duration = microtime(true) - $start;
            if ($this->logInfoEvents) {
                $this->logger->info('view.render.complete', [
                    'view' => $this->view,
                    'duration' => $duration,
                ]);
            }

            $threshold = (float) Config::get('logging.view_slow_threshold', 0.5);
            if ($duration > $threshold) {
                $this->logger->warning('view.render.slow', [
                    'view' => $this->view,
                    'duration' => $duration,
                ]);
            }

            return $html;
        } catch (\Throwable $e) {
            $duration = microtime(true) - $start;
            $this->logger->error('view.render.exception', [
                'view' => $this->view,
                'error' => $e->getMessage(),
                'duration' => $duration,
            ]);
            throw $e;
        } finally {
            $this->resetState();
            $this->layout = $configuredLayout;
        }
    }

    /**
     * Render Layout ต่อเนื่องตามลำดับ พร้อมส่งเนื้อหาของ View เข้า Section content
     *
     * @param string $content HTML จาก View หรือ Layout ก่อนหน้า
     * @param array $data ข้อมูลที่ส่งให้ Layout
     * @return string HTML หลังจากผ่าน Layout ทั้งหมด
     * @throws \RuntimeException เมื่อซ้อน Layout เกินจำนวนที่กำหนด
     */
    private function renderLayoutChain(string $content, array $data): string
    {
        $depth = 0;
        while ($this->layout !== null) {
            if (++$depth > self::MAX_LAYOUT_DEPTH) {
                $this->logger->error('view.layout.too_deep', ['view' => $this->view, 'layout' => $this->layout, 'depth' => $depth]);
                throw new \RuntimeException('Layout nesting too deep.');
            }
            $currentLayout = $this->layout;
            $this->layout = null;
            // Don't overwrite an existing `content` section defined in the view
            if (!array_key_exists('content', $this->sections)) {
                $this->sections['content'] = $content;
            }
            $data = $this->applyComposers('layouts/' . $currentLayout, $data);
            if (self::$debug && $this->logInfoEvents) {
                $this->logger->info('view.layout.apply', [
                    'view'   => $this->view,
                    'layout' => $currentLayout,
                    'depth'  => $depth
                ]);
            }
            $content = $this->renderViewFile('layouts/' . $currentLayout, $data);
        }
        return $content;
    }

    /**
     * ตรวจสอบตำแหน่งและความถูกต้องของไฟล์ View ก่อนส่งไป Render
     *
     * @param string $view ชื่อ View ที่ต้องการค้นหา
     * @param array $data ข้อมูลที่ส่งให้ไฟล์ View
     * @param string $type ประเภทไฟล์ที่ใช้ประกอบข้อความแจ้งข้อผิดพลาด
     * @return string HTML ที่ได้จากไฟล์ View
     * @throws \RuntimeException เมื่อ Base Path ไม่ถูกต้องหรือไม่พบไฟล์ View
     */
    private function renderViewFile(string $view, array $data, string $type = 'View'): string
    {
        $basePath = realpath(self::$basePath);
        if ($basePath === false) {
            $this->handleError('Invalid view base path.');
        }

        $relativePath = str_replace('/', DIRECTORY_SEPARATOR, $view . '.php');
        $realFile = realpath($basePath . DIRECTORY_SEPARATOR . $relativePath);
        $basePrefix = rtrim($basePath, "/\\") . DIRECTORY_SEPARATOR;
        if ($basePrefix === DIRECTORY_SEPARATOR && str_starts_with($basePath, DIRECTORY_SEPARATOR)) {
            $basePrefix = DIRECTORY_SEPARATOR;
        }

        $insideBase = $realFile !== false && (
            DIRECTORY_SEPARATOR === '\\'
                ? strncasecmp($realFile, $basePrefix, strlen($basePrefix)) === 0
                : str_starts_with($realFile, $basePrefix)
        );

        if (!$insideBase || !is_file($realFile)) {
            $this->handleError("{$type} not found: {$view}");
        }

        return $this->renderFile($realFile, $data);
    }

    /**
     * ประมวลผลไฟล์ PHP ด้วยข้อมูลที่กำหนดและ Output Buffer เพื่อรับ HTML กลับมา
     *
     * @param string $file Absolute path ของไฟล์ PHP ที่ต้องการ Render
     * @param array $data ข้อมูลที่จะส่งเข้าไฟล์ผ่านตัวแปร
     * @return string HTML ที่ไฟล์สร้างขึ้น
     * @throws \Throwable ส่งต่อข้อผิดพลาดที่เกิดขึ้นภายในไฟล์
     */
    private function renderFile(string $file, array $data): string
    {
        return (function (string $__viewFile, array $__viewData) {
            extract($__viewData, EXTR_SKIP);
            $__bufferLevel = ob_get_level();
            ob_start();

            try {
                require $__viewFile;
                $content = ob_get_clean();
                return $content === false ? '' : $content;
            } catch (\Throwable $__exception) {
                while (ob_get_level() > $__bufferLevel) {
                    ob_end_clean();
                }

                $this->logger->error('view.renderfile.exception', [
                    'file' => $__viewFile,
                    'error' => $__exception->getMessage(),
                ]);
                throw $__exception;
            }
        })->call($this, $file, $data);
    }

    /**
     * Escape ข้อมูลก่อนนำไปแสดงใน HTML เพื่อช่วยป้องกัน Cross-Site Scripting (XSS)
     *
     * @param mixed $value ค่าที่ต้องการแปลงเป็นข้อความและ Escape
     * @return string ข้อความ HTML-safe ที่เข้ารหัสอักขระพิเศษแล้ว
     */
    public function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * ปรับรูปแบบชื่อ Template ให้เป็นมาตรฐานและตรวจสอบ Path ที่ไม่อนุญาต
     *
     * @param string $name ชื่อ Template หรือ Layout ที่รับเข้ามา
     * @param bool $isLayout ระบุว่าเป็นชื่อ Layout หรือไม่
     * @return string ชื่อ Template ในรูปแบบ path ที่ใช้ค้นหาไฟล์ได้
     * @throws \InvalidArgumentException เมื่อชื่อ Template มีรูปแบบ Path ที่ไม่ปลอดภัย
     */
    private static function normalizeTemplateName(string $name, bool $isLayout = false): string
    {
        $name = str_replace('\\', '/', trim($name));

        if ($isLayout) {
            $name = preg_replace('#^layouts[/.]#i', '', $name);
        }

        $name = preg_replace('#\.php$#i', '', $name);

        if (
            $name === '' ||
            str_contains($name, "\0") ||
            str_starts_with($name, '/') ||
            preg_match('#(^|/)\.\.?(/|$)#', $name)
        ) {
            throw new \InvalidArgumentException('Invalid template path.');
        }

        return str_replace('.', '/', trim($name, '/'));
    }

    /**
     * บันทึกข้อผิดพลาดของระบบ View และโยน Exception ตามสถานะ Debug
     *
     * @param string $message รายละเอียดข้อผิดพลาด
     * @return void
     * @throws \RuntimeException เมื่อเกิดข้อผิดพลาดในการทำงานของ View
     */
    private function handleError(string $message): void
    {
        $this->logger->error('view.error', ['message' => $message, 'view' => $this->view ?? null]);
        if (self::$debug) {
            throw new \RuntimeException($message);
        }
        throw new \RuntimeException('View rendering error.');
    }

    /**
     * ล้างสถานะชั่วคราวของการ Render เพื่อป้องกันข้อมูลค้างไปยังการทำงานครั้งถัดไป
     *
     * @return void
     */
    private function resetState(): void
    {
        $this->sections = [];
        $this->slots = [];
        $this->layout = null;
        $this->sectionStack = [];
        $this->slotStack = [];
    }

    /**
     * อ่านข้อมูลส่วนกลางทั้งหมด หรืออ่านค่าเฉพาะจากคีย์ที่ระบุ
     *
     * @param string|null $key คีย์ของข้อมูลที่ต้องการอ่าน หากเป็น null จะคืนค่าทั้งหมด
     * @param mixed $default ค่าเริ่มต้นเมื่อไม่พบคีย์ที่ระบุ
     * @return mixed ข้อมูลส่วนกลางทั้งหมดหรือค่าของคีย์ที่ร้องขอ
     */
    public static function shared(?string $key = null, mixed $default = null)
    {
        if ($key === null) {
            return self::$shared;
        }
        return self::$shared[$key] ?? $default;
    }

    /**
     * Render View แล้วส่ง HTML ที่ได้ออกทาง Output โดยตรง
     *
     * @return void
     */
    public function show(): void
    {
        echo $this->render();
    }
}