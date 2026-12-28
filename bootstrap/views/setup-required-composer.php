<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="assets/img/logo/logo.png">
    <title>Setup Required - SimpleBiz MVC Framework</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #667eea;
            color: #333;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
            padding: 40px;
        }
        h1 {
            color: #667eea;
            margin-bottom: 10px;
            font-size: 28px;
            text-align: center;
        }
        .error {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 20px;
            margin: 25px 0;
            border-radius: 4px;
        }
        .error-title {
            font-weight: bold;
            color: #856404;
            margin-bottom: 10px;
            font-size: 16px;
        }
        .error-message {
            color: #856404;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        .command {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 12px 16px;
            border-radius: 4px;
            font-family: "Courier New", Courier, monospace;
            margin-top: 10px;
            font-size: 14px;
        }
        a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Setup Required</h1>
        <div class="error">
            <div class="error-title">Composer Dependencies ยังไม่ได้ติดตั้ง</div>
            <div class="error-message">
                ไม่พบไฟล์ <strong>vendor/autoload.php</strong><br>
                กรุณารันคำสั่ง
            </div>
            <div class="command">composer install</div>
            <div style="color: #856404; font-size: 13px; margin-top: 8px;">จากนั้นรัน</div>
            <div class="command">php console setup</div>
        </div>
    </div>
</body>
</html>
