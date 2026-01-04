<?php
/**
 * =====================================================
 * ☕ THINKER CAFE - GET MONTHLY REVENUE
 * =====================================================
 * @description: Lấy doanh thu theo tháng (reset hàng tháng)
 * @author: Thinker Team
 * @version: 1.0.0
 * =====================================================
 */

require_once '../dp.php/config.php';

function getMonthlyRevenue() {
    try {
        $conn = getConnection();
        
        // Tự động kiểm tra và reset nếu cần
        include 'monthly_reset_handler.php';
        
        // Lấy doanh thu tháng hiện tại
        $currentMonth = date('Y-m');
        
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_orders,
                COALESCE(SUM(total_amount), 0) as total_revenue,
                COALESCE(SUM((SELECT SUM(quantity) FROM order_items WHERE order_id = orders.id)), 0) as total_products_sold
            FROM orders 
            WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
        ");
        $stmt->bind_param("s", $currentMonth);
        $stmt->execute();
        $result = $stmt->get_result();
        $monthlyData = $result->fetch_assoc();
        $stmt->close();
        
        // Lấy doanh thu tích lũy từ tất cả các tháng
        $stmt2 = $conn->prepare("
            SELECT COALESCE(SUM(total_amount), 0) as accumulated_revenue 
            FROM orders
        ");
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        $accumulatedData = $result2->fetch_assoc();
        $stmt2->close();
        
        $conn->close();
        
        return [
            'monthly' => $monthlyData,
            'accumulated' => $accumulatedData['accumulated_revenue'],
            'current_month' => $currentMonth
        ];
        
    } catch (Exception $e) {
        return [
            'monthly' => ['total_orders' => 0, 'total_revenue' => 0, 'total_products_sold' => 0],
            'accumulated' => 0,
            'current_month' => date('Y-m'),
            'error' => $e->getMessage()
        ];
    }
}

// Nếu được gọi trực tiếp, trả về JSON
if (basename($_SERVER['PHP_SELF']) === 'get_monthly_revenue.php') {
    header('Content-Type: application/json');
    echo json_encode(getMonthlyRevenue());
}
?>