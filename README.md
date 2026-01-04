# Thinker Cafe - Hệ Thống Quản Lý Quán Cafe

## 📋 Mô tả dự án
Hệ thống quản lý quán cafe hoàn chỉnh với giao diện hiện đại, hỗ trợ đặt hàng online, quản lý sản phẩm và báo cáo doanh thu.

## ✨ Tính năng chính

### 🛍️ Cho khách hàng:
- **Đăng ký/Đăng nhập** tài khoản
- **Xem menu** sản phẩm với hình ảnh
- **Đặt hàng** trực tuyến
- **Giỏ hàng** và thanh toán
- **Lịch sử đơn hàng**

### 👨‍💼 Cho quản trị viên:
- **Quản lý sản phẩm** (thêm, sửa, xóa)
- **Quản lý đơn hàng**
- **Báo cáo doanh thu** theo ngày/tháng
- **Dashboard** thống kê tổng quan

## 🎨 Giao diện
- **Responsive design** - tương thích mobile
- **Màu sắc hiện đại** với theme tím nổi bật
- **Hiệu ứng hover** và animation mượt mà
- **UX/UI thân thiện** người dùng

## 🛠️ Công nghệ sử dụng
- **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend:** PHP 7+
- **Database:** MySQL
- **Server:** Apache (XAMPP)

## 📁 Cấu trúc thư mục
```
CSN/
├── admin/              # Các file quản trị
├── dp.php/            # Xử lý logic và config
├── Hinhanh/           # Hình ảnh sản phẩm
├── uploads/           # File upload
├── index.php          # Trang chủ
├── menu.php           # Trang menu
├── cart.php           # Giỏ hàng
├── checkout.php       # Thanh toán
├── login_main.php     # Đăng nhập
├── register_main.php  # Đăng ký
├── order_history.php  # Lịch sử đơn hàng
├── revenue_dashboard.php # Dashboard doanh thu
└── style.css          # CSS chính
```

## 🚀 Cài đặt và chạy

### Yêu cầu hệ thống:
- XAMPP (Apache + MySQL + PHP)
- Web browser hiện đại

### Các bước cài đặt:
1. **Clone repository:**
   ```bash
   git clone https://github.com/[username]/thinker-cafe.git
   ```

2. **Copy vào thư mục XAMPP:**
   ```
   C:\xampp\htdocs\thinker-cafe\
   ```

3. **Import database:**
   - Mở phpMyAdmin
   - Tạo database mới tên `thinker_cafe`
   - Import file `thinker_cafe (2).sql`

4. **Cấu hình database:**
   - Mở file `dp.php/config.php`
   - Cập nhật thông tin kết nối database

5. **Chạy ứng dụng:**
   - Khởi động XAMPP
   - Truy cập: `http://localhost/thinker-cafe`

## 👤 Tài khoản mặc định
- **Username:** admin
- **Password:** 123456

## 📊 Database Schema
- `users` - Thông tin người dùng
- `products` - Sản phẩm
- `orders` - Đơn hàng
- `order_items` - Chi tiết đơn hàng
- `daily_reports` - Báo cáo hàng ngày

## 🎯 Tính năng nổi bật
- **Giao diện đẹp** với màu tím gradient
- **Responsive** trên mọi thiết bị
- **Quản lý đơn hàng** real-time
- **Báo cáo doanh thu** chi tiết
- **Upload hình ảnh** sản phẩm
- **Session management** bảo mật

## 🤝 Đóng góp
Mọi đóng góp đều được chào đón! Hãy tạo Pull Request hoặc Issue.

## 📄 License
MIT License - Xem file LICENSE để biết thêm chi tiết.

## 📞 Liên hệ
- **Email:** [your-email@example.com]
- **GitHub:** [your-github-username]

---
⭐ **Nếu dự án hữu ích, hãy cho một star nhé!** ⭐