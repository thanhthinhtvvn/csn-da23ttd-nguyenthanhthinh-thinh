<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('DB_HOST', 'localhost');        //  Địa chỉ server database
define('DB_USER', 'root');             // Tên đăng nhập database
define('DB_PASS', '');                 // Mật khẩu database
define('DB_NAME', 'thinker_cafe');     // Tên database chính

//  HÀM KẾT NỐI DATABASE
/**
 * Tạo kết nối MySQL an toàn với xử lý lỗi
 * 
 * @return mysqli|null Đối tượng kết nối MySQL hoặc null nếu lỗi
 * @throws Exception Nếu không thể kết nối database
 * 
 * @example
 * $conn = getConnection();
 * $result = $conn->query("SELECT * FROM products");
 */
function getConnection() {
    // TẠO KẾT NỐI MYSQL
   
    /**
     * Khởi tạo kết nối MySQLi với thông tin đã cấu hình
     */
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    // KIỂM TRA VÀ XỬ LÝ LỖI
    /**
     * Kiểm tra kết nối có thành công không
     * Nếu lỗi, hiển thị thông báo hướng dẫn người dùng
     */
    if ($conn->connect_error) {
        $errorMessage = "Lỗi kết nối database: " . addslashes($conn->connect_error);
        $troubleshoot = "\\n\\nVui lòng kiểm tra:\\n1. XAMPP MySQL đã chạy chưa\\n2. Database thinker_cafe đã tạo chưa";
        
        die("<script>
            alert('{$errorMessage}{$troubleshoot}'); 
            window.location.href='../register.html';
        </script>");
    }
    //  CẤU HÌNH CHARSET UTF-8
   
    
    /**
     * Đặt charset UTF-8 để hỗ trợ tiếng Việt và emoji
     * utf8mb4 hỗ trợ đầy đủ Unicode bao gồm emoji
     */
    $conn->set_charset("utf8mb4");
    //  TRẢ VỀ KẾT NỐI THÀNH CÔNG
    return $conn;
}

