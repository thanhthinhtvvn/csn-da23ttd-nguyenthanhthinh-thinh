<?php
/**
 * Test file để debug lỗi get product data
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

echo "<h2>Debug Get Product Data</h2>";

echo "<h3>Session Info:</h3>";
echo "Logged in: " . (isset($_SESSION['logged_in']) ? ($_SESSION['logged_in'] ? 'Yes' : 'No') : 'Not set') . "<br>";
echo "Username: " . ($_SESSION['username'] ?? 'Not set') . "<br>";

echo "<h3>Request Info:</h3>";
echo "Method: " . $_SERVER['REQUEST_METHOD'] . "<br>";
echo "ID parameter: " . ($_GET['id'] ?? 'Not set') . "<br>";

echo "<h3>File Check:</h3>";
echo "Config file exists: " . (file_exists('../dp.php/config.php') ? 'Yes' : 'No') . "<br>";

if (isset($_GET['id'])) {
    $productId = intval($_GET['id']);
    echo "Product ID (int): " . $productId . "<br>";
    
    if (file_exists('../dp.php/config.php')) {
        require_once '../dp.php/config.php';
        
        try {
            $conn = getConnection();
            echo "Database connection: " . ($conn ? 'Success' : 'Failed') . "<br>";
            
            if ($conn) {
                $stmt = $conn->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
                $stmt->bind_param("i", $productId);
                $stmt->execute();
                $result = $stmt->get_result();
                
                echo "Query result rows: " . $result->num_rows . "<br>";
                
                if ($result->num_rows > 0) {
                    $product = $result->fetch_assoc();
                    echo "<h3>Product Data:</h3>";
                    echo "<pre>" . print_r($product, true) . "</pre>";
                }
                
                $stmt->close();
                $conn->close();
            }
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage() . "<br>";
        }
    }
}

echo "<h3>Test Links:</h3>";
echo "<a href='test_get_product.php?id=1'>Test with ID=1</a><br>";
echo "<a href='test_get_product.php?id=2'>Test with ID=2</a><br>";
echo "<a href='get_product_data.php?id=1'>Direct API call with ID=1</a><br>";
?>