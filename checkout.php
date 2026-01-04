<?php
session_start();
require_once 'dp.php/config.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.html");
    exit();
}

// Kiểm tra giỏ hàng
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'];

// Tính tổng tiền
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Xử lý đặt hàng
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = trim($_POST['customer_name']);
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $notes = trim($_POST['notes'] ?? '');
    
    // DEBUG: Log dữ liệu POST
    error_log("DEBUG CHECKOUT - Notes: '" . $notes . "' (length: " . strlen($notes) . ")");
    
    $conn = getConnection();
    
    try {
        // Thêm đơn hàng với payment_method và notes
        $stmt = $conn->prepare("INSERT INTO orders (user_id, customer_name, total_amount, payment_method, Notes, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("isdss", $user_id, $customer_name, $total, $payment_method, $notes);
        
        if ($stmt->execute()) {
            $order_id = $stmt->insert_id;
            
            // Thêm chi tiết đơn hàng
            $stmt2 = $conn->prepare("INSERT INTO order_items (order_id, product_name, product_price, quantity) VALUES (?, ?, ?, ?)");
            
            foreach ($_SESSION['cart'] as $item) {
                $stmt2->bind_param("isdi", $order_id, $item['name'], $item['price'], $item['quantity']);
                $stmt2->execute();
            }
            
            $stmt2->close();
            
            // Cập nhật daily_reports sau khi tạo đơn hàng
            try {
                $update_stmt = $conn->prepare("CALL UpdateDailyReport(CURDATE())");
                $update_stmt->execute();
                $update_stmt->close();
            } catch (Exception $e) {
                // Ignore error if procedure doesn't exist
            }
            
            // Xóa giỏ hàng
            unset($_SESSION['cart']);
            
            echo "<script>alert('Đặt hàng thành công! Mã đơn hàng: #$order_id'); window.location.href='order_success.php?id=$order_id';</script>";
        } else {
            echo "<script>alert('Có lỗi xảy ra: " . addslashes($stmt->error) . "'); window.history.back();</script>";
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo "<script>alert('Lỗi: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    }
    
    $conn->close();
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Thanh Toán - Thinker</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #1a237e 0%, #0d47a1 100%) !important;
      color: #ffffff !important;
      min-height: 100vh;
      padding: 50px 0;
    }
    .checkout-container {
      max-width: 800px;
      margin: 0 auto;
      background: #ffffff;
      border: 3px solid #e0e0e0;
      border-radius: 15px;
      padding: 40px;
      box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
    }
    .checkout-title {
      color: #2c3e50;
      margin-bottom: 30px;
      text-align: center;
      font-weight: bold;
    }
    .order-summary {
      background: #9c27b0;
      color: #ffffff;
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 30px;
      border: 3px solid #7b1fa2;
      box-shadow: 0 8px 25px rgba(156, 39, 176, 0.4);
    }
    .order-item {
      display: flex;
      justify-content: space-between;
      padding: 10px 0;
      border-bottom: none;
    }
    .total-row {
      font-size: 1.5rem;
      font-weight: bold;
      color: #e1bee7;
      margin-top: 15px;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
    }
    
    /* Style for form inputs */
    .form-control {
      background: #9c27b0 !important;
      border: 3px solid #7b1fa2 !important;
      color: #ffffff !important;
      border-radius: 10px !important;
      box-shadow: 0 4px 15px rgba(156, 39, 176, 0.3) !important;
    }
    
    .form-control:focus {
      background: #8e24aa !important;
      border-color: #6a1b9a !important;
      color: #ffffff !important;
      box-shadow: 0 0 0 0.3rem rgba(156, 39, 176, 0.4) !important;
      transform: scale(1.02) !important;
    }
    
    .form-control::placeholder {
      color: #e1bee7 !important;
      font-style: italic !important;
    }
    
    /* Button hover effect */
    .btn-primary:hover {
      background: #8e24aa !important;
      transform: translateY(-2px) !important;
      box-shadow: 0 8px 25px rgba(156, 39, 176, 0.6) !important;
    }
  </style>
</head>
<body>

  <div class="checkout-container">
    <h2 class="checkout-title"> Thanh Toán</h2>
    
    <div class="order-summary">
      <h4>Đơn hàng của bạn</h4>
      <?php foreach ($_SESSION['cart'] as $item): ?>
        <div class="order-item">
          <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?></span>
          <span><?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>đ</span>
        </div>
      <?php endforeach; ?>
      <div class="order-item total-row">
        <span>Tổng cộng:</span>
        <span><?php echo number_format($total, 0, ',', '.'); ?>đ</span>
      </div>
    </div>

    <form method="POST">
      <div class="mb-3">
        <label class="form-label" style="color: #2c3e50; font-weight: bold;">Tên khách hàng</label>
        <input type="text" class="form-control" name="customer_name" value="<?php echo htmlspecialchars($username); ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label" style="color: #2c3e50; font-weight: bold;"> Phương thức thanh toán</label>
        <select class="form-control" name="payment_method" required>
          <option value="cash">Tiền mặt (COD)</option>
          <option value="bank_transfer">Chuyển khoản ngân hàng</option>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label" style="color: #2c3e50; font-weight: bold;"> Ghi chú đơn hàng</label>
        <textarea class="form-control" name="notes" id="notes" rows="3" placeholder="Ghi chú về đơn hàng (tùy chọn)..." style="border: 2px solid #007bff;"></textarea>
      </div>

      <button type="submit" class="btn btn-primary w-100" style="background: #9c27b0; border: 3px solid #7b1fa2; padding: 15px; font-size: 1.2rem; font-weight: bold; color: white; border-radius: 10px; box-shadow: 0 6px 20px rgba(156, 39, 176, 0.4); transition: all 0.3s ease;">
         Đặt Hàng Ngay
      </button>
      <a href="cart.php" class="btn btn-secondary w-100 mt-2"> Quay lại giỏ hàng</a>
    </form>
  </div>
</body>
</html>
