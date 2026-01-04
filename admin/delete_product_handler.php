<?php
/**
 * =====================================================
 * ☕ THINKER CAFE - DELETE PRODUCT HANDLER
 * =====================================================
 * @description: Xử lý xóa sản phẩm từ menu.php
 * @author: Thinker Team
 * @version: 1.0.0
 * =====================================================
 */

header('Content-Type: application/json');
session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập để xóa sản phẩm']);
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

if (!$data || !isset($data['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']);
    exit;
}

$productId = intval($data['product_id']);

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID sản phẩm không hợp lệ']);
    exit;
}

require_once '../dp.php/config.php';

try {
    $conn = getConnection();
    
    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Không thể kết nối database']);
        exit;
    }
    
    // Kiểm tra sản phẩm có tồn tại không
    $checkStmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
    $checkStmt->bind_param("i", $productId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại']);
        exit;
    }
    
    $productData = $checkResult->fetch_assoc();
    $productName = $productData['name'];
    $checkStmt->close();
    
    // Kiểm tra sản phẩm có trong đơn hàng nào không
    $orderCheckStmt = $conn->prepare("SELECT COUNT(*) as order_count FROM order_items WHERE product_name = ?");
    $orderCheckStmt->bind_param("s", $productName);
    $orderCheckStmt->execute();
    $orderResult = $orderCheckStmt->get_result();
    $orderData = $orderResult->fetch_assoc();
    $orderCheckStmt->close();
    
    if ($orderData['order_count'] > 0) {
        // Nếu có trong đơn hàng, chỉ đổi status thành 'deleted' thay vì xóa hoàn toàn
        $updateStmt = $conn->prepare("UPDATE products SET status = 'deleted' WHERE id = ?");
        $updateStmt->bind_param("i", $productId);
        
        if ($updateStmt->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => 'Đã ẩn sản phẩm khỏi menu (sản phẩm có trong đơn hàng nên không xóa hoàn toàn)'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi khi ẩn sản phẩm: ' . $updateStmt->error]);
        }
        $updateStmt->close();
    } else {
        // Nếu không có trong đơn hàng nào, xóa hoàn toàn
        $deleteStmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $deleteStmt->bind_param("i", $productId);
        
        if ($deleteStmt->execute()) {
            if ($deleteStmt->affected_rows > 0) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Xóa sản phẩm thành công'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Không có sản phẩm nào được xóa']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi khi xóa sản phẩm: ' . $deleteStmt->error]);
        }
        $deleteStmt->close();
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>