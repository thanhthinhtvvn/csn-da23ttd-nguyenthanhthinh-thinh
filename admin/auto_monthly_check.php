<?php
/**
 * =====================================================
 * ☕ THINKER CAFE - AUTO MONTHLY CHECK
 * =====================================================
 * @description: Script tự động kiểm tra và reset hàng tháng
 * @author: Thinker Team
 * @version: 1.0.0
 * =====================================================
 * 
 * Cách sử dụng:
 * 1. Thêm vào cron job để chạy hàng ngày:
 *    0 0 1 * * /usr/bin/php /path/to/auto_monthly_check.php
 * 
 * 2. Hoặc gọi từ các trang khác:
 *    include 'admin/auto_monthly_check.php';
 */

// Chỉ cho phép chạy từ command line hoặc include
if (php_sapi_name() !== 'cli' && !defined('INCLUDED_FROM_APP')) {
    // Nếu được gọi từ web, đặt flag để cho phép
    define('INCLUDED_FROM_APP', true);
}

require_once __DIR__ . '/../dp.php/config.php';

function autoMonthlyCheck() {
    try {
        $conn = getConnection();
        
        // Tạo các bảng cần thiết nếu chưa có
        $createArchiveTable = "
        CREATE TABLE IF NOT EXISTS monthly_archives (
            id INT AUTO_INCREMENT PRIMARY KEY,
            archive_month VARCHAR(7) NOT NULL COMMENT 'Format: YYYY-MM',
            total_orders INT DEFAULT 0,
            total_revenue DECIMAL(15,2) DEFAULT 0.00,
            total_products_sold INT DEFAULT 0,
            archive_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_month (archive_month)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ";
        $conn->query($createArchiveTable);
        
        $createSettingsTable = "
        CREATE TABLE IF NOT EXISTS system_settings (
            setting_key VARCHAR(50) PRIMARY KEY,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ";
        $conn->query($createSettingsTable);
        
        // Lấy tháng hiện tại
        $currentMonth = date('Y-m');
        
        // Lấy tháng reset cuối cùng
        $stmt = $conn->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'last_reset_month'");
        $stmt->execute();
        $result = $stmt->get_result();
        $lastResetData = $result->fetch_assoc();
        $lastResetMonth = $lastResetData ? $lastResetData['setting_value'] : '';
        $stmt->close();
        
        $message = '';
        $needReset = false;
        
        // Nếu đã sang tháng mới
        if ($lastResetMonth !== $currentMonth) {
            $needReset = true;
            
            // Nếu có tháng trước, lưu trữ doanh thu tháng trước
            if (!empty($lastResetMonth)) {
                // Tính tổng doanh thu tháng trước
                $stmt = $conn->prepare("
                    SELECT 
                        COUNT(*) as total_orders,
                        COALESCE(SUM(total_amount), 0) as total_revenue,
                        COALESCE(SUM((SELECT SUM(quantity) FROM order_items WHERE order_id = orders.id)), 0) as total_products_sold
                    FROM orders 
                    WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
                ");
                $stmt->bind_param("s", $lastResetMonth);
                $stmt->execute();
                $result = $stmt->get_result();
                $prevMonthData = $result->fetch_assoc();
                $stmt->close();
                
                // Lưu vào monthly_archives
                $archiveStmt = $conn->prepare("
                    INSERT INTO monthly_archives (archive_month, total_orders, total_revenue, total_products_sold) 
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                    total_orders = VALUES(total_orders),
                    total_revenue = VALUES(total_revenue),
                    total_products_sold = VALUES(total_products_sold)
                ");
                $archiveStmt->bind_param("sidi", 
                    $lastResetMonth, 
                    $prevMonthData['total_orders'], 
                    $prevMonthData['total_revenue'], 
                    $prevMonthData['total_products_sold']
                );
                $archiveStmt->execute();
                $archiveStmt->close();
                
                $message = "Đã lưu trữ doanh thu tháng {$lastResetMonth}: " . number_format($prevMonthData['total_revenue']) . "đ. ";
            }
            
            // Cập nhật last_reset_month
            $updateStmt = $conn->prepare("
                INSERT INTO system_settings (setting_key, setting_value) 
                VALUES ('last_reset_month', ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            $updateStmt->bind_param("s", $currentMonth);
            $updateStmt->execute();
            $updateStmt->close();
            
            $message .= "Đã reset cho tháng mới: {$currentMonth}";
        } else {
            $message = "Vẫn trong tháng {$currentMonth}, chưa cần reset";
        }
        
        $conn->close();
        
        return [
            'success' => true,
            'need_reset' => $needReset,
            'message' => $message,
            'current_month' => $currentMonth,
            'last_reset_month' => $lastResetMonth
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Lỗi auto check: ' . $e->getMessage()
        ];
    }
}

// Chạy auto check
$result = autoMonthlyCheck();

// Nếu chạy từ command line, hiển thị kết quả
if (php_sapi_name() === 'cli') {
    echo "=== THINKER CAFE - AUTO MONTHLY CHECK ===\n";
    echo "Thời gian: " . date('Y-m-d H:i:s') . "\n";
    echo "Kết quả: " . ($result['success'] ? 'THÀNH CÔNG' : 'LỖI') . "\n";
    echo "Thông báo: " . $result['message'] . "\n";
    if (isset($result['need_reset'])) {
        echo "Cần reset: " . ($result['need_reset'] ? 'CÓ' : 'KHÔNG') . "\n";
    }
    echo "==========================================\n";
}

// Nếu được include từ web, trả về kết quả
if (defined('INCLUDED_FROM_APP')) {
    return $result;
}
?>