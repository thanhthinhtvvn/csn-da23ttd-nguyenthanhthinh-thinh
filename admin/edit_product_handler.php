<?php
/**
 * =====================================================
 * ☕ THINKER CAFE - EDIT PRODUCT HANDLER
 * =====================================================
 * @description: Xử lý cập nhật sản phẩm từ menu.php
 * @author: Thinker Team
 * @version: 1.0.0
 * =====================================================
 */

header('Content-Type: application/json');
session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập để sửa sản phẩm']);
    exit;
}

// Kiểm tra method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method không hợp lệ']);
    exit;
}

require_once '../dp.php/config.php';

try {
    $conn = getConnection();
    
    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Không thể kết nối database']);
        exit;
    }
    
    // Lấy dữ liệu từ form
    $productId = intval($_POST['product_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $categoryName = trim($_POST['category'] ?? 'Cà phê');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'available';
    
    // Validate dữ liệu
    if ($productId <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID sản phẩm không hợp lệ']);
        exit;
    }
    
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Tên sản phẩm không được để trống']);
        exit;
    }
    
    if ($price < 1000) {
        echo json_encode(['success' => false, 'message' => 'Giá sản phẩm phải từ 1.000đ trở lên']);
        exit;
    }
    
    // Kiểm tra sản phẩm có tồn tại không
    $checkStmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
    $checkStmt->bind_param("i", $productId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại']);
        exit;
    }
    
    $currentProduct = $checkResult->fetch_assoc();
    $imagePath = $currentProduct['image']; // Giữ ảnh cũ nếu không upload ảnh mới
    $checkStmt->close();
    
    // Tìm category_id từ tên category
    $categoryStmt = $conn->prepare("SELECT id FROM categories WHERE name = ? LIMIT 1");
    $categoryStmt->bind_param("s", $categoryName);
    $categoryStmt->execute();
    $categoryResult = $categoryStmt->get_result();
    
    if ($categoryResult->num_rows > 0) {
        $categoryRow = $categoryResult->fetch_assoc();
        $categoryId = $categoryRow['id'];
    } else {
        // Nếu không tìm thấy category, tạo mới
        $insertCategoryStmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
        $insertCategoryStmt->bind_param("s", $categoryName);
        $insertCategoryStmt->execute();
        $categoryId = $conn->insert_id;
        $insertCategoryStmt->close();
    }
    $categoryStmt->close();
    
    // Xử lý upload hình ảnh mới (nếu có)
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../Hinhanh/';
        
        // Tạo thư mục nếu chưa tồn tại
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        $fileType = $_FILES['image']['type'];
        $fileSize = $_FILES['image']['size'];
        
        if (!in_array($fileType, $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => 'Chỉ chấp nhận file ảnh (JPG, PNG, GIF)']);
            exit;
        }
        
        if ($fileSize > $maxSize) {
            echo json_encode(['success' => false, 'message' => 'File ảnh quá lớn (tối đa 5MB)']);
            exit;
        }
        
        // Tạo tên file unique
        $fileExtension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('product_') . '.' . $fileExtension;
        $targetPath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
            // Xóa ảnh cũ nếu không phải ảnh mặc định
            if ($imagePath && $imagePath !== 'Hinhanh/default.jpg' && file_exists('../' . $imagePath)) {
                unlink('../' . $imagePath);
            }
            $imagePath = 'Hinhanh/' . $fileName;
        } else {
            echo json_encode(['success' => false, 'message' => 'Không thể upload ảnh mới']);
            exit;
        }
    }
    
    // Cập nhật sản phẩm trong database
    $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, category_id = ?, description = ?, image = ?, status = ? WHERE id = ?");
    $stmt->bind_param("sdisssi", $name, $price, $categoryId, $description, $imagePath, $status, $productId);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode([
                'success' => true, 
                'message' => 'Cập nhật sản phẩm thành công'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Không có thay đổi nào được thực hiện']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi database: ' . $stmt->error]);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>