<?php
/**
 * =====================================================
 * ☕ THINKER CAFE - MONTHLY HISTORY
 * =====================================================
 * @description: Xem lịch sử doanh thu các tháng
 * @author: Thinker Team
 * @version: 1.0.0
 * =====================================================
 */

session_start();
require_once '../dp.php/config.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.html");
    exit();
}

try {
    $conn = getConnection();
    
    // Lấy lịch sử doanh thu các tháng
    $stmt = $conn->prepare("SELECT * FROM monthly_archives ORDER BY archive_month DESC");
    $stmt->execute();
    $monthlyHistory = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Lấy doanh thu tháng hiện tại
    $currentMonth = date('Y-m');
    $stmt2 = $conn->prepare("
        SELECT 
            COUNT(*) as total_orders,
            COALESCE(SUM(total_amount), 0) as total_revenue,
            COALESCE(SUM((SELECT SUM(quantity) FROM order_items WHERE order_id = orders.id)), 0) as total_products_sold
        FROM orders 
        WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
    ");
    $stmt2->bind_param("s", $currentMonth);
    $stmt2->execute();
    $currentMonthData = $stmt2->get_result()->fetch_assoc();
    $stmt2->close();
    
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
    <title>Lịch Sử Doanh Thu Hàng Tháng - Thinker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #000; color: #fff; }
        .card { background-color: #1a1a1a; border: 1px solid #333; }
        .table-dark { background-color: #2a2a2a; }
        .current-month { background-color: #28a745; color: white; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>📊 Lịch Sử Doanh Thu Hàng Tháng</h2>
            <a href="../revenue_dashboard.php" class="btn btn-primary">Quay về Dashboard</a>
        </div>
        
        <!-- Tháng hiện tại -->
        <div class="card mb-4">
            <div class="card-header current-month">
                <h4>🗓️ Tháng Hiện Tại: <?php echo date('m/Y'); ?></h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <h5>Tổng Đơn Hàng</h5>
                        <h3><?php echo number_format($currentMonthData['total_orders']); ?></h3>
                    </div>
                    <div class="col-md-4">
                        <h5>Doanh Thu</h5>
                        <h3><?php echo number_format($currentMonthData['total_revenue']); ?>đ</h3>
                    </div>
                    <div class="col-md-4">
                        <h5>Sản Phẩm Bán</h5>
                        <h3><?php echo number_format($currentMonthData['total_products_sold']); ?></h3>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Lịch sử các tháng trước -->
        <?php if (!empty($monthlyHistory)): ?>
        <div class="card">
            <div class="card-header">
                <h4>📈 Lịch Sử Các Tháng Trước</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-dark table-striped">
                        <thead>
                            <tr>
                                <th>Tháng</th>
                                <th>Tổng Đơn Hàng</th>
                                <th>Doanh Thu</th>
                                <th>Sản Phẩm Bán</th>
                                <th>Ngày Lưu Trữ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($monthlyHistory as $month): ?>
                            <tr>
                                <td><strong><?php echo date('m/Y', strtotime($month['archive_month'] . '-01')); ?></strong></td>
                                <td><?php echo number_format($month['total_orders']); ?></td>
                                <td><?php echo number_format($month['total_revenue']); ?>đ</td>
                                <td><?php echo number_format($month['total_products_sold']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($month['archive_date'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="alert alert-info">
            <h5>ℹ️ Chưa có lịch sử</h5>
            <p>Chưa có dữ liệu lịch sử doanh thu các tháng trước. Hệ thống sẽ tự động lưu trữ khi sang tháng mới.</p>
        </div>
        <?php endif; ?>
        
        <div class="mt-4">
            <button class="btn btn-warning" onclick="manualReset()">🔄 Reset Thủ Công</button>
            <small class="text-muted ms-2">Chỉ sử dụng khi cần thiết</small>
        </div>
    </div>
    
    <script>
        function manualReset() {
            if (confirm('Bạn có chắc muốn reset doanh thu thủ công?\n\nHành động này sẽ lưu trữ doanh thu tháng hiện tại và bắt đầu tháng mới.')) {
                fetch('monthly_reset_handler.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ manual_reset: true })
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        window.location.reload();
                    }
                })
                .catch(error => {
                    alert('Có lỗi xảy ra: ' + error.message);
                });
            }
        }
    </script>
</body>
</html>