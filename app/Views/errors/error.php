<?php
/**
 * @var int $code
 * @var string $error
 * @var string|null $retryAfter
 */

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$titles = [
    400 => 'คำขอไม่ถูกต้อง',
    401 => 'กรุณาเข้าสู่ระบบ',
    403 => 'ไม่มีสิทธิ์เข้าถึง',
    404 => 'ไม่พบหน้าที่ต้องการ',
    405 => 'เมธอดไม่รองรับ',
    419 => 'เซสชันหมดอายุ',
    422 => 'ข้อมูลไม่ถูกต้อง',
    500 => 'เกิดข้อผิดพลาดภายในเซิร์ฟเวอร์',
    503 => 'ปิดปรับปรุงระบบชั่วคราว',
];
$descriptions = [
    403 => 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ กรุณาติดต่อผู้ดูแลระบบ',
    404 => 'หน้าที่ต้องการอาจถูกย้ายหรือลบไปแล้ว',
    405 => 'เมธอด HTTP ที่ใช้ไม่รองรับกับเส้นทางนี้',
    500 => 'ขออภัย เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้ง',
    503 => 'ขณะนี้ระบบอยู่ระหว่างการปรับปรุง กรุณากลับมาใหม่ในภายหลัง',
];
$title = $titles[$code] ?? 'เกิดข้อผิดพลาด';
$description = $descriptions[$code] ?? 'ไม่สามารถดำเนินการตามคำขอได้';
$showError = $error !== '' && ($code !== 500 || (
    \App\Core\Config::get('app.env', 'development') !== 'production'
    && \App\Core\Config::get('app.debug', false)
));
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $code ?> - <?= $escape($title) ?></title>
    <?php require __DIR__ . '/_styles.php'; ?>
</head>
<body>
    <main>
        <span class="badge">HTTP <?= $code ?></span>
        <h1><?= $escape($title) ?></h1>
        <p class="intro">ไม่สามารถดำเนินการตามคำขอได้</p>
        <section class="card" aria-labelledby="error-heading">
            <div class="card-heading"><h2 id="error-heading">รายละเอียด</h2></div>
            <div class="error-copy">
                <p><?= $escape($showError ? $error : $description) ?></p>
                <?php if (!empty($retryAfter)): ?><p>คาดว่าจะกลับมาให้บริการ: <?= $escape((string) $retryAfter) ?></p><?php endif; ?>
            </div>
        </section>
        <?php if ($code !== 503): ?><p class="note"><a href="/">กลับหน้าแรก</a></p><?php endif; ?>
    </main>
</body>
</html>
