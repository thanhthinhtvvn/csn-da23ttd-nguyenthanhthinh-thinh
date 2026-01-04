<?php
/**
 * =====================================================
 * ☕ THINKER CAFE - DELETE ORDER HANDLER
 * =====================================================
 * @description: Xử lý xóa đơn hàng từ order_history.php
 * @author: Thinker Team
 * @version: 1.0.0
 * =====================================================
 */

header('Content-Type: application/json');
session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập để xóa đơn hàng']);
    exit;
}

// Kiểm tra method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method không hợp lệ']);
    exit;
}

// Đọc JSON data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']);
    exit;
}

$orderId = intval($data['order_id']);
$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID đơn hàng không hợp lệ']);
    exit;
}

require_once '../dp.php/config.php';

try {
    $conn = getConnection();
    
    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Không thể kết nối database']);
        exit;
    }
    
    // Kiểm tra đơn hàng có thuộc về user này không
    $checkStmt = $conn->prepare("SELECT id, customer_name FROM orders WHERE id = ? AND (user_id = ? OR customer_name = ?)");
    $checkStmt->bind_param("iis", $orderId, $userId, $username);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Đơn hàng không tồn tại hoặc bạn không có quyền xóa']);
        exit;
    }
    
    $orderData = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    // Bắt đầu transaction
    $conn->begin_transaction();
    
    try {
        // Xóa order_items trước (foreign key constraint)
        $deleteItemsStmt = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
        $deleteItemsStmt->bind_param("i", $orderId);
        $deleteItemsStmt->execute();
        $deleteItemsStmt->close();
        
        // Xóa order
        $deleteOrderStmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
        $deleteOrderStmt->bind_param("i", $orderId);
        $deleteOrderStmt->execute();
        
        if ($deleteOrderStmt->affected_rows > 0) {
            // Commit transaction
            $conn->commit();
            
            // Cập nhật lại daily_reports sau khi xóa đơn hàng
            try {
                // Gọi stored procedure để cập nhật báo cáo
                $updateStmt = $conn->prepare("CALL UpdateDailyReport(CURDATE())");
                $updateStmt->execute();
                $updateStmt->close();
            } catch (Exception $e) {
                // Nếu stored procedure không có, cập nhật thủ công
                // Tính lại tổng doanh thu tích lũy
                $recalcStmt = $conn->prepare("
                    UPDATE daily_reports 
                    SET total_amount = (SELECT COALESCE(SUM(total_amount), 0) FROM orders)
                    WHERE report_date = CURDATE()
                ");
                $recalcStmt->execute();
                $recalcStmt->close();
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Xóa đơn hàng thành công'
            ]);
        } else {
            // Rollback transaction
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Không có đơn hàng nào được xóa']);
        }
        
        $deleteOrderStmt->close();
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        throw $e;
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>