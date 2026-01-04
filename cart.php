<?php
session_start();
require_once 'dp.php/config.php';

// Xử lý xóa sản phẩm
if (isset($_GET['remove'])) {
    $index = intval($_GET['remove']);
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Reindex array
    }
    header("Location: cart.php");
    exit();
}

// Xử lý xóa toàn bộ giỏ hàng
if (isset($_GET['clear'])) {
    unset($_SESSION['cart']);
    header("Location: cart.php");
    exit();
}

// Tính tổng tiền
$total = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
}

$isLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$username = $isLoggedIn ? $_SESSION['username'] : '';
$user_id = $isLoggedIn ? $_SESSION['user_id'] : 0;

// Lấy lịch sử đơn hàng nếu đã đăng nhập
$orders = [];
if ($isLoggedIn) {
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            // Lấy chi tiết sản phẩm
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
        // Không làm gì nếu có lỗi
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đơn Hàng - Thinker</title>
  <link rel="stylesheet" href="style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="simple_black_fix.js"></script>
  <style>
    body {
      background: linear-gradient(135deg, #1a237e 0%, #0d47a1 100%);
      color: #ffffff;
    }
    .user-info {
      display: inline-block;
      padding: 8px 15px;
      background: linear-gradient(135deg, #0e1993ff 0%);
      color: white;
      border-radius: 20px;
      font-weight: bold;
      margin-left: 10px;
      
    }
    .logout-btn {
      background: #dc3545;
      color: white;
      border: none;
      padding: 5px 15px;
      border-radius: 15px;
      margin-left: 10px;
      cursor: pointer;
      font-size: 14px;
    }
    .logout-btn:hover {
      background: #c82333;
    }
    .cart-container {
      max-width: 1400px;
      width: 90%;
      margin: 50px auto;
      padding: 20px;
      min-height: 60vh;
    }
    .cart-title {
      font-size: 2.5rem;
      margin-bottom: 30px;
      text-align: center;
      color: #ffffff;
      text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
    }
    .cart-item {
      background: rgba(255, 255, 255, 0.9);
      border: 1px solid #ddd;
      border-radius: 10px;
      padding: 25px 30px;
      margin-bottom: 15px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      width: 100%;
      min-width: 600px;
    }
    .item-info {
      flex: 1;
    }
    .item-name {
      font-size: 1.3rem;
      font-weight: bold;
      margin-bottom: 8px;
      color: #1a237e;
    }
    .item-price {
      color: #666;
      font-size: 1.1rem;
    }
    .btn-remove {
      background: #e74c3c;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 5px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }
    .btn-remove:hover {
      background: #c0392b;
      color: white;
    }
    .cart-total {
      background: rgba(255, 255, 255, 0.95);
      border: 2px solid #3f51b5;
      padding: 35px 40px;
      border-radius: 15px;
      margin-top: 30px;
      text-align: center;
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
      width: 100%;
      min-width: 600px;
      margin-left: auto;
      margin-right: auto;
    }
    .total-amount {
      font-size: 2.5rem;
      color: #1a237e;
      font-weight: bold;
      margin: 20px 0;
    }
    .btn-checkout {
      background: linear-gradient(135deg, #132380ff 0%);
      color: white;
      border: none;
      padding: 15px 40px;
      font-size: 1.2rem;
      font-weight: bold;
      border-radius: 10px;
      margin-top: 20px;
      cursor: pointer;
      width: 100%;
      transition: all 0.3s ease;
    }
    .btn-checkout:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(63, 81, 181, 0.6);
    }
    .btn-clear {
      background: #e74c3c;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 5px;
      margin-top: 10px;
      text-decoration: none;
      display: inline-block;
    }
    .btn-clear:hover {
      background: #c0392b;
      color: white;
    }
    .empty-cart {
      text-align: center;
      padding: 100px 20px;
      color: #ffffff;
    }
    .empty-cart h2 {
      font-size: 2.5rem;
      margin-bottom: 20px;
      color: #ffffff;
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
    
    <?php if ($isLoggedIn): ?>
      <span class="user-info">Thinker Xin chào, <?php echo htmlspecialchars($username); ?></span>
      <button class="logout-btn" onclick="logout()">Đăng xuất</button>
    <?php else: ?>
      <a href="login.html">Đăng nhập</a>
      <a href="register.html">Đăng ký</a>
    <?php endif; ?>
  </nav>

  <div class="cart-container">
    <h1 class="cart-title">Đơn Hàng</h1>

    <?php if (empty($_SESSION['cart'])): ?>
      <div class="empty-cart">
        <div class="empty-cart-icon"></div>
        <h2>Giỏ hàng trống.</h2>
        <p style="font-size: 1.2rem; margin-bottom: 30px;">Hãy thêm sản phẩm vào giỏ hàng của bạn!</p>
        <a href="index.php" class="btn btn-primary btn-lg">Quay về trang chủ</a>
      </div>
    <?php else: ?>
      
      <?php foreach ($_SESSION['cart'] as $index => $item): ?>
        <div class="cart-item">
          <div class="item-info">
            <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
            <div class="item-price">
              <?php echo number_format($item['price'], 0, ',', '.'); ?>đ x <?php echo $item['quantity']; ?> = 
              <strong><?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>đ</strong>
            </div>
          </div>
          <a href="cart.php?remove=<?php echo $index; ?>" class="btn-remove" onclick="return confirm('Xóa sản phẩm này?')">Xóa</a>
        </div>
      <?php endforeach; ?>
      <div>
         <a href="cart.php?clear=1" class="btn-clear" onclick="return confirm('Xóa toàn bộ giỏ hàng?')"> Xóa đơn hàng</a>
      </div>
      <div class="cart-total">
        <h3>Tổng tiền:</h3>
        <div class="total-amount"><?php echo number_format($total, 0, ',', '.'); ?></div>
        
        <button class="btn-checkout" onclick="checkout()">Thanh toán</button>
      </div>

    <?php endif; ?>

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

    function checkout() {
      <?php if ($isLoggedIn): ?>
        // Nếu đã đăng nhập, chuyển đến trang thanh toán
        window.location.href = 'checkout.php';
      <?php else: ?>
        // Nếu chưa đăng nhập, yêu cầu đăng nhập trước
        if (confirm('Bạn cần đăng nhập để thanh toán. Chuyển đến trang đăng nhập?')) {
          window.location.href = 'login.html';
        }
      <?php endif; ?>
    }
  </script>

</body>
</html>
