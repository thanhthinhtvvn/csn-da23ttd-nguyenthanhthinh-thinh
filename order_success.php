<?php
session_start();
require_once 'dp.php/config.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.html");
    exit();
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header("Location: menu.php");
    exit();
}

// Lấy thông tin đơn hàng
$conn = getConnection();
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header("Location: menu.php");
    exit();
}

// Lấy chi tiết đơn hàng
$stmt2 = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt2->bind_param("i", $order_id);
$stmt2->execute();
$order_items = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();
$stmt2->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đặt Hàng Thành Công - Thinker</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #1a237e 0%, #0d47a1 100%) !important;
      color: #ffffff !important;
      min-height: 100vh;
      padding: 50px 0;
    }
    .success-container {
      max-width: 800px;
      margin: 0 auto;
      background: #ffffff;
      border-radius: 15px;
      padding: 5px;
      box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4);
      border: 8px solid #000000;
    }
    
    .inner-content {
      background: #ffffff;
      border-radius: 10px;
      padding: 35px;
      color: #333333;
    }
    .success-icon {
      text-align: center;
      font-size: 4rem;
      color: #28a745;
      margin-bottom: 20px;
    }
    .success-title {
      color: #333333;
      text-align: center;
      margin-bottom: 30px;
      font-weight: bold;
    }
    .order-info {
      background: #9c27b0;
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 20px;
      border-left: 4px solid #7b1fa2;
      color: #ffffff;
      box-shadow: 0 4px 15px rgba(156, 39, 176, 0.3);
    }
    .order-items {
      background: #8e24aa;
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 20px;
      color: #ffffff;
      box-shadow: 0 4px 15px rgba(142, 36, 170, 0.3);
    }
    .item-row {
      display: flex;
      justify-content: space-between;
      padding: 10px 0;
      border-bottom: none;
    }
    .total-row {
      font-weight: bold;
      font-size: 1.2rem;
      color: #e1bee7;
      margin-top: 10px;
    }
  </style>
</head>
<body>

  <div class="success-container">
    <div class="inner-content">
      <div class="success-icon">✅</div>
      <h2 class="success-title">Đặt Hàng Thành Công</h2>
    
    <div class="order-info">
      <h4>Thông Tin Đơn Hàng</h4>
      <p><strong>Mã đơn hàng:</strong> #<?php echo $order['id']; ?></p>
      <p><strong>Nhân viên:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
      <p><strong>Tổng tiền:</strong> <?php echo number_format($order['total_amount'], 0, ',', '.'); ?>đ</p>
      <p><strong>Trạng thái:</strong> 
        <span class="badge bg-warning">
          <?php 
          switch($order['status']) {
              case 'completed': echo 'Hoàn thành'; break;
              default: echo 'Hoàn thành';
          }
          ?>
        </span>
      </p>
      <p><strong>Thời gian đặt:</strong> <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
      <p><strong>Ghi chú:</strong> 
        <span style="font-style: italic; color: #666;">
          <?php 
            $notes = trim($order['Notes'] ?? '');
            if (!empty($notes)) {
                echo htmlspecialchars($notes);
            } else {
                echo "Không có ghi chú";
            }
          ?>
        </span>
      </p>
       </div>
    <div class="order-items">
      <h4>Chi Tiết Đơn Hàng</h4>
      <?php foreach ($order_items as $item): ?>
        <div class="item-row">
          <span><?php echo htmlspecialchars($item['product_name']); ?> x <?php echo $item['quantity']; ?></span>
          <span><?php echo number_format($item['product_price'] * $item['quantity'], 0, ',', '.'); ?>đ</span>
        </div>
      <?php endforeach; ?>
      <div class="item-row total-row">
        <span>Tổng cộng:</span>
        <span><?php echo number_format($order['total_amount'], 0, ',', '.'); ?>đ</span>
      </div>
    </div>
      <div class="text-center mt-4"> 
        <a href="menu.php" class="btn" style="background: #007bff; color: white; border: none; margin: 5px; padding: 10px 20px; border-radius: 5px;"> Quay về menu</a>
        <button class="btn" onclick="window.print()" style="background: #28a745; color: white; border: none; margin: 5px; padding: 10px 20px; border-radius: 5px;"> In đơn hàng</button>
      </div>
    </div>
  </div>
</div>
</body>
</html>