<?php
/**
 * Test file để debug lỗi thêm sản phẩm
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
session_start();

echo json_encode([
    'session_check' => isset($_SESSION['logged_in']) ? $_SESSION['logged_in'] : 'not_set',
    'method' => $_SERVER['REQUEST_METHOD'],
    'post_data' => $_POST,
    'files_data' => $_FILES,
    'current_dir' => __DIR__,
    'config_exists' => file_exists('../dp.php/config.php')
]);
?>