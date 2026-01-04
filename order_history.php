<?php
session_start();
require_once 'dp.php/config.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.html");
    exit();
}

$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'];

// Lấy tất cả đơn hàng của user
$orders = [];
try {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? OR customer_name = ? ORDER BY created_at DESC");
    $stmt->bind_param("is", $user_id, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        // Lấy chi tiết sản phẩm cho mỗi đơn hàng
        $stmt2 = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt2->bind_param("i", $row['id']);
        $stmt2->execute();
        $items = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt2->close();
        
        $row['items'] = $items;
        $orders[] = $row;
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lịch Sử Đơn Hàng - Thinker</title>
  <link rel="stylesheet" href="style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #000000 !important;
      color: #ffffff !important;
    }
   .user-info {
      display: inline-block;
      padding: 8px 15px;
      background: linear-gradient(135deg, #1a237e 0%, #3f51b5 100%);
      color: white;
      border-radius: 20px;
      font-weight: bold;
      margin-left: 10px;
      border: 2px solid #3f51b5;
    }
    .logout-btn {
      background: #e50d0dff;
      color: white;
      border: none;
      padding: 5px 15px;
      border-radius: 15px;
      margin-left: 10px;
      cursor: pointer;
      font-size: 14px;
    }
    .order-card {
      background: #9c27b0;
      color: #ffffff;
      border-radius: 10px;
      padding: 20px;
      margin-bottom: 20px;
      box-shadow: 0 8px 25px rgba(156, 39, 176, 0.4);
      border: 2px solid #7b1fa2;
    }
    .order-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 15px;
      padding-bottom: 15px;
      border-bottom: 2px solid rgba(255, 255, 255, 0.3);
    }
    .order-id {
      font-size: 1.3rem;
      font-weight: bold;
      color: #ffffff;
    }
    .order-date {
      color: #e1bee7;
      font-size: 0.9rem;
    }
    .order-status {
      padding: 5px 15px;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.9rem;
    }
    .product-list {
      background: #8e24aa;
      color: #ffffff;
      padding: 15px;
      border-radius: 8px;
      margin: 15px 0;
      border: 1px solid #7b1fa2;
    }
    .product-item {
      padding: 8px 0;
      border-bottom: none;
    }
    .product-item:last-child {
      border-bottom: none;
    }
    .order-total {
      font-size: 1.5rem;
      font-weight: bold;
      color: #ffffff;
      text-align: right;
      margin-top: 15px;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
    }
    
    /* Override text colors for purple background */
    .order-card p, .order-card span, .order-card div {
      color: #ffffff !important;
    }
    
    .order-card strong {
      color: #e1bee7 !important;
    }
    .view-detail-btn {
      background: linear-gradient(135deg, #310870ff 0%,);
      color: white;
      border: 2px solid #1a096cff;
      padding: 8px 20px;
      border-radius: 5px;
      text-decoration: none;
      display: inline-block;
      margin-top: 10px;
    }
    .view-detail-btn:hover {
      color: white;
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(251, 251, 251, 0.9);
    }
    
    .delete-order-btn {
      background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
      color: white;
      border: none;
      padding: 8px 20px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
      font-weight: bold;
      transition: all 0.3s ease;
      margin-left: 10px;
    }
    
    .delete-order-btn:hover {
      background: linear-gradient(135deg, #c82333 0%, #a71e2a 100%);
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
    }
  </style>
</head>
<body>

  <header>
    <h1>Thinker</h1>
    <p>Trợ thủ bán hàng hiệu quả</p>
  </header>

  <nav>
    
    <a href="menu.php">Thực Đơn</a>
    <a href="cart.php">Đơn Hàng</a>
    <a href="admin/caidat.php">Cài Đặt</a>
    
    <span class="user-info">Thinker Xin chào, <?php echo htmlspecialchars($username); ?></span>
    <button class="logout-btn" onclick="logout()">Đăng xuất</button>
  </nav>

  <div class="container mt-5 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2>Lịch Sử Đơn Hàng Của Bạn</h2>
      <a href="admin/caidat.php" class="btn" style="background: linear-gradient(135deg, #230481ff 0%); color: white; ">
        Quay về báo cáo
      </a>
    </div>
    
    <?php if (empty($orders)): ?>
      <div class="alert alert-info text-center">
        <h4>Bạn chưa có đơn hàng nào</h4>
        <p> Đặt hàng ngay để trải nghiệm dịch vụ của chúng tôi!</p>
        <a href="menu.php" class="btn btn-primary">Xem thực đơn</a>
      </div>
    <?php else: ?>
      <?php foreach ($orders as $order): ?>
        <div class="order-card">
          <div class="order-header">
            <div>
              <div class="order-id"> Đơn hàng #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></div>
              <div class="order-date"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
            </div>
            
          </div>

          <div class="row">
            <div class="col-md-6">
              <p><strong>Người nhận:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
            <div class="col-md-6">
              <p><strong>Thanh toán:</strong> 
                <?php 
                  $payment_methods = [
                    'cash' => ' Tiền mặt',
                    'bank_transfer' => 'Chuyển khoản',
                  ];
                  echo $payment_methods[$order['payment_method'] ?? 'cash'] ?? ($order['payment_method'] ?? 'Tiền mặt');
                ?>
              </p>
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
          </div>
         </div>
          <div class="product-list">
            <strong>Sản phẩm:</strong>
            <?php foreach ($order['items'] as $item): ?>
              <div class="product-item">
                <span><?php echo htmlspecialchars($item['product_name']); ?></span>
                <span class="float-end">
                  x<?php echo $item['quantity']; ?> = 
                  <strong><?php echo number_format(($item['subtotal'] ?? ($item['price'] * $item['quantity'])), 0, ',', '.'); ?>đ</strong>
                </span>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="order-total">
             Tổng: <?php echo number_format($order['total_amount'], 0, ',', '.'); ?>đ
          </div>

          <div class="text-end">
            <a href="order_success.php?id=<?php echo $order['id']; ?>" class="view-detail-btn" style="margin-right: 10px;">
              Xem chi tiết
            </a>
            <button class="delete-order-btn" onclick="deleteOrder(<?php echo $order['id']; ?>, '#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>')">
              Xóa đơn hàng
            </button>
          </div>
        </div>
      <?php endforeach; ?>
      
      
    <?php endif; ?>
  </div>

  <section id="contact">
    <footer class="coffee-footer">
      <h2>Bạn cần hỗ trợ điều gì?</h2>
      <p><strong>Địa chỉ: 1995 home, D5 street, precinct 5, Tra Vinh City, Vietnam</strong></p>
      <p><strong>Số điện thoại: 0326 896 869(thinh)</strong></p>
      <p><strong>Email: nguyenthanhthinh078@gmail.com</strong></p>

      <section class="payment-partners">
        <h2>Đối tác thanh toán</h2>
        <div class="payment-logos">
          <img src="Hinhanh/31.jpg" alt="Visa">
          <img src="Hinhanh/30.jpg" alt="MasterCard">
          <img src="Hinhanh/16.jpg" alt="Momo">
          <img src="Hinhanh/17.jpg" alt="ZaloPay">
          <img src="Hinhanh/18.jpg" alt="VNPay">
        </div>
      </section>
    </footer>
  </section>

  <script>
    function logout() {
      if (confirm('Bạn muốn đăng xuất?')) {
        window.location.href = 'dp.php/logout.php';
      }
    }

    function deleteOrder(orderId, orderNumber) {
      if (confirm(`Bạn có chắc muốn xóa đơn hàng ${orderNumber}?\n\nHành động này không thể hoàn tác!`)) {
        // Show loading
        const deleteBtn = event.target;
        const originalText = deleteBtn.textContent;
        deleteBtn.disabled = true;
        deleteBtn.textContent = 'Đang xóa...';
        
        fetch('admin/delete_order_handler.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          body: JSON.stringify({
            order_id: orderId
          })
        })
        .then(response => {
          const contentType = response.headers.get('content-type');
          if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Server không trả về JSON. Có thể có lỗi PHP.');
          }
          return response.json();
        })
        .then(data => {
          if (data.success) {
            alert('✅ Xóa đơn hàng thành công!');
            // Reload page to update order list
            window.location.reload();
          } else {
            alert('❌ Lỗi: ' + (data.message || 'Không thể xóa đơn hàng'));
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('❌ Có lỗi xảy ra: ' + error.message);
        })
        .finally(() => {
          // Reset button state
          deleteBtn.disabled = false;
          deleteBtn.textContent = originalText;
        });
      }
    }
  </script>

</body>
</html>
