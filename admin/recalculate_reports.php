<?php
/**
 * =====================================================
 * ☕ THINKER CAFE - RECALCULATE REPORTS
 * =====================================================
 * @description: Tính lại tất cả báo cáo daily_reports
 * @author: Thinker Team
 * @version: 1.0.0
 * =====================================================
 */

require_once '../dp.php/config.php';

try {
    $conn = getConnection();
    
    // Tính lại tổng doanh thu tích lũy từ bảng orders
    $totalStmt = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_revenue FROM orders");
    $totalStmt->execute();
    $result = $totalStmt->get_result();
    $totalData = $result->fetch_assoc();
    $totalRevenue = $totalData['total_revenue'];
    $totalStmt->close();
    
    // Cập nhật hoặc tạo mới record cho hôm nay
    $updateStmt = $conn->prepare("
        INSERT INTO daily_reports (report_date, total_amount, total_orders, total_revenue, total_products_sold, top_product, top_customer)
        VALUES (CURDATE(), ?, 0, 0, 0, 'Chưa có dữ liệu', 'Chưa có dữ liệu')
        ON DUPLICATE KEY UPDATE total_amount = VALUES(total_amount)
    ");
    $updateStmt->bind_param("d", $totalRevenue);
    $updateStmt->execute();
    $updateStmt->close();
    
    // Gọi stored procedure để cập nhật báo cáo hôm nay nếu có
    try {
        $procStmt = $conn->prepare("CALL UpdateDailyReport(CURDATE())");
        $procStmt->execute();
        $procStmt->close();
    } catch (Exception $e) {
        // Ignore if procedure doesn't exist
    }
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'message' => 'Đã cập nhật lại tổng doanh thu tích lũy: ' . number_format($totalRevenue) . 'đ',
        'total_revenue' => $totalRevenue
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ]);
}
?>