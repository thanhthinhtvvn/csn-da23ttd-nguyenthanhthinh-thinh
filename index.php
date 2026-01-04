<?php
session_start();

// Nếu đã đăng nhập, chuyển thẳng đến menu
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: menu.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thinker Cafe - Trang Chủ</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .welcome-container {
            background: white;
            padding: 50px;
            border-radius: 25px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            max-width: 600px;
            width: 100%;
            text-align: center;
        }
        
        .title {
            font-size: 2.5rem;
            color: #333;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 40px;
            font-size: 1.2rem;
            line-height: 1.6;
        }
        
        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .btn {
            padding: 20px;
            border: none;
            border-radius: 15px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #241179ff 0%);
            color: white;
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #241179ff 0%);
            color: white;
        }
    </style>
</head>
<body>
    <div class="welcome-container">
        <h1 class="title">Thinker Cafe</h1>
        <p class="subtitle">
            Trợ lý bán hàng hiệu quả
        </p>
        
        <div class="action-buttons">
            <a href="login_main.php" class="btn btn-primary">
                Đăng Nhập
            </a>
            <a href="register_main.php" class="btn btn-secondary">
                Đăng Ký
            </a>
        </div>
</body>
</html>