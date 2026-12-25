<?php
/**
 * RouteListCommand
 *
 * จุดประสงค์: เป็นคำสั่ง CLI ที่ใช้สำหรับแสดงรายการ routes ที่มีอยู่ในโปรเจกต์ โดยจะแสดงข้อมูลเกี่ยวกับแต่ละ route เช่น HTTP method, path, handler, และ middleware ที่เกี่ยวข้อง เพื่อให้ผู้ใช้สามารถตรวจสอบและจัดการกับ routes ได้อย่างง่ายดายผ่านทางคอนโซล
 */

declare(strict_types=1);

namespace App\Console\Commands;

class RouteListCommand extends BaseCommand
{
    public function name(): string
    {
        return 'route:list';
    }

    public function aliases(): array
    {
        return ['r:list'];
    }

    protected function execute(array $args): void
    {
        $this->info("กำลังโหลด routes...");
        echo "\n";

        $router = new \App\Core\Router();

        $loadedAny = false;
        foreach (['web' => $this->path('routes/web.php'), 'api' => $this->path('routes/api.php')] as $type => $file) {
            if (!file_exists($file)) {
                continue;
            }

            $loadedAny = true;
            try {
                require $file;
            } catch (\Throwable $e) {
                $this->error("โหลด routes/{$type}.php ไม่สำเร็จ: " . $e->getMessage());
                return;
            }
        }

        if (!$loadedAny) {
            $this->error("ไม่พบไฟล์ routes/web.php หรือ routes/api.php");
            return;
        }

        $routes = $router->getRoutes();
        $routeCount = array_sum(array_map('count', $routes));

        if ($routeCount === 0) {
            $this->warning("ไม่พบการลงทะเบียน routes ในไฟล์ routes/");
            return;
        }

        $this->info("แสดงรายการ routes:");
        echo "\n";

        echo str_pad('METHOD', 8) . str_pad('PATH', 35) . str_pad('HANDLER', 45) . "MIDDLEWARE\n";
        echo str_repeat('─', 110) . "\n";

        foreach ($routes as $method => $methodRoutes) {
            foreach ($methodRoutes as $path => $route) {
                $middlewareText = '-';
                if (!empty($route['middleware'])) {
                    $middlewareText = implode(', ', array_map(
                        fn($middleware) => $this->formatMiddlewareName($middleware),
                        $route['middleware']
                    ));
                }

                $handler = $this->formatHandlerName($route['controller'] ?? null);

                $methodOut = str_pad($method, 8);
                $pathOut = str_pad($this->truncate($path, 34), 35);
                $handlerOut = str_pad($this->truncate($handler, 44), 45);
                echo $methodOut . $pathOut . $handlerOut . $middlewareText . "\n";
            }
        }

        echo str_repeat('─', 110) . "\n";
        $this->success("รวมทั้งหมด " . $routeCount . " routes");
    }

    private function shortClassName(string $class): string
    {
        $class = ltrim($class, '\\');
        $pos = strrpos($class, '\\');

        return $pos === false ? $class : substr($class, $pos + 1);
    }

    private function formatHandlerName(mixed $handler): string
    {
        if ($handler instanceof \Closure) {
            return 'Closure';
        }

        if (is_array($handler) && count($handler) === 2) {
            $class = is_object($handler[0]) ? get_class($handler[0]) : (string) $handler[0];
            return $this->shortClassName($class) . '@' . $handler[1];
        }

        if (!is_string($handler) || $handler === '') {
            return get_debug_type($handler);
        }

        if (str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler, 2);
            return $this->shortClassName($class) . '@' . $method;
        }

        if (str_contains($handler, '::')) {
            [$class, $method] = explode('::', $handler, 2);
            return $this->shortClassName($class) . '::' . $method;
        }

        return $this->shortClassName($handler);
    }

    private function formatMiddlewareName(mixed $middleware): string
    {
        if ($middleware instanceof \Closure) {
            return 'Closure';
        }

        if (is_object($middleware)) {
            return $this->shortClassName(get_class($middleware));
        }

        if (is_string($middleware)) {
            $parts = explode(':', $middleware, 2);
            $name = $this->shortClassName($parts[0]);

            return isset($parts[1]) ? $name . ':' . $parts[1] : $name;
        }

        return get_debug_type($middleware);
    }

    private function truncate(string $value, int $limit): string
    {
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit - 3) . '...';
    }
}