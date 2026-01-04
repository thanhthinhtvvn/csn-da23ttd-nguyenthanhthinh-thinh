<?php
// ===================================
// DASHBOARD BÁO CÁO DOANH THU THINKER CAFE
// ===================================

session_start();
require_once 'dp.php/config.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.html");
    exit();
}

$conn = getConnection();

// Tự động kiểm tra và reset hàng tháng
define('INCLUDED_FROM_APP', true);
$resetResult = include 'admin/auto_monthly_check.php';

// Cập nhật báo cáo hôm nay bằng stored procedure
try {
    $stmt = $conn->prepare("CALL UpdateDailyReport(CURDATE())");
    $stmt->execute();
    $stmt->close();
} catch (Exception $e) {
    // Ignore error if procedure doesn't exist
}

// Tính tổng doanh thu tích lũy trực tiếp từ orders
$total_accumulated_revenue = 0;
try {
    // Tính trực tiếp từ bảng orders để đảm bảo chính xác
    $stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_revenue FROM orders");
    $stmt->execute();
    $result = $stmt->get_result();
    $accumulated = $result->fetch_assoc();
    $total_accumulated_revenue = $accumulated['total_revenue'];
    $stmt->close();
} catch (Exception $e) {
    $total_accumulated_revenue = 0;
}

// Cập nhật báo cáo hôm nay bằng stored procedure
try {
    $stmt = $conn->prepare("CALL UpdateDailyReport(CURDATE())");
    $stmt->execute();
    $stmt->close();
} catch (Exception $e) {
    // Ignore error if procedure doesn't exist
}

