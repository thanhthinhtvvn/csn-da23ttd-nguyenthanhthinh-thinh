<?php
/**
 * Debug categories và products
 */

require_once '../dp.php/config.php';

echo "<h2>Debug Categories và Products</h2>";

try {
    $conn = getConnection();
    
    echo "<h3>1. Tất cả categories:</h3>";
    $categories = $conn->query("SELECT * FROM categories ORDER BY id");
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Name</th><th>Created At</th></tr>";
    while ($cat = $categories->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $cat['id'] . "</td>";
        echo "<td>" . htmlspecialchars($cat['name']) . "</td>";
        echo "<td>" . $cat['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>2. Tất cả products với category:</h3>";
    $products = $conn->query("
        SELECT p.id, p.name, p.category_id, c.name as category_name, p.status 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.category_id, p.id
    ");
    echo "<table border='1'>";
    echo "<tr><th>Product ID</th><th>Product Name</th><th>Category ID</th><th>Category Name</th><th>Status</th></tr>";
    while ($prod = $products->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $prod['id'] . "</td>";
        echo "<td>" . htmlspecialchars($prod['name']) . "</td>";
        echo "<td>" . $prod['category_id'] . "</td>";
        echo "<td>" . htmlspecialchars($prod['category_name']) . "</td>";
        echo "<td>" . $prod['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>3. Đếm sản phẩm theo category:</h3>";
    $count = $conn->query("
        SELECT c.name as category_name, COUNT(p.id) as product_count
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id AND p.status = 'available'
        GROUP BY c.id, c.name
        ORDER BY c.id
    ");
    echo "<table border='1'>";
    echo "<tr><th>Category</th><th>Product Count</th></tr>";
    while ($cnt = $count->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($cnt['category_name']) . "</td>";
        echo "<td>" . $cnt['product_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    $conn->close();
} catch (Exception $e) {
    echo "Lỗi: " . $e->getMessage();
}
?>