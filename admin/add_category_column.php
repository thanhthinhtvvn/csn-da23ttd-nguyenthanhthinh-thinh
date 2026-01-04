<?php
/**
 * Script thêm cột category vào bảng products
 */

require_once '../dp.php/config.php';

try {
    $conn = getConnection();
    
    // Kiểm tra cột category có tồn tại không
    $checkColumn = $conn->query("SHOW COLUMNS FROM products LIKE 'category'");
    
    if ($checkColumn->num_rows === 0) {
        // Thêm cột category
        $addColumn = $conn->query("ALTER TABLE products ADD COLUMN category VARCHAR(50) DEFAULT 'Cà phê' AFTER price");
        
        if ($addColumn) {
            echo "✅ Đã thêm cột 'category' vào bảng products thành công!";
        } else {
            echo "❌ Lỗi khi thêm cột: " . $conn->error;
        }
    } else {
        echo "ℹ️ Cột 'category' đã tồn tại trong bảng products.";
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "❌ Lỗi: " . $e->getMessage();
}
?>