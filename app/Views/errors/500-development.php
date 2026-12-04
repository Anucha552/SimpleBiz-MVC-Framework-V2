<?php
/**
 * @var string $type
 * @var string $message
 * @var string $file
 * @var int $line
 */

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Development Error</title>
    <?php require __DIR__ . '/_styles.php'; ?>
</head>
<body>
    <main>
        <span class="badge">HTTP 500 / DEVELOPMENT</span>
        <h1>เกิดข้อผิดพลาดในการประมวลผล</h1>
        <p class="intro">ตรวจสอบรายละเอียดด้านล่างเพื่อแก้ไขปัญหา</p>

        <section class="card" aria-labelledby="error-heading">
            <div class="card-heading"><h2 id="error-heading">รายละเอียดข้อผิดพลาด</h2></div>
            <dl>
                <div class="detail">
                    <dt>ประเภท</dt>
                    <dd><?= $escape($type) ?></dd>
                </div>
                <div class="detail">
                    <dt>ข้อความ</dt>
                    <dd class="message"><?= $escape($message) ?></dd>
                </div>
                <div class="detail">
                    <dt>ไฟล์</dt>
                    <dd><?= $escape($file) ?></dd>
                </div>
                <div class="detail">
                    <dt>บรรทัด</dt>
                    <dd><?= $line ?></dd>
                </div>
            </dl>
        </section>

        <p class="note">รายละเอียดนี้แสดงเฉพาะเมื่อเปิด debug ในสภาพแวดล้อมที่ไม่ใช่ production<br>
            <a href="/">กลับหน้าแรก</a>
        </p>
    </main>
</body>
</html>
