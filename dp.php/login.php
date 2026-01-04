<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (empty($username) || empty($password)) {
        echo "<script>alert('Vui lòng nhập đầy đủ thông tin!'); window.history.back();</script>";
        exit();
    }
    
    try {
        $conn = getConnection();
        
        // Tìm user trong database
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Kiểm tra password
            if (password_verify($password, $user['password'])) {
                // Đăng nhập thành công
                $_SESSION['logged_in'] = true;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                
                // Redirect đến menu
                header("Location: ../menu.php");
                exit();
            } else {
                echo "<script>alert('Sai mật khẩu!'); window.history.back();</script>";
            }
        } else {
            echo "<script>alert('Tài khoản không tồn tại!'); window.history.back();</script>";
        }
        
        $stmt->close();
        $conn->close();
        
    } catch (Exception $e) {
        echo "<script>alert('Lỗi: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    }
} else {
    header("Location: ../login.html");
    exit();
}
?>