<?php
session_start();
require_once '../dp.php/config.php';

// Kiểm tra đăng nhập admin (tùy chọn)
// if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
//     header("Location: ../login.html");
//     exit();
// }

// Xử lý thêm/sửa sản phẩm
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add' || $action == 'edit') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = floatval($_POST['price']);
        $status = $_POST['status'] ?? 'available';
        
        // Xử lý upload hình ảnh
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = '../uploads/';
            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_path = 'uploads/' . $new_filename;
                }
            }
        }
        
        $conn = getConnection();
        
        if ($action == 'add') {
            // Thêm sản phẩm mới
            if ($image_path) {
                $stmt = $conn->prepare("INSERT INTO products (name, description, price, image, status) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssdss", $name, $description, $price, $image_path, $status);
            } else {
                $stmt = $conn->prepare("INSERT INTO products (name, description, price, status) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssds", $name, $description, $price, $status);
            }
            
            if ($stmt->execute()) {
                $success = "Thêm sản phẩm thành công!";
            } else {
                $error = "Lỗi: " . $stmt->error;
            }
        } else if ($action == 'edit') {
            // Sửa sản phẩm
            $id = intval($_POST['id']);
            
            if ($image_path) {
                $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, image=?, status=? WHERE id=?");
                $stmt->bind_param("ssdssi", $name, $description, $price, $image_path, $status, $id);
            } else {
                $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, status=? WHERE id=?");
                $stmt->bind_param("ssdsi", $name, $description, $price, $status, $id);
            }
            
            if ($stmt->execute()) {
                $success = "Cập nhật sản phẩm thành công!";
            } else {
                $error = "Lỗi: " . $stmt->error;
            }
        }
        
        $stmt->close();
        $conn->close();
    }
    
    if ($action == 'delete') {
        $id = intval($_POST['id']);
        $conn = getConnection();
        $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $success = "Xóa sản phẩm thành công!";
        } else {
            $error = "Lỗi: " . $stmt->error;
        }
        
        $stmt->close();
        $conn->close();
    }
}

// Lấy danh sách sản phẩm
$products = [];
try {
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM products ORDER BY id DESC");
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
} catch (Exception $e) {
    $error = "Lỗi kết nối: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Sản Phẩm - Thinker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .product-image { width: 80px; height: 80px; object-fit: cover; border-radius: 8px; }
        .card { box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>🛍️ Quản Lý Sản Phẩm</h2>
            <div>
                <a href="update_order_status.php" class="btn btn-warning me-2">📋 Cập Nhật Đơn Hàng</a>
                <a href="../revenue_dashboard.php" class="btn btn-info me-2">📊 Dashboard</a>
                <a href="../menu.php" class="btn btn-secondary">← Về Menu</a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Form thêm sản phẩm -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>➕ Thêm Sản Phẩm Mới</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Tên sản phẩm *</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Giá (VNĐ) *</label>
                                <input type="number" class="form-control" name="price" min="0" step="1000" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Trạng thái</label>
                                <select class="form-control" name="status">
                                    <option value="available">Có sẵn</option>
                                    <option value="unavailable">Hết hàng</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Mô tả</label>
                                <textarea class="form-control" name="description" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Hình ảnh</label>
                                <input type="file" class="form-control" name="image" accept="image/*">
                                <small class="text-muted">Chấp nhận: JPG, PNG, GIF, WEBP</small>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Thêm Sản Phẩm</button>
                </form>
            </div>
        </div>

        <!-- Danh sách sản phẩm -->
        <div class="card">
            <div class="card-header">
                <h5>Danh Sách Sản Phẩm</h5>
            </div>
            <div class="card-body">
                <?php if (empty($products)): ?>
                    <p class="text-center text-muted">Chưa có sản phẩm nào.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Hình ảnh</th>
                                    <th>Tên</th>
                                    <th>Giá</th>
                                    <th>Trạng thái</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td>
                                        <?php if ($product['image']): ?>
                                            <img src="../<?php echo htmlspecialchars($product['image']); ?>" 
                                                 class="product-image" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                        <?php else: ?>
                                            <div class="product-image bg-light d-flex align-items-center justify-content-center">
                                                <small>Không có ảnh</small>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                        <?php if ($product['description']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($product['description']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</td>
                                    <td>
                                        <span class="badge <?php echo $product['status'] == 'available' ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $product['status'] == 'available' ? 'Có sẵn' : 'Hết hàng'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" onclick="editProduct(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                                             Sửa
                                        </button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Bạn có chắc muốn xóa?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">🗑️ Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal sửa sản phẩm -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Sửa Sản Phẩm</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tên sản phẩm *</label>
                                    <input type="text" class="form-control" name="name" id="edit_name" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Giá (VNĐ) *</label>
                                    <input type="number" class="form-control" name="price" id="edit_price" min="0" step="1000" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Trạng thái</label>
                                    <select class="form-control" name="status" id="edit_status">
                                        <option value="available">Có sẵn</option>
                                        <option value="unavailable">Hết hàng</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Mô tả</label>
                                    <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Hình ảnh mới (tùy chọn)</label>
                                    <input type="file" class="form-control" name="image" accept="image/*">
                                    <small class="text-muted">Để trống nếu không muốn thay đổi hình ảnh</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Hình ảnh hiện tại:</label>
                                    <div id="current_image"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary"> Lưu Thay Đổi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editProduct(product) {
            document.getElementById('edit_id').value = product.id;
            document.getElementById('edit_name').value = product.name;
            document.getElementById('edit_description').value = product.description || '';
            document.getElementById('edit_price').value = product.price;
            document.getElementById('edit_status').value = product.status;
            
            const currentImageDiv = document.getElementById('current_image');
            if (product.image) {
                currentImageDiv.innerHTML = `<img src="../${product.image}" class="product-image" alt="${product.name}">`;
            } else {
                currentImageDiv.innerHTML = '<em>Không có hình ảnh</em>';
            }
            
            new bootstrap.Modal(document.getElementById('editModal')).show();
        }
    </script>
</body>
</html>