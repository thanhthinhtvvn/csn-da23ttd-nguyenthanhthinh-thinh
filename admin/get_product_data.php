<?php
/**
 * =====================================================
 * ☕ THINKER CAFE - GET PRODUCT DATA
 * =====================================================
 * @description: Lấy dữ liệu sản phẩm để sửa
 * @author: Thinker Team
 * @version: 1.0.1
 * =====================================================
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in JSON response

header('Content-Type: application/json');
session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập']);
    exit;
}

// Kiểm tra method GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Method không hợp lệ']);
    exit;
}

$productId = intval($_GET['id'] ?? 0);

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID sản phẩm không hợp lệ: ' . ($_GET['id'] ?? 'null')]);
    exit;
}

// Kiểm tra file config tồn tại
if (!file_exists('../dp.php/config.php')) {
    echo json_encode(['success' => false, 'message' => 'File config không tồn tại']);
    exit;
}

require_once '../dp.php/config.php';

try {
    $conn = getConnection();
    
    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Không thể kết nối database']);
        exit;
    }
    
    // Lấy dữ liệu sản phẩm với category name
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?
    ");
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Lỗi prepare statement: ' . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại với ID: ' . $productId]);
        exit;
    }
    
    $product = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'product' => $product
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>