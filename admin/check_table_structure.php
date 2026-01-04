<?php
require_once '../dp.php/config.php';

try {
    $conn = getConnection();
    
    // Kiểm tra cấu trúc bảng products
    $result = $conn->query("DESCRIBE products");
    
    echo "<h2>Cấu trúc bảng products:</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    $conn->close();
} catch (Exception $e) {
    echo "Lỗi: " . $e->getMessage();
}
?>