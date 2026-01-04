<?php
/**
 * =====================================================
 * ☕ THINKER CAFE - ADD PRODUCT HANDLER
 * =====================================================
 * @description: Xử lý thêm sản phẩm mới từ menu.php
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
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập để thêm sản phẩm']);
    exit;
}

// Kiểm tra method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method không hợp lệ']);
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
    
    // Lấy dữ liệu từ form
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $categoryName = trim($_POST['category'] ?? 'Cà phê');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'available';
    
    // Validate dữ liệu
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Tên sản phẩm không được để trống']);
        exit;
    }
    
    if ($price < 1000) {
        echo json_encode(['success' => false, 'message' => 'Giá sản phẩm phải từ 1.000đ trở lên']);
        exit;
    }
    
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
    
    // Xử lý upload hình ảnh
    $imagePath = 'Hinhanh/default.jpg'; // Ảnh mặc định
    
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
            $imagePath = 'Hinhanh/' . $fileName;
        } else {
            echo json_encode(['success' => false, 'message' => 'Không thể upload ảnh']);
            exit;
        }
    }
    
    // Kiểm tra bảng products tồn tại
    $checkTable = $conn->query("SHOW TABLES LIKE 'products'");
    if ($checkTable->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Bảng products không tồn tại']);
        exit;
    }
    
    // Thêm sản phẩm vào database với category_id
    $stmt = $conn->prepare("INSERT INTO products (name, price, category_id, description, image, status) VALUES (?, ?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Lỗi prepare statement: ' . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("sdisss", $name, $price, $categoryId, $description, $imagePath, $status);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Thêm sản phẩm thành công',
            'product_id' => $conn->insert_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi database: ' . $stmt->error]);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>