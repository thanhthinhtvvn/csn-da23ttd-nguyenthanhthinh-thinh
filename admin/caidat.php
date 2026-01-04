<?php
session_start();
require_once '../dp.php/config.php';

$isLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$username = $isLoggedIn ? $_SESSION['username'] : '';
$user_id = $isLoggedIn ? $_SESSION['user_id'] : 0;

// Lấy dữ liệu đơn hàng từ database
$orders = [];
$totalRevenue = 0;
$totalOrders = 0;
$filterDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$filterType = isset($_GET['filter']) ? $_GET['filter'] : 'today';

if ($isLoggedIn) {
    try {
        $conn = getConnection();
        
        // Xây dựng query dựa trên bộ lọc
        $sql = "SELECT o.*, 
                (SELECT GROUP_CONCAT(CONCAT(oi.product_name, ' (x', oi.quantity, ')') SEPARATOR ', ')
                 FROM order_items oi WHERE oi.order_id = o.id) as items_detail
                FROM orders o 
                WHERE 1=1 ";
        
        if ($filterType == 'today') {
            $sql .= "AND DATE(o.created_at) = CURDATE() ";
        } elseif ($filterType == 'week') {
            $sql .= "AND YEARWEEK(o.created_at, 1) = YEARWEEK(CURDATE(), 1) ";
        } elseif ($filterType == 'month') {
            $sql .= "AND MONTH(o.created_at) = MONTH(CURDATE()) AND YEAR(o.created_at) = YEAR(CURDATE()) ";
        } elseif ($filterType == 'custom' && !empty($filterDate)) {
            $sql .= "AND DATE(o.created_at) = ? ";
        }
        
        $sql .= "ORDER BY o.created_at DESC";
        
        $stmt = $conn->prepare($sql);
        
        if ($filterType == 'custom' && !empty($filterDate)) {
            $stmt->bind_param("s", $filterDate);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
            $totalRevenue += $row['total_amount'];
            $totalOrders++;
        }
        
        $stmt->close();
        $conn->close();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Cài Đặt - Thinker</title>
  <link rel="stylesheet" href="../style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <style>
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
      background: #dc3545;
      color: white;
      border: none;
      padding: 5px 15px;
      border-radius: 15px;
      margin-left: 10px;
      cursor: pointer;
      font-size: 14px;
    }
  </style>
</head>
<body>

  <header>
    <h1>Thinker</h1>
    <p>Trợ thủ bán hàng hiệu quả</p>
  </header>

  <nav>
    
    <a href="../menu.php">Thực Đơn</a>
    <a href="../cart.php">Đơn Hàng</a>
    <a href="caidat.php">Cài Đặt</a>
    
    <?php if ($isLoggedIn): ?>
      <span class="user-info">Thinker Xin chào, <?php echo htmlspecialchars($username); ?></span>
      <button class="logout-btn" onclick="logout()">Đăng xuất</button>
    <?php else: ?>
      <a href="../login.html">Đăng nhập</a>
      <a href="../register.html">Đăng ký</a>
    <?php endif; ?>
  </nav>

  <div class="container mt-5">
    <?php if (!$isLoggedIn): ?>
      <div class="alert alert-warning text-center">
        <h4>Vui lòng đăng nhập để xem báo cáo doanh thu</h4>
        <a href="../login.html" class="btn btn-primary">Đăng nhập ngay</a>
      </div>
    <?php else: ?>
      <h3 class="mb-4 text-center">Báo Cáo Doanh Thu </h3>
      
      <!-- Bộ lọc -->
     <div class="text-center mt-4">  
        <a href="../order_history.php" class="btn" style="background: linear-gradient(135deg, #2a0968ff 0%); color: white; border: none; margin: 5px;">Lịch sử đơn hàng</a>
        <button class="btn" onclick="window.print()" style="background: linear-gradient(135deg, #2a0968ff 0%); color: white; border: none; margin: 5px;"> In báo cáo</button>
      </div>

      <div class="card mb-4">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Lọc theo:</label>
              <select name="filter" class="form-select" onchange="toggleDatePicker(this.value)">
                <option value="today" <?php echo $filterType == 'today' ? 'selected' : ''; ?>>Hôm nay</option>
                <option value="week" <?php echo $filterType == 'week' ? 'selected' : ''; ?>>Tuần này</option>
                <option value="month" <?php echo $filterType == 'month' ? 'selected' : ''; ?>>Tháng này</option>
                <option value="all" <?php echo $filterType == 'all' ? 'selected' : ''; ?>>Tất cả</option>
                <option value="custom" <?php echo $filterType == 'custom' ? 'selected' : ''; ?>>Chọn ngày</option>
              </select>
            </div>
            <div class="col-md-4" id="datePicker" style="display: <?php echo $filterType == 'custom' ? 'block' : 'none'; ?>;">
              <label class="form-label">Chọn ngày:</label>
              <input type="date" name="date" class="form-control" value="<?php echo $filterDate; ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
              <button type="submit" class="btn btn-primary me-2"> Lọc</button>
              <a href="caidat.php" class="btn btn-secondary"> Làm mới</a>
            </div>
          </form>
        </div>
      </div>


      <script>
        function toggleDatePicker(value) {
          document.getElementById('datePicker').style.display = value === 'custom' ? 'block' : 'none';
        }
      </script>

      <div class="table-responsive">
        <table class="table table-bordered table-striped">
          <thead class="table-dark text-center">
            <tr>
              <th>Mã đơn</th>
              <th>Thời gian</th>
              <th>Khách hàng</th>
              <th>Chi tiết sản phẩm</th>
              <th>Tổng tiền(đ)</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($orders)): ?>
              <tr>
                <td colspan="6" class="text-center text-muted">
                  Chưa có đơn hàng nào hôm nay.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($orders as $order): ?>
                <tr>
                  <td class="text-center">#<?php echo $order['id']; ?></td>
                  <td class="text-center"><?php echo date('H:i', strtotime($order['created_at'])); ?></td>
                  <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                  <td><?php echo $order['items_detail'] ?? 'Không có chi tiết'; ?></td>
                  <td class="text-end"><?php echo number_format($order['total_amount'], 0, ',', '.'); ?>đ</td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="row mt-4">
        <div class="col-md-4">
          <div class="card">
            <div class="card-body">
              <h5 class="card-title">Tổng số đơn (<?php 
                switch($filterType) {
                  case 'today': echo 'Hôm nay'; break;
                  case 'week': echo 'Tuần này'; break;
                  case 'month': echo 'Tháng này'; break;
                  case 'all': echo 'Tất cả'; break;
                  case 'custom': echo 'Ngày ' . date('d/m/Y', strtotime($filterDate)); break;
                }
              ?>)</h5>
              <h2 style="color: white !important;"><?php echo $totalOrders; ?></h2>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card">
            <div class="card-body">
              <h5 class="card-title">Doanh thu (<?php 
                switch($filterType) {
                  case 'today': echo 'Hôm nay'; break;
                  case 'week': echo 'Tuần này'; break;
                  case 'month': echo 'Tháng này'; break;
                  case 'all': echo 'Tất cả'; break;
                  case 'custom': echo 'Ngày ' . date('d/m/Y', strtotime($filterDate)); break;
                }
              ?>)</h5>
              <h2 style="color: white !important;"><?php echo number_format($totalRevenue, 0, ',', '.'); ?>đ</h2>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card" style="background: linear-gradient(135deg, #240686ff 0%);">
            <div class="card-body">
              <h5 class="card-title" style="color: white;"> Tổng Doanh Thu Tích Lũy</h5>
              <h2 style="color: white !important;">
                <?php 
                try {
                  $conn_total = getConnection();
                  // Tính trực tiếp từ bảng orders thay vì daily_reports
                  $total_stmt = $conn_total->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_revenue FROM orders");
                  $total_stmt->execute();
                  $total_result = $total_stmt->get_result();
                  $total_row = $total_result->fetch_assoc();
                  $accumulated_total = $total_row['total_revenue'];
                  echo number_format($accumulated_total, 0, ',', '.');
                  $total_stmt->close();
                  $conn_total->close();
                } catch (Exception $e) {
                  echo "0";
                }
                ?>đ
              </h2>
            </div>
          </div>
        </div>
      </div>
      <style>
        @media print {
          nav, footer, .btn, .card-body form { display: none !important; }
          .container { max-width: 100% !important; }
        }
      </style>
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
          <img src="../Hinhanh/31.jpg" alt="Visa">
          <img src="../Hinhanh/30.jpg" alt="MasterCard">
          <img src="../Hinhanh/16.jpg" alt="Momo">
          <img src="../Hinhanh/17.jpg" alt="ZaloPay">
          <img src="../Hinhanh/18.jpg" alt="VNPay">
        </div>
      </section>
      <p>&copy; January 1, 2026 Thinker - Trợ thủ bán hàng hiệu quả dành cho khách hàng.</p>
    </footer>
  </section>

  <script>
    function logout() {
      if (confirm('Bạn có chắc muốn đăng xuất?')) {
        window.location.href = '../dp.php/logout.php';
      }
    }
  </script>

</body>
</html>