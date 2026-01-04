<?php
/**
 * 💾 THINKER CAFE - DATABASE BACKUP SCRIPT
 * Tự động backup database để tránh mất dữ liệu
 */

require_once 'dp.php/config.php';

// Cấu hình backup
$backup_dir = 'backups/';
$backup_filename = 'thinker_cafe_backup_' . date('Y-m-d_H-i-s') . '.sql';
$backup_path = $backup_dir . $backup_filename;

// Tạo thư mục backup nếu chưa có
if (!file_exists($backup_dir)) {
    mkdir($backup_dir, 0777, true);
}

try {
    $conn = getConnection();
    
    // Lấy danh sách tất cả bảng
    $tables = [];
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_array()) {
        $tables[] = $row[0];
    }
    
    $sql_dump = "-- THINKER CAFE DATABASE BACKUP\n";
    $sql_dump .= "-- Created: " . date('Y-m-d H:i:s') . "\n";
    $sql_dump .= "-- Database: thinker_cafe\n\n";
    
    $sql_dump .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";
    
    // Backup từng bảng
    foreach ($tables as $table) {
        // Lấy cấu trúc bảng
        $result = $conn->query("SHOW CREATE TABLE `$table`");
        $row = $result->fetch_array();
        
        $sql_dump .= "-- Table: $table\n";
        $sql_dump .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql_dump .= $row[1] . ";\n\n";
        
        // Lấy dữ liệu bảng
        $result = $conn->query("SELECT * FROM `$table`");
        if ($result->num_rows > 0) {
            $sql_dump .= "-- Data for table: $table\n";
            
            while ($row = $result->fetch_assoc()) {
                $sql_dump .= "INSERT INTO `$table` VALUES (";
                $values = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $values[] = 'NULL';
                    } else {
                        $values[] = "'" . $conn->real_escape_string($value) . "'";
                    }
                }
                $sql_dump .= implode(', ', $values) . ");\n";
            }
            $sql_dump .= "\n";
        }
    }
    
    $sql_dump .= "SET FOREIGN_KEY_CHECKS = 1;\n";
    
    // Lưu file backup
    if (file_put_contents($backup_path, $sql_dump)) {
        echo "✅ Backup thành công!\n";
        echo "📁 File: $backup_path\n";
        echo "📊 Size: " . formatBytes(filesize($backup_path)) . "\n";
        echo "⏰ Time: " . date('Y-m-d H:i:s') . "\n";
    } else {
        echo "❌ Lỗi: Không thể tạo file backup!\n";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "❌ Lỗi backup: " . $e->getMessage() . "\n";
}

function formatBytes($size, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $base = log($size, 1024);
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $units[floor($base)];
}

// Tự động xóa backup cũ (giữ lại 10 file gần nhất)
function cleanOldBackups($backup_dir, $keep = 10) {
    $files = glob($backup_dir . 'thinker_cafe_backup_*.sql');
    if (count($files) > $keep) {
        // Sắp xếp theo thời gian tạo
        usort($files, function($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        
        // Xóa file cũ
        for ($i = $keep; $i < count($files); $i++) {
            unlink($files[$i]);
            echo "🗑️ Đã xóa backup cũ: " . basename($files[$i]) . "\n";
        }
    }
}

cleanOldBackups($backup_dir);
?>