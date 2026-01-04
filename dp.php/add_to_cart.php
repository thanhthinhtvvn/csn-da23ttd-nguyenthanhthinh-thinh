<?php
// File xử lý thêm sản phẩm vào giỏ hàng
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_name = $_POST['product_name'];
    $product_price = floatval($_POST['product_price']);
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    
    // Khởi tạo giỏ hàng nếu chưa có
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }
    
    // Kiểm tra sản phẩm đã có trong giỏ chưa
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['name'] == $product_name) {
            $item['quantity'] += $quantity;
            $found = true;
            break;
        }
    }
    
    // Nếu chưa có, thêm mới
    if (!$found) {
        $_SESSION['cart'][] = array(
            'name' => $product_name,
            'price' => $product_price,
            'quantity' => $quantity
        );
    }
    
    echo "<script>alert('Đã thêm vào giỏ hàng!'); window.history.back();</script>";
}
?>