// Lấy báo cáo hôm nay từ bảng daily_reports đã được sửa
$today_report = null;
try {
    $stmt = $conn->prepare("SELECT * FROM daily_reports WHERE report_date = CURDATE()");
    $stmt->execute();
    $result = $stmt->get_result();
    $today_report = $result->fetch_assoc();
    $stmt->close();
    
    // Nếu không có báo cáo hôm nay, tạo mới
    if (!$today_report) {
        // Tính toán trực tiếp từ bảng orders cho hôm nay
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_orders,
                COALESCE(SUM(total_amount), 0) as total_revenue,
                COALESCE(SUM((SELECT SUM(quantity) FROM order_items WHERE order_id = orders.id)), 0) as total_products_sold
            FROM orders 
            WHERE DATE(created_at) = CURDATE()
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $today_report = $result->fetch_assoc();
        $stmt->close();
        
        // Lấy top product và customer
        $stmt2 = $conn->prepare("
            SELECT oi.product_name, SUM(oi.quantity) as total_sold
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE DATE(o.created_at) = CURDATE()
            GROUP BY oi.product_name
            ORDER BY total_sold DESC
            LIMIT 1
        ");
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        $top_product = $result2->fetch_assoc();
        $today_report['top_product'] = $top_product ? $top_product['product_name'] : 'Chưa có dữ liệu';
        $stmt2->close();
        
        $stmt3 = $conn->prepare("
            SELECT customer_name, COUNT(*) as order_count
            FROM orders 
            WHERE DATE(created_at) = CURDATE()
            GROUP BY customer_name
            ORDER BY order_count DESC
            LIMIT 1
        ");
        $stmt3->execute();
        $result3 = $stmt3->get_result();
        $top_customer = $result3->fetch_assoc();
        $today_report['top_customer'] = $top_customer ? $top_customer['customer_name'] : 'Chưa có dữ liệu';
        $stmt3->close();
    }
    
    // Đảm bảo không có giá trị NULL
    $today_report['total_orders'] = $today_report['total_orders'] ?? 0;
    $today_report['total_revenue'] = $today_report['total_revenue'] ?? 0;
    $today_report['total_products_sold'] = $today_report['total_products_sold'] ?? 0;
    $today_report['top_product'] = $today_report['top_product'] ?? 'Chưa có dữ liệu';
    $today_report['top_customer'] = $today_report['top_customer'] ?? 'Chưa có dữ liệu';
    
} catch (Exception $e) {
    $today_report = [
        'total_orders' => 0,
        'total_revenue' => 0,
        'total_products_sold' => 0,
        'top_product' => 'Chưa có dữ liệu',
        'top_customer' => 'Chưa có dữ liệu'
    ];
}

// Lấy báo cáo 7 ngày gần nhất từ bảng daily_reports
$weekly_reports = [];
try {
    $stmt = $conn->prepare("
        SELECT * FROM daily_reports 
        WHERE report_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        ORDER BY report_date DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    $weekly_reports = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    $weekly_reports = [];
}

// Lấy thống kê phương thức thanh toán
$payment_stats = [];
try {
    $stmt = $conn->prepare("
        SELECT 
            payment_method,
            COUNT(*) as count,
            SUM(total_amount) as revenue
        FROM orders 
        WHERE DATE(created_at) = CURDATE()
        GROUP BY payment_method
        ORDER BY revenue DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    $payment_stats = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    $payment_stats = [];
}

// Lấy top sản phẩm bán chạy
$top_products = [];
try {
    $stmt = $conn->prepare("
        SELECT 
            oi.product_name,
            SUM(oi.quantity) as total_sold,
            SUM(oi.quantity * oi.product_price) as revenue
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE DATE(o.created_at) = CURDATE()
        GROUP BY oi.product_name
        ORDER BY total_sold DESC
        LIMIT 5
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    $top_products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    $top_products = [];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Doanh Thu - Thinker Cafe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a237e 0%, #0d47a1 100%);
            color: white;
            min-height: 100vh;
        }
        .dashboard-card {
            background: #9c27b0;
            color: #ffffff;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(156, 39, 176, 0.4);
            border-left: 5px solid #7b1fa2;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }
        .chart-container {
            background: #8e24aa;
            color: #ffffff;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 8px 25px rgba(142, 36, 170, 0.3);
        }
        .table-container {
            background: #8e24aa;
            color: #ffffff;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 8px 25px rgba(142, 36, 170, 0.3);
        }
        
        .table-container .table {
            color: #ffffff;
        }
        
        .table-container .table th {
            background-color: #7b1fa2;
            color: #ffffff;
            border-color: #6a1b9a;
        }
        
        .table-container .table td {
            border-color: #9c27b0;
            color: #ffffff;
        }
        
        /* Force override any black backgrounds */
        .card, .bg-dark, .table-dark, 
        [style*="background: black"], 
        [style*="background-color: black"],
        [style*="background:#000"],
        [style*="background-color:#000"],
        .table-responsive,
        .table-bordered {
            background: #9c27b0 !important;
            background-color: #9c27b0 !important;
            color: #ffffff !important;
            border-color: #7b1fa2 !important;
        }
        
        /* Override Bootstrap table classes */
        .table-dark th, .table-dark td {
            background-color: #8e24aa !important;
            color: #ffffff !important;
            border-color: #7b1fa2 !important;
        }
        
        /* Override any dark elements */
        .bg-dark, .bg-secondary {
            background-color: #9c27b0 !important;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="text-center mb-4">
                    <i class="fas fa-chart-line"></i> Dashboard Doanh Thu Thinker Cafe
                </h1>
                <div class="text-center">
                    <button type="button" class="btn btn-outline-light me-2" data-bs-toggle="modal" data-bs-target="#addProductModal">
                        <i class="fas fa-plus"></i> Thêm Sản Phẩm
                    </button>
                    <a href="admin/update_order_status.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-edit"></i> Cập Nhật Đơn Hàng
                    </a>
                    <a href="admin/manage_products.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-cog"></i> Quản Lý Sản Phẩm
                    </a>
                    <a href="admin/monthly_history.php" class="btn btn-outline-warning me-2">
                        <i class="fas fa-calendar-alt"></i> Lịch Sử Tháng
                    </a>
                    <a href="order_history.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-history"></i> Lịch sử đơn hàng
                    </a>
                    <a href="menu.php" class="btn btn-outline-light">
                        <i class="fas fa-arrow-left"></i> Về Menu
                    </a>
                </div>
            </div>
        </div>

        <!-- Thống kê tổng quan hôm nay -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $today_report['total_orders'] ?? 0; ?></div>
                    <div class="stat-label"><i class="fas fa-shopping-cart"></i> Đơn hàng hôm nay</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($today_report['total_revenue'] ?? 0, 0, ',', '.'); ?>đ</div>
                    <div class="stat-label"><i class="fas fa-money-bill-wave"></i> Doanh thu hôm nay</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $today_report['total_products_sold'] ?? 0; ?></div>
                    <div class="stat-label"><i class="fas fa-coffee"></i> Sản phẩm đã bán</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $today_report['total_orders'] > 0 ? number_format(($today_report['total_revenue'] ?? 0) / $today_report['total_orders'], 0, ',', '.') : 0; ?>đ</div>
                    <div class="stat-label"><i class="fas fa-calculator"></i> Giá trị TB/đơn</div>
                </div>
            </div>
        </div>

        <!-- Thống kê tổng quan tích lũy -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stat-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                    <div class="stat-number" style="color: white;"><?php echo number_format($total_accumulated_revenue, 0, ',', '.'); ?>đ</div>
                    <div class="stat-label" style="color: white;"><i class="fas fa-chart-line"></i> Tổng Doanh Thu Tích Lũy</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card" style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);">
                    <div class="stat-number" style="color: white;">
                        <?php 
                        try {
                            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM orders");
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $total_orders_all = $result->fetch_assoc()['total'];
                            echo $total_orders_all;
                            $stmt->close();
                        } catch (Exception $e) {
                            echo "0";
                        }
                        ?>
                    </div>
                    <div class="stat-label" style="color: white;"><i class="fas fa-shopping-bag"></i> Tổng Đơn Hàng</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card" style="background: linear-gradient(135deg, #fd7e14 0%, #e83e8c 100%);">
                    <div class="stat-number" style="color: white;">
                        <?php 
                        if ($total_accumulated_revenue > 0 && isset($total_orders_all) && $total_orders_all > 0) {
                            echo number_format($total_accumulated_revenue / $total_orders_all, 0, ',', '.');
                        } else {
                            echo "0";
                        }
                        ?>đ
                    </div>
                    <div class="stat-label" style="color: white;"><i class="fas fa-chart-bar"></i> Giá Trị TB Tổng</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Báo cáo 7 ngày -->
            <div class="col-md-8">
                <div class="dashboard-card">
                    <h4><i class="fas fa-calendar-week"></i> Báo cáo 7 ngày gần nhất</h4>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Ngày</th>
                                    <th>Đơn hàng</th>
                                    <th>Doanh thu ngày</th>
                                    <th>Tổng tích lũy</th>
                                    <th>Sản phẩm</th>
                                    <th>Sản phẩm hot</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($weekly_reports)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Chưa có dữ liệu báo cáo</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($weekly_reports as $report): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($report['report_date'])); ?></td>
                                            <td><?php echo $report['total_orders']; ?></td>
                                            <td><?php echo number_format($report['total_revenue'], 0, ',', '.'); ?>đ</td>
                                            <td><strong><?php echo number_format($report['total_amount'] ?? 0, 0, ',', '.'); ?>đ</strong></td>
                                            <td><?php echo $report['total_products_sold']; ?></td>
                                            <td><?php echo $report['top_product'] ?? 'Chưa có dữ liệu'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Thống kê phương thức thanh toán -->
            <div class="col-md-4">
                <div class="dashboard-card">
                    <h4><i class="fas fa-credit-card"></i> Phương thức thanh toán hôm nay</h4>
                    <?php if (empty($payment_stats)): ?>
                        <p class="text-center text-muted">Chưa có giao dịch hôm nay</p>
                    <?php else: ?>
                        <?php foreach ($payment_stats as $stat): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                                <span>
                                    <?php 
                                    $methods = [
                                        'cash' => ' Tiền mặt',
                                        'bank_transfer' => ' Chuyển khoản',
                                        
                                    ];
                                    echo $methods[$stat['payment_method']] ?? $stat['payment_method'];
                                    ?>
                                </span>
                                <span>
                                    <strong><?php echo $stat['count']; ?></strong> đơn<br>
                                    <small><?php echo number_format($stat['revenue'], 0, ',', '.'); ?>đ</small>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Top sản phẩm -->
                <div class="dashboard-card">
                    <h4><i class="fas fa-star"></i> Top sản phẩm hôm nay</h4>
                    <?php if (empty($top_products)): ?>
                        <p class="text-center text-muted">Chưa có sản phẩm nào được bán</p>
                    <?php else: ?>
                        <?php foreach ($top_products as $index => $product): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                                <span>
                                    <strong>#<?php echo $index + 1; ?></strong> 
                                    <?php echo htmlspecialchars($product['product_name']); ?>
                                </span>
                                <span>
                                    <strong><?php echo $product['total_sold']; ?></strong> ly<br>
                                    <small><?php echo number_format($product['revenue'], 0, ',', '.'); ?>đ</small>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<!-- Modal Thêm Sản Phẩm -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #1a237e 0%, #3f51b5 100%); color: white;">
                <h5 class="modal-title" id="addProductModalLabel">
                    <i class="fas fa-plus-circle"></i> Thêm Sản Phẩm Mới
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addProductForm" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="productName" class="form-label">
                                    <i class="fas fa-tag"></i> Tên sản phẩm *
                                </label>
                                <input type="text" class="form-control" id="productName" name="name" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="productPrice" class="form-label">
                                    <i class="fas fa-money-bill-wave"></i> Giá (VNĐ) *
                                </label>
                                <input type="number" class="form-control" id="productPrice" name="price" min="1000" step="1000" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="productCategory" class="form-label">
                                    <i class="fas fa-list"></i> Danh mục
                                </label>
                                <select class="form-select" id="productCategory" name="category_id">
                                    <option value="">Chọn danh mục</option>
                                    <?php
                                    try {
                                        $categories = $conn->query("SELECT * FROM categories ORDER BY name");
                                        if ($categories) {
                                            while ($category = $categories->fetch_assoc()) {
                                                echo "<option value='" . $category['id'] . "'>" . htmlspecialchars($category['name']) . "</option>";
                                            }
                                        }
                                    } catch (Exception $e) {
                                        echo "<option value=''>Không có danh mục</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="productStatus" class="form-label">
                                    <i class="fas fa-toggle-on"></i> Trạng thái
                                </label>
                                <select class="form-select" id="productStatus" name="status">
                                    <option value="available">Có sẵn</option>
                                    <option value="unavailable">Hết hàng</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="productDescription" class="form-label">
                                    <i class="fas fa-align-left"></i> Mô tả
                                </label>
                                <textarea class="form-control" id="productDescription" name="description" rows="4" placeholder="Mô tả chi tiết về sản phẩm..."></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="productImage" class="form-label">
                                    <i class="fas fa-image"></i> Hình ảnh
                                </label>
                                <input type="file" class="form-control" id="productImage" name="image" accept="image/*">
                                <div class="form-text">Chấp nhận: JPG, PNG, GIF, WEBP (tối đa 5MB)</div>
                            </div>
                            
                            <div class="mb-3">
                                <div id="imagePreview" style="display: none;">
                                    <label class="form-label">Xem trước:</label>
                                    <img id="previewImg" src="" alt="Preview" style="max-width: 100%; height: 150px; object-fit: cover; border-radius: 8px; border: 2px solid #ddd;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Hủy
                    </button>
                    <button type="submit" name="add_product" class="btn btn-primary">
                        <i class="fas fa-save"></i> Thêm Sản Phẩm
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Preview hình ảnh
document.getElementById('productImage').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('imagePreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        document.getElementById('imagePreview').style.display = 'none';
    }
});

// Format giá tiền
document.getElementById('productPrice').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value) {
        e.target.value = parseInt(value);
    }
});

// Xử lý form submit
document.getElementById('addProductForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('add_product', '1');
    
    // Hiển thị loading
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang thêm...';
    submitBtn.disabled = true;
    
    fetch('admin/manage_products.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        if (data.includes('thành công') || data.includes('success')) {
            alert('✅ Thêm sản phẩm thành công!');
            location.reload(); // Reload để cập nhật dữ liệu
        } else {
            alert('❌ Có lỗi xảy ra khi thêm sản phẩm. Vui lòng thử lại.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Có lỗi xảy ra. Vui lòng thử lại.');
    })
    .finally(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});
</script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Force change any black backgrounds to purple
    function forceChangeDarkElements() {
        // Find all elements that might have dark backgrounds
        const selectors = [
            '.card',
            '.bg-dark',
            '.table-dark',
            '.table-responsive',
            '.table-bordered',
            '[style*="background: black"]',
            '[style*="background-color: black"]',
            '[style*="background:#000"]',
            '[style*="background-color:#000"]',
            'div[class*="dark"]',
            'table[class*="dark"]'
        ];
        
        selectors.forEach(selector => {
            const elements = document.querySelectorAll(selector);
            elements.forEach(el => {
                el.style.background = '#9c27b0';
                el.style.backgroundColor = '#9c27b0';
                el.style.color = '#ffffff';
                el.style.borderColor = '#7b1fa2';
                
                // Change text color of all children
                const children = el.querySelectorAll('*');
                children.forEach(child => {
                    if (child.tagName !== 'A' && child.tagName !== 'BUTTON') {
                        child.style.color = '#ffffff';
                    }
                });
            });
        });
        
        // Force change table headers and cells
        const tableHeaders = document.querySelectorAll('th');
        tableHeaders.forEach(th => {
            th.style.backgroundColor = '#7b1fa2';
            th.style.color = '#ffffff';
            th.style.borderColor = '#6a1b9a';
        });
        
        const tableCells = document.querySelectorAll('td');
        tableCells.forEach(td => {
            if (td.style.backgroundColor === 'black' || td.style.backgroundColor === '#000000') {
                td.style.backgroundColor = '#8e24aa';
                td.style.color = '#ffffff';
                td.style.borderColor = '#7b1fa2';
            }
        });
    }
    
    // Run on page load and periodically
    document.addEventListener('DOMContentLoaded', forceChangeDarkElements);
    setTimeout(forceChangeDarkElements, 500);
    setTimeout(forceChangeDarkElements, 1000);
    setTimeout(forceChangeDarkElements, 2000);
    
    // Watch for new elements being added
    const observer = new MutationObserver(forceChangeDarkElements);
    observer.observe(document.body, { childList: true, subtree: true });
    </script>
</body>
</html>