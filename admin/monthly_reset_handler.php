<?php
/**
 * =====================================================
 * ☕ THINKER CAFE - MONTHLY RESET HANDLER
 * =====================================================
 * @description: Xử lý reset doanh thu hàng tháng
 * @author: Thinker Team
 * @version: 1.0.0
 * =====================================================
 */

require_once '../dp.php/config.php';

try {
    $conn = getConnection();
    
    // Tạo bảng monthly_archives nếu chưa có
    $createTable = "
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
    $conn->query($createTable);
    
    // Tạo bảng settings nếu chưa có để lưu last_reset_month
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
    
    // Nếu đã sang tháng mới và chưa reset
    if ($lastResetMonth !== $currentMonth) {
        
        // Nếu có tháng trước, lưu trữ doanh thu tháng trước
        if (!empty($lastResetMonth)) {
            // Tính tổng doanh thu tháng trước
            $prevMonth = $lastResetMonth;
            $stmt = $conn->prepare("
                SELECT 
                    COUNT(*) as total_orders,
                    COALESCE(SUM(total_amount), 0) as total_revenue,
                    COALESCE(SUM((SELECT SUM(quantity) FROM order_items WHERE order_id = orders.id)), 0) as total_products_sold
                FROM orders 
                WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
            ");
            $stmt->bind_param("s", $prevMonth);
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
                $prevMonth, 
                $prevMonthData['total_orders'], 
                $prevMonthData['total_revenue'], 
                $prevMonthData['total_products_sold']
            );
            $archiveStmt->execute();
            $archiveStmt->close();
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
        
        echo json_encode([
            'success' => true, 
            'message' => 'Đã reset doanh thu cho tháng mới: ' . $currentMonth,
            'archived_month' => $lastResetMonth,
            'current_month' => $currentMonth
        ]);
    } else {
        echo json_encode([
            'success' => true, 
            'message' => 'Chưa cần reset, vẫn trong tháng: ' . $currentMonth
        ]);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
}
?>