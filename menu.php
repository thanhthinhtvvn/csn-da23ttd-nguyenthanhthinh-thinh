<?php
/**
 * =====================================================
 * THINKER CAFE - MENU PAGE
 * =====================================================
 * @description: Trang hiển thị thực đơn sản phẩm
 * @author: Thinker Team
 * @version: 3.0.0
 * =====================================================
 */

// Quản lý session đăng nhập
session_start();
$isLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$username = $isLoggedIn ? $_SESSION['username'] : '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Thực Đơn - Thinker Cafe</title>
  
  <!-- CSS & JavaScript -->
  <link rel="stylesheet" href="style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="simple_black_fix.js"></script>
  <style>
    body {
      background-color: #000000 !important;
      color: #ffffff !important;
      border: none !important;
      outline: none !important;
      margin: 0 !important;
      padding: 0 !important;
    }
    
    /* Remove all possible borders and lines */
    #menu {
      border: none !important;
      outline: none !important;
    }
    
    section, div, main {
      border: none !important;
      outline: none !important;
    }
    
    /* Force 4 columns layout */
    .menu-grid {
      display: grid !important;
      grid-template-columns: repeat(4, 1fr) !important;
      gap: 20px !important;
      padding: 30px 20px !important;
      max-width: 1400px !important;
      margin: 0 auto !important;
      border: none !important;
      outline: none !important;
    }
    
    /* Remove all borders and lines */
    .menu-item {
      border: none !important;
      outline: none !important;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1) !important;
    }
    
    /* Responsive for smaller screens */
    @media (max-width: 1200px) {
      .menu-grid {
        grid-template-columns: repeat(3, 1fr) !important;
      }
    }
    
    @media (max-width: 768px) {
      .menu-grid {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 15px !important;
      }
    }
    
     .user-info {
      display: inline-block;
      padding: 8px 15px;
      background: linear-gradient(135deg, #1a237e 0%, #3f51b5 100%);
      color: white;
      border-radius: 20px;
      font-weight: bold;
      margin-left: 10px;
      border: 2px solid #3f51b5;
    }
    .logout-btn {
      background: #dc3545;
      color: white;
      border: none;
      padding: 5px 15px;
      border-radius: 15px;
      margin-left: 10px;
      cursor: pointer;
      font-size: 14px;
    }
    .logout-btn:hover {
      background: #c82333;
    }
    
    /* Modal Styles */
    .modal-overlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.8);
      z-index: 1000;
      backdrop-filter: blur(5px);
    }
    
    .modal-content {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background: linear-gradient(145deg, #4a90e2 0%, #667eea 100%);
      border: 3px solid #5a67d8;
      padding: 30px;
      border-radius: 15px;
      width: 90%;
      max-width: 500px;
      max-height: 90vh;
      overflow-y: auto;
      box-shadow: 0 20px 40px rgba(74, 144, 226, 0.4), 0 0 0 1px rgba(90, 103, 216, 0.3);
    }
    
    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 15px;
      border-bottom: 2px solid rgba(255, 255, 255, 0.3);
    }
    
    .modal-title {
      color: #ffffff;
      font-size: 24px;
      font-weight: bold;
      margin: 0;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
    }
    
    .close-btn {
      background: none;
      border: none;
      font-size: 28px;
      cursor: pointer;
      color: #ffffff;
      padding: 0;
      width: 30px;
      height: 30px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    
    .close-btn:hover {
      color: #f0f0f0;
    }
    
    .form-group {
      margin-bottom: 20px;
    }
    
    .form-label {
      display: block;
      margin-bottom: 8px;
      color: #ffffff;
      font-weight: bold;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
    }
    
    .form-input, .form-select, .form-textarea {
      width: 100%;
      padding: 12px;
      border: 2px solid #e0e0e0;
      border-radius: 8px;
      font-size: 16px;
      transition: border-color 0.3s ease;
      box-sizing: border-box;
    }
    
    .form-input:focus, .form-select:focus, .form-textarea:focus {
      outline: none;
      border-color: #28a745;
      box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
    }
    
    .form-textarea {
      resize: vertical;
      min-height: 80px;
    }
    
    .image-preview {
      margin-top: 10px;
      text-align: center;
    }
    
    .image-preview img {
      max-width: 200px;
      max-height: 200px;
      border-radius: 8px;
      border: 2px solid #e0e0e0;
    }
    
    .submit-btn {
      background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
      color: white;
      border: none;
      padding: 12px 30px;
      border-radius: 8px;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
      width: 100%;
      transition: all 0.3s ease;
    }
    
    .submit-btn:hover {
      background: linear-gradient(135deg, #218838 0%, #1e7e34 100%);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
    }
    
    .submit-btn:disabled {
      background: #6c757d;
      cursor: not-allowed;
      transform: none;
      box-shadow: none;
    }
    
    /* Fix image display */
    .menu-item img {
      width: 100% !important;
      height: 200px !important;
      object-fit: cover !important;
      border-radius: 10px !important;
      margin-bottom: 15px !important;
      display: block !important;
      background-color: #f0f0f0 !important;
    }
    
    /* Fallback for broken images */
    .menu-item img[src=""], .menu-item img:not([src]) {
      background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200"><rect width="200" height="200" fill="%23f0f0f0"/><text x="50%" y="50%" text-anchor="middle" dy=".3em" fill="%23999">No Image</text></svg>') center/cover !important;
    }
    
    .menu-item {
      position: relative;
      background: linear-gradient(145deg, #667eea 0%, #764ba2 100%) !important;
      border: 3px solid #5a67d8 !important;
      box-shadow: 0 6px 20px rgba(90, 103, 216, 0.3) !important;
      transition: all 0.3s ease !important;
      border-radius: 15px !important;
    }
    
    .menu-item::before {
      content: '';
      position: absolute;
      top: -1px;
      left: -1px;
      right: -1px;
      bottom: -1px;
      background: linear-gradient(45deg, #5a67d8, #667eea, #764ba2, #5a67d8);
      border-radius: 16px;
      z-index: -1;
      opacity: 0.8;
    }
    
    .menu-item h3 {
      color: #ffffff !important;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5) !important;
      font-weight: bold !important;
    }
    
    .menu-item .price {
      color: #ffd700 !important;
      font-weight: bold !important;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5) !important;
    }
    
    .menu-item label {
      color: #ffffff !important;
      font-weight: bold !important;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5) !important;
    }
    
    .menu-item:hover {
      transform: translateY(-5px) !important;
      box-shadow: 0 10px 30px rgba(90, 103, 216, 0.5) !important;
      border-color: #4c51bf !important;
      background: linear-gradient(145deg, #764ba2 0%, #667eea 100%) !important;
    }
    }
    
    .btn-add-cart {
      background: linear-gradient(135deg, #120140ff 0%);
      color: white;
      border: 2px solid #120140ff 0%;
      padding: 8px 15px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
      margin-top: 10px;
      width: 100%;
    }
    .btn-add-cart:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px #120140ff 0%;
      background: linear-gradient(135deg, #120140ff 0%);
      border-color: transparent;
    }
    
    /* Delete Product Button */
    .btn-delete-product {
      background: linear-gradient(135deg, #120140ff 0%);
      color: white;
      border: none;
      padding: 8px 15px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
      margin-top: 5px;
      width: 100%;
      transition: all 0.3s ease;
    }
    .btn-delete-product:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
      background: linear-gradient(135deg, #120140ff 0%);
    }
    
    /* Edit Product Button */
    .btn-edit-product {
      background: linear-gradient(135deg, #120140ff 0%);
      color: #212529;
      border: none;
      padding: 8px 15px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
      margin-top: 5px;
      width: 100%;
      font-weight: bold;
      transition: all 0.3s ease;
    }
    .btn-edit-product:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(255, 193, 7, 0.4);
      background: linear-gradient(135deg, #120140ff 0%);
    }
    
    /* Button container for better layout */
    .button-container {
      display: flex;
      flex-direction: column;
      gap: 5px;
      margin-top: 10px;
    }
    
    /* Category section styles */
    .category-section {
      margin-bottom: 40px;
    }
    
    /* Cart Bar Styles - FORCE OVERRIDE */
    .cart-bar, .cart-summary, .shopping-cart-bar,
    div[style*="position: fixed"][style*="bottom"],
    div[style*="position:fixed"][style*="bottom"],
    [style*="background: black"],
    [style*="background-color: black"],
    [style*="background:#000"],
    [style*="background-color:#000"],
    [style*="background: #000"],
    [style*="background-color: #000"] {
      position: fixed !important;
      bottom: 0 !important;
      left: 0 !important;
      right: 0 !important;
      background: linear-gradient(145deg, #4a90e2 0%, #667eea 100%) !important;
      background-color: #4a90e2 !important;
      border-top: 3px solid #5a67d8 !important;
      padding: 15px 20px !important;
      box-shadow: 0 -5px 20px rgba(74, 144, 226, 0.4) !important;
      z-index: 1000 !important;
      color: white !important;
      font-weight: bold !important;
    }
    
    /* Force all text in cart to be white */
    .cart-bar *, .cart-summary *, .shopping-cart-bar *,
    div[style*="position: fixed"][style*="bottom"] *,
    [style*="background: black"] *,
    [style*="background-color: black"] *,
    [style*="background:#000"] *,
    [style*="background-color:#000"] * {
      color: white !important;
    }
    
    /* Additional cart elements */
    div[style*="background: black"], 
    div[style*="background-color: black"],
    div[style*="background:#000"],
    div[style*="background-color:#000"] {
      background: linear-gradient(145deg, #4a90e2 0%, #667eea 100%) !important;
      border: 2px solid #5a67d8 !important;
      border-radius: 10px !important;
      box-shadow: 0 4px 15px rgba(74, 144, 226, 0.3) !important;
    }
    
    /* Style any bottom fixed elements */
    [style*="position: fixed"][style*="bottom: 0"],
    [style*="position:fixed"][style*="bottom:0"] {
      background: linear-gradient(145deg, #4a90e2 0%, #667eea 100%) !important;
      border-top: 3px solid #5a67d8 !important;
      color: white !important;
    }
    
    /* Universal black background override */
    * {
      /* Override any black backgrounds at bottom of page */
    }
    
    body > div[style*="background"],
    body > div[style*="position: fixed"] {
      background: linear-gradient(145deg, #4a90e2 0%, #667eea 100%) !important;
    }
    
    /* Category Navigation Tabs */
    .category-nav {
      display: flex;
      justify-content: center;
      flex-wrap: wrap;
      gap: 10px;
      margin: 20px 0 30px 0;
      padding: 0 20px;
    }
    
    .category-tab {
      background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
      color: white;
      border: none;
      padding: 12px 20px;
      border-radius: 25px;
      cursor: pointer;
      font-size: 16px;
      font-weight: bold;
      transition: all 0.3s ease;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }
    
    .category-tab:hover {
      background: linear-gradient(135deg, #5a6268 0%, #3d4142 100%);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
      color: white;
      text-decoration: none;
    }
    
    .category-tab.active {
      background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
      box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
    }
    
    .category-tab.active:hover {
      background: linear-gradient(135deg, #218838 0%, #1e7e34 100%);
    }
    
    .show-all-tab {
      background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    }
    
    .show-all-tab:hover {
      background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
    }
    
    @media (max-width: 768px) {
      .category-nav {
        gap: 8px;
        margin: 15px 0 20px 0;
      }
      
      .category-tab {
        padding: 10px 15px;
        font-size: 14px;
      }
    }
    
    .category-title {
      color: #ffffff !important;
      font-size: 2rem !important;
      font-weight: bold !important;
      text-align: center !important;
      margin: 30px 0 20px 0 !important;
      padding: 15px !important;
      background: linear-gradient(135deg, #1a237e 0%, #3f51b5 100%) !important;
      border-radius: 10px !important;
      border: 2px solid #3f51b5 !important;
      text-shadow: 2px 2px 4px rgba(0,0,0,0.3) !important;
    }
    
    .category-grid {
      display: grid !important;
      grid-template-columns: repeat(4, 1fr) !important;
      gap: 20px !important;
      padding: 0 20px !important;
      max-width: 1400px !important;
      margin: 0 auto !important;
    }
    
    /* Responsive for smaller screens */
    @media (max-width: 1200px) {
      .category-grid {
        grid-template-columns: repeat(3, 1fr) !important;
      }
    }
    
    @media (max-width: 768px) {
      .category-grid {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 15px !important;
      }
      
      .category-title {
        font-size: 1.5rem !important;
        margin: 20px 0 15px 0 !important;
        padding: 10px !important;
      }
    }
  </style>
</head>
<body>

  <header>
    <h1>Thinker</h1>
    <p>Trợ thủ bán hàng hiệu quả</p>
  </header>

  <nav>
    <a href="menu.php">Thực Đơn</a>
    <a href="cart.php">Đơn Hàng</a>
    <a href="admin/caidat.php">Cài Đặt</a>
    
    <?php if ($isLoggedIn): ?>
      <a href="#" onclick="openAddProductModal(); return false;" title="Thêm sản phẩm mới">Thêm Sản Phẩm</a>
      <span class="user-info">Thinker Xin chào, <?php echo htmlspecialchars($username); ?></span>
      <button class="logout-btn" onclick="logout()">Đăng xuất</button>
    <?php else: ?>
      <a href="login.html">Đăng nhập</a>
      <a href="register.html">Đăng ký</a>
    <?php endif; ?>
  </nav>

   <section id="menu">
    <!-- Category Navigation -->
    <div class="category-nav">
        <button class="category-tab show-all-tab active" onclick="showCategory('all')" id="tab-all">
            Tất cả
        </button>
        <button class="category-tab" onclick="showCategory('coffee')" id="tab-coffee">
            Cà phê
        </button>
        <button class="category-tab" onclick="showCategory('matcha')" id="tab-matcha">
            Matcha
        </button>
        <button class="category-tab" onclick="showCategory('tea')" id="tab-tea">
            Trà
        </button>
        <button class="category-tab" onclick="showCategory('dessert')" id="tab-dessert">
            Bánh ngọt
        </button>
    </div>
    
    <div style="padding: 30px 20px; max-width: 1400px; margin: 0 auto;">

<?php
require_once 'dp.php/config.php';

try {
    $conn = getConnection();
    
    // Lấy tất cả danh mục
    $categories = $conn->query("SELECT * FROM categories ORDER BY id");
    
    if ($categories && $categories->num_rows > 0) {
        while ($category = $categories->fetch_assoc()) {
            $categoryId = $category['id'];
            $categoryName = $category['name'];
            
            // Tạo class name cho category
            $categoryClass = '';
            $cleanCategoryName = trim($categoryName);
            switch($cleanCategoryName) {
                case 'Cà phê': $categoryClass = 'coffee'; break;
                case 'Matcha': 
                case 'Matcha ': // Có thể có khoảng trắng thừa
                    $categoryClass = 'matcha'; break;
                case 'Trà':
                case 'Trà ': // Có thể có khoảng trắng thừa
                    $categoryClass = 'tea'; break;
                case 'Bánh ngọt': $categoryClass = 'dessert'; break;
                default: 
                    $categoryClass = 'other';
                    // Debug: hiển thị tên category không khớp
                    echo "<!-- Debug: Category '$cleanCategoryName' không khớp với switch case -->";
                    break;
            }
            
            // Lấy sản phẩm theo danh mục
            $productStmt = $conn->prepare("
                SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.status = 'available' AND p.category_id = ?
                ORDER BY p.id
            ");
            $productStmt->bind_param("i", $categoryId);
            $productStmt->execute();
            $products = $productStmt->get_result();
            
            if ($products->num_rows > 0) {
                // Debug: hiển thị số lượng sản phẩm
                echo "<!-- Debug: Category '$cleanCategoryName' có " . $products->num_rows . " sản phẩm -->";
?>
        <div class="category-section" data-category="<?php echo $categoryClass; ?>">
            <h2 class="category-title">
                <?php echo htmlspecialchars($cleanCategoryName); ?>
            </h2>
            
            <div class="category-grid">
<?php
                while ($product = $products->fetch_assoc()):
?>
                <div class="menu-item">
                    <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 100%; border-radius: 10px;">
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <p style="color: #040404ff; font-size: 1.2rem; font-weight: bold;"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</p>
                    <form action="dp.php/add_to_cart.php" method="POST">
                        <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['name']); ?>">
                        <input type="hidden" name="product_price" value="<?php echo $product['price']; ?>">
                        
                        <div style="display: flex; align-items: center; gap: 10px; margin: 10px 0;">
                            <label style="color: white; font-weight: bold;">Số lượng:</label>
                            <div style="display: flex; align-items: center; background: rgba(10, 10, 10, 1); border-radius: 5px; overflow: hidden;">
                                <button type="button" onclick="decreaseQty(this)" style="background: rgba(255, 255, 255, 0.1); border: none; padding: 5px 12px; cursor: pointer; font-size: 18px; font-weight: bold; color: white;">-</button>
                                <input type="number" name="quantity" value="1" min="1" max="99" style="width: 50px; text-align: center; border: none; padding: 5px; font-weight: bold; background: transparent; color: white;" readonly>
                                <button type="button" onclick="increaseQty(this)" style="background: rgba(255, 255, 255, 0.1); border: none; padding: 5px 12px; cursor: pointer; font-size: 18px; font-weight: bold; color: white;">+</button>
                            </div>
                        </div>
                        
                        <div class="button-container">
                            <button type="submit" class="btn-add-cart">Thêm vào giỏ</button>
                            <?php if ($isLoggedIn): ?>
                                <button type="button" class="btn-edit-product" onclick="editProduct(<?php echo $product['id']; ?>)">
                                    Sửa sản phẩm
                                </button>
                                <button type="button" class="btn-delete-product" onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')">
                                    Xóa sản phẩm
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
<?php
                endwhile;
?>
            </div>
        </div>
<?php
            }
            $productStmt->close();
        }
    } else {
        echo '<div class="text-center">';
        echo '<p class="text-white">Chưa có danh mục nào.</p>';
        
        // Debug: Hiển thị tất cả categories và số sản phẩm
        echo '<div style="color: white; margin-top: 20px;">';
        echo '<h3>Debug - Tất cả danh mục:</h3>';
        $debugCategories = $conn->query("
            SELECT c.name, COUNT(p.id) as count 
            FROM categories c 
            LEFT JOIN products p ON c.id = p.category_id AND p.status = 'available'
            GROUP BY c.id, c.name
        ");
        while ($debug = $debugCategories->fetch_assoc()) {
            echo '<p>' . htmlspecialchars($debug['name']) . ': ' . $debug['count'] . ' sản phẩm</p>';
        }
        echo '</div>';
        
        echo '</div>';
    }
    $conn->close();
} catch (Exception $e) {
    echo '<div class="text-center">';
    echo '<p class="text-danger">Lỗi kết nối database: ' . $e->getMessage() . '</p>';
    echo '</div>';
}
?>
    </div>
  </section>

  <!-- Add Product Modal -->
  <div id="addProductModal" class="modal-overlay">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title"> Thêm Sản Phẩm Mới</h2>
        <button class="close-btn" onclick="closeAddProductModal()">&times;</button>
      </div>
      
      <form id="addProductForm" enctype="multipart/form-data">
        <div class="form-group">
          <label class="form-label">Tên sản phẩm </label>
          <input type="text" name="name" class="form-input" required placeholder="Nhập tên sản phẩm...">
        </div>
        
        <div class="form-group">
          <label class="form-label">Giá tiền</label>
          <input type="text" name="price" class="form-input" required placeholder="Nhập giá sản phẩm..." oninput="formatPrice(this)">
        </div>
        
        <div class="form-group">
          <label class="form-label">Danh mục</label>
          <select name="category" class="form-select">
            <option value="Cà phê">Cà phê</option>
            <option value="Matcha"> Matcha</option>
            <option value="Trà">Trà</option>
            <option value="Bánh ngọt">Bánh ngọt</option>
          </select>
        </div>
        
        <div class="form-group">
          <label class="form-label">Mô tả</label>
          <textarea name="description" class="form-textarea" placeholder="Mô tả về sản phẩm..."></textarea>
        </div>
        
        <div class="form-group">
          <label class="form-label">Hình ảnh</label>
          <input type="file" name="image" class="form-input" accept="image/*" onchange="previewImage(this)">
          <div id="imagePreview" class="image-preview"></div>
        </div>
        
        <button type="submit" class="submit-btn">
          <span id="submitText"> Thêm Sản Phẩm</span>
        </button>
      </form>
    </div>
  </div>

  <!-- Edit Product Modal -->
  <div id="editProductModal" class="modal-overlay">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title"> Sửa Sản Phẩm</h2>
        <button class="close-btn" onclick="closeEditProductModal()">&times;</button>
      </div>
      
      <form id="editProductForm" enctype="multipart/form-data">
        <input type="hidden" id="editProductId" name="product_id">
        
        <div class="form-group">
          <label class="form-label">Tên sản phẩm *</label>
          <input type="text" id="editProductName" name="name" class="form-input" required placeholder="Nhập tên sản phẩm...">
        </div>
        
        <div class="form-group">
          <label class="form-label">Giá tiền (VNĐ) *</label>
          <input type="text" id="editProductPrice" name="price" class="form-input" required placeholder="Nhập giá sản phẩm..." oninput="formatPrice(this)">
        </div>
        
        <div class="form-group">
          <label class="form-label">Danh mục</label>
          <select id="editProductCategory" name="category" class="form-select">
            <option value="Cà phê"> Cà phê</option>
            <option value="Matcha"> Matcha</option>
            <option value="Trà">Trà</option>
            <option value="Bánh ngọt">Bánh ngọt</option>
          </select>
        </div>
        
        <div class="form-group">
          <label class="form-label">Mô tả</label>
          <textarea id="editProductDescription" name="description" class="form-textarea" placeholder="Mô tả về sản phẩm..."></textarea>
        </div>
        
        <div class="form-group">
          <label class="form-label">Hình ảnh hiện tại</label>
          <div id="currentImagePreview" class="image-preview"></div>
          <label class="form-label">Thay đổi hình ảnh (tùy chọn)</label>
          <input type="file" name="image" class="form-input" accept="image/*" onchange="previewEditImage(this)">
          <div id="editImagePreview" class="image-preview"></div>
        </div>
        
        <div class="form-group">
          <label class="form-label">Trạng thái</label>
          <select id="editProductStatus" name="status" class="form-select">
            <option value="available">Có sẵn</option>
            <option value="out_of_stock">Hết hàng</option>
          </select>
        </div>
        
        <button type="submit" class="submit-btn">
          <span id="editSubmitText">Cập nhật sản phẩm</span>
        </button>
      </form>
    </div>
  </div>

  <section id="contact"></section>
    <footer class="coffee-footer">
      <h2>Bạn cần hỗ trợ điều gì?</h2>
      <p><strong>Địa chỉ: 1995 home, D5 street, precinct 5, Tra Vinh City, Vietnam</strong></p>
      <p><strong>Số điện thoại: 0326 896 869(thinh)</strong></p>
      <p><strong>Email: nguyenthanhthinh078@gmail.com</strong></p>

      <section class="payment-partners">
        <h2>Đối tác thanh toán</h2>
        <div class="payment-logos">
          <img src="Hinhanh/31.jpg" alt="Visa">
          <img src="Hinhanh/30.jpg" alt="MasterCard">
          <img src="Hinhanh/16.jpg" alt="Momo">
          <img src="Hinhanh/17.jpg" alt="ZaloPay">
          <img src="Hinhanh/18.jpg" alt="VNPay">
        </div>
      </section>
      <p>&copy; January 1, 2026 Thinker - Trợ thủ bán hàng hiệu quả dành cho khách hàng.</p>
    </footer>
  </section>

  <script>
    function logout() {
      if (confirm('Bạn có chắc muốn đăng xuất?')) {
        window.location.href = 'dp.php/logout.php';
      }
    }

    function increaseQty(btn) {
      const input = btn.previousElementSibling;
      let value = parseInt(input.value);
      if (value < 99) {
        input.value = value + 1;
      }
    }

    function decreaseQty(btn) {
      const input = btn.nextElementSibling;
      let value = parseInt(input.value);
      if (value > 1) {
        input.value = value - 1;
      }
    }

    // Category navigation functions
    function showCategory(category) {
      // Remove active class from all tabs
      const tabs = document.querySelectorAll('.category-tab');
      tabs.forEach(tab => tab.classList.remove('active'));
      
      // Add active class to clicked tab
      const activeTab = document.getElementById('tab-' + category);
      if (activeTab) {
        activeTab.classList.add('active');
      }
      
      // Show/hide category sections
      const sections = document.querySelectorAll('.category-section');
      sections.forEach(section => {
        if (category === 'all') {
          section.style.display = 'block';
        } else {
          const sectionCategory = section.getAttribute('data-category');
          if (sectionCategory === category) {
            section.style.display = 'block';
          } else {
            section.style.display = 'none';
          }
        }
      });
      
      // Smooth scroll to menu section
      document.getElementById('menu').scrollIntoView({ 
        behavior: 'smooth',
        block: 'start'
      });
    }

    // Reset số lượng về 1 sau khi thêm vào giỏ
    document.addEventListener('DOMContentLoaded', function() {
      const forms = document.querySelectorAll('form[action="dp.php/add_to_cart.php"]');
      forms.forEach(form => {
        form.addEventListener('submit', function(e) {
          // Cho phép form submit
          setTimeout(() => {
            // Reset số lượng về 1 sau khi submit
            const qtyInput = this.querySelector('input[name="quantity"]');
            if (qtyInput) {
              qtyInput.value = 1;
            }
          }, 100);
        });
      });
      
      // Add event listeners for modals after DOM is loaded
      const addModal = document.getElementById('addProductModal');
      const editModal = document.getElementById('editProductModal');
      
      if (addModal) {
        addModal.addEventListener('click', function(e) {
          if (e.target === this) {
            closeAddProductModal();
          }
        });
      }
      
      if (editModal) {
        editModal.addEventListener('click', function(e) {
          if (e.target === this) {
            closeEditProductModal();
          }
        });
      }
    });

    // Add Product Modal Functions
    function openAddProductModal() {
      document.getElementById('addProductModal').style.display = 'block';
      document.body.style.overflow = 'hidden';
    }

    function closeAddProductModal() {
      document.getElementById('addProductModal').style.display = 'none';
      document.body.style.overflow = 'auto';
      document.getElementById('addProductForm').reset();
      document.getElementById('imagePreview').innerHTML = '';
    }

    // Edit Product Modal Functions
    function openEditProductModal() {
      document.getElementById('editProductModal').style.display = 'block';
      document.body.style.overflow = 'hidden';
    }

    function closeEditProductModal() {
      document.getElementById('editProductModal').style.display = 'none';
      document.body.style.overflow = 'auto';
      document.getElementById('editProductForm').reset();
      document.getElementById('currentImagePreview').innerHTML = '';
      document.getElementById('editImagePreview').innerHTML = '';
    }

    // Debug function to check all elements
    function debugEditModal() {
      const elements = {
        modal: document.getElementById('editProductModal'),
        form: document.getElementById('editProductForm'),
        id: document.getElementById('editProductId'),
        name: document.getElementById('editProductName'),
        price: document.getElementById('editProductPrice'),
        category: document.getElementById('editProductCategory'),
        description: document.getElementById('editProductDescription'),
        status: document.getElementById('editProductStatus'),
        currentImage: document.getElementById('currentImagePreview'),
        editImage: document.getElementById('editImagePreview')
      };
      
      console.log('Edit Modal Elements Check:');
      for (const [key, element] of Object.entries(elements)) {
        console.log(`${key}:`, element ? 'Found' : 'NOT FOUND');
      }
      
      return elements;
    }

    // Edit product function
    function editProduct(productId) {
      // Debug check
      const elements = debugEditModal();
      
      // Kiểm tra modal tồn tại
      if (!elements.modal) {
        alert('❌ Modal sửa sản phẩm không tồn tại');
        return;
      }
      
      // Fetch product data
      fetch('admin/get_product_data.php?id=' + productId)
        .then(response => {
          // Kiểm tra response có phải JSON không
          const contentType = response.headers.get('content-type');
          if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Server không trả về JSON. Có thể có lỗi PHP.');
          }
          return response.json();
        })
        .then(data => {
          if (data.success) {
            const product = data.product;
            
            // Kiểm tra và fill form với dữ liệu hiện tại
            if (!elements.id || !elements.name || !elements.price || !elements.category || !elements.description || !elements.status) {
              alert('❌ Một số trường trong form không tồn tại. Kiểm tra Console để xem chi tiết.');
              return;
            }
            
            elements.id.value = product.id;
            elements.name.value = product.name;
            elements.price.value = parseInt(product.price).toLocaleString('vi-VN');
            elements.category.value = product.category_name || 'Cà phê';
            elements.description.value = product.description || '';
            elements.status.value = product.status;
            
            // Show current image
            if (elements.currentImage) {
              if (product.image) {
                elements.currentImage.innerHTML = `<img src="${product.image}" style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 2px solid #e0e0e0;">`;
              } else {
                elements.currentImage.innerHTML = '<p>Không có hình ảnh</p>';
              }
            }
            
            openEditProductModal();
          } else {
            alert('❌ Không thể tải dữ liệu sản phẩm: ' + (data.message || 'Lỗi không xác định'));
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('❌ Có lỗi xảy ra khi tải dữ liệu sản phẩm: ' + error.message);
        });
    }

    // Close modal when clicking outside - moved to DOMContentLoaded

    // Image preview function
    function previewImage(input) {
      const preview = document.getElementById('imagePreview');
      preview.innerHTML = '';
      
      if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
          const img = document.createElement('img');
          img.src = e.target.result;
          img.style.maxWidth = '200px';
          img.style.maxHeight = '200px';
          img.style.borderRadius = '8px';
          img.style.border = '2px solid #e0e0e0';
          preview.appendChild(img);
        };
        reader.readAsDataURL(input.files[0]);
      }
    }

    // Edit image preview function
    function previewEditImage(input) {
      const preview = document.getElementById('editImagePreview');
      preview.innerHTML = '';
      
      if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
          const img = document.createElement('img');
          img.src = e.target.result;
          img.style.maxWidth = '200px';
          img.style.maxHeight = '200px';
          img.style.borderRadius = '8px';
          img.style.border = '2px solid #e0e0e0';
          preview.appendChild(img);
        };
        reader.readAsDataURL(input.files[0]);
      }
    }

    // Format price input
    function formatPrice(input) {
      // Lấy giá trị và chỉ giữ lại số
      let value = input.value.replace(/\D/g, '');
      
      if (value) {
        // Chuyển thành số và format với dấu phẩy
        let numValue = parseInt(value);
        
        // Kiểm tra giá trị tối thiểu
        if (numValue < 1000) {
          input.style.borderColor = '#dc3545';
        } else {
          input.style.borderColor = '#28a745';
        }
        
        // Format với dấu phẩy ngăn cách hàng nghìn
        input.value = numValue.toLocaleString('vi-VN');
      } else {
        input.style.borderColor = '#e0e0e0';
      }
    }

    // Handle form submission
    document.getElementById('addProductForm').addEventListener('submit', function(e) {
      e.preventDefault();
      
      const submitBtn = document.querySelector('.submit-btn');
      const submitText = document.getElementById('submitText');
      
      // Validate price before submit
      const priceInput = this.querySelector('input[name="price"]');
      const cleanPrice = priceInput.value.replace(/\D/g, '');
      const priceValue = parseInt(cleanPrice);
      
      if (!priceValue || priceValue < 1000) {
        alert('❌ Giá sản phẩm phải từ 1.000đ trở lên');
        priceInput.focus();
        return;
      }
      
      // Show loading state
      submitBtn.disabled = true;
      submitText.textContent = '⏳ Đang thêm...';
      
      const formData = new FormData(this);
      
      // Set clean price value
      formData.set('price', cleanPrice);
      
      fetch('admin/add_product_handler.php', {
        method: 'POST',
        body: formData
      })
      .then(response => {
        // Kiểm tra response có phải JSON không
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
          throw new Error('Server không trả về JSON. Có thể có lỗi PHP.');
        }
        return response.json();
      })
      .then(data => {
        if (data.success) {
          alert('✅ Thêm sản phẩm thành công!');
          closeAddProductModal();
          // Reload page to show new product
          window.location.reload();
        } else {
          alert('❌ Lỗi: ' + (data.message || 'Không thể thêm sản phẩm'));
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('❌ Có lỗi xảy ra: ' + error.message);
      })
      .finally(() => {
        // Reset button state
        submitBtn.disabled = false;
        submitText.textContent = '➕ Thêm Sản Phẩm';
      });
    });

    // Handle edit form submission
    document.getElementById('editProductForm').addEventListener('submit', function(e) {
      e.preventDefault();
      
      const submitBtn = document.querySelector('#editProductForm .submit-btn');
      const submitText = document.getElementById('editSubmitText');
      
      // Validate price before submit
      const priceInput = this.querySelector('input[name="price"]');
      const cleanPrice = priceInput.value.replace(/\D/g, '');
      const priceValue = parseInt(cleanPrice);
      
      if (!priceValue || priceValue < 1000) {
        alert('❌ Giá sản phẩm phải từ 1.000đ trở lên');
        priceInput.focus();
        return;
      }
      
      // Show loading state
      submitBtn.disabled = true;
      submitText.textContent = '⏳ Đang cập nhật...';
      
      const formData = new FormData(this);
      
      // Set clean price value
      formData.set('price', cleanPrice);
      
      fetch('admin/edit_product_handler.php', {
        method: 'POST',
        body: formData
      })
      .then(response => {
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
          throw new Error('Server không trả về JSON. Có thể có lỗi PHP.');
        }
        return response.json();
      })
      .then(data => {
        if (data.success) {
          alert('✅ Cập nhật sản phẩm thành công!');
          closeEditProductModal();
          // Reload page to show updated product
          window.location.reload();
        } else {
          alert('❌ Lỗi: ' + (data.message || 'Không thể cập nhật sản phẩm'));
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('❌ Có lỗi xảy ra: ' + error.message);
      })
      .finally(() => {
        // Reset button state
        submitBtn.disabled = false;
        submitText.textContent = '✏️ Cập nhật sản phẩm';
      });
    });

    // Delete product function
    function deleteProduct(productId, productName) {
      if (confirm(` Bạn có chắc muốn xóa sản phẩm "${productName}"?\n\nHành động này không thể hoàn tác!`)) {
        // Show loading
        const deleteBtn = event.target;
        const originalText = deleteBtn.textContent;
        deleteBtn.disabled = true;
        deleteBtn.textContent = '⏳ Đang xóa...';
        
        fetch('admin/delete_product_handler.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          body: JSON.stringify({
            product_id: productId
          })
        })
        .then(response => {
          const contentType = response.headers.get('content-type');
          if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Server không trả về JSON. Có thể có lỗi PHP.');
          }
          return response.json();
        })
        .then(data => {
          if (data.success) {
            alert('✅ Xóa sản phẩm thành công!');
            // Reload page to update product list
            window.location.reload();
          } else {
            alert('❌ Lỗi: ' + (data.message || 'Không thể xóa sản phẩm'));
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('❌ Có lỗi xảy ra: ' + error.message);
        })
        .finally(() => {
          // Reset button state
          deleteBtn.disabled = false;
          deleteBtn.textContent = originalText;
        });
      }
    }
    
    // Force change cart bar background color
    function forceChangeCartBar() {
      // Find all elements that might be the cart bar
      const selectors = [
        'div[style*="position: fixed"]',
        'div[style*="bottom: 0"]',
        'div[style*="background: black"]',
        'div[style*="background-color: black"]',
        'div[style*="background:#000"]',
        'div[style*="background-color:#000"]',
        '.cart-bar',
        '.cart-summary',
        '.shopping-cart-bar'
      ];
      
      selectors.forEach(selector => {
        const elements = document.querySelectorAll(selector);
        elements.forEach(el => {
          if (el.style.position === 'fixed' || el.style.bottom === '0' || 
              el.style.background.includes('black') || el.style.backgroundColor.includes('black') ||
              el.style.background.includes('#000') || el.style.backgroundColor.includes('#000')) {
            el.style.background = 'linear-gradient(145deg, #4a90e2 0%, #667eea 100%)';
            el.style.backgroundColor = '#4a90e2';
            el.style.borderTop = '3px solid #5a67d8';
            el.style.color = 'white';
            el.style.boxShadow = '0 -5px 20px rgba(74, 144, 226, 0.4)';
            
            // Change text color of all children
            const children = el.querySelectorAll('*');
            children.forEach(child => {
              child.style.color = 'white';
            });
          }
        });
      });
    }
    
    // Run on page load and periodically
    document.addEventListener('DOMContentLoaded', forceChangeCartBar);
    setTimeout(forceChangeCartBar, 500);
    setTimeout(forceChangeCartBar, 1000);
    setTimeout(forceChangeCartBar, 2000);
    
    // Watch for new elements being added
    const observer = new MutationObserver(forceChangeCartBar);
    observer.observe(document.body, { childList: true, subtree: true });
  </script>
</body>
</html>
