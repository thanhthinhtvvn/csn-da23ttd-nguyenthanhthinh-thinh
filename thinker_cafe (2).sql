-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 21, 2025 lúc 12:15 PM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `thinker_cafe`
--

DELIMITER $$
--
-- Thủ tục
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `UpdateDailyReport` (IN `target_date` DATE)   BEGIN
        DECLARE v_total_orders INT DEFAULT 0;
        DECLARE v_total_revenue DECIMAL(15,2) DEFAULT 0.00;
        DECLARE v_total_products INT DEFAULT 0;
        DECLARE v_top_product VARCHAR(100) DEFAULT 'Chưa có dữ liệu';
        DECLARE v_top_product_id INT DEFAULT NULL;
        DECLARE v_top_customer VARCHAR(100) DEFAULT 'Chưa có dữ liệu';
        DECLARE v_top_customer_id INT DEFAULT NULL;
        DECLARE v_cumulative_total DECIMAL(15,2) DEFAULT 0.00;
        
        -- Tính tổng đơn hàng và doanh thu của ngày
        SELECT 
            COALESCE(COUNT(*), 0),
            COALESCE(SUM(total_amount), 0.00)
        INTO v_total_orders, v_total_revenue
        FROM orders 
        WHERE DATE(created_at) = target_date;
        
        -- Tính tổng sản phẩm bán
        SELECT COALESCE(SUM(oi.quantity), 0)
        INTO v_total_products
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE DATE(o.created_at) = target_date;
        
        -- Tìm sản phẩm bán chạy nhất (với ID)
        IF v_total_orders > 0 THEN
            SELECT 
                COALESCE(oi.product_name, 'Chưa có dữ liệu'),
                oi.product_id
            INTO v_top_product, v_top_product_id
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE DATE(o.created_at) = target_date
            GROUP BY oi.product_name, oi.product_id
            ORDER BY SUM(oi.quantity) DESC
            LIMIT 1;
        END IF;
        
        -- Tìm khách hàng mua nhiều nhất (với ID)
        IF v_total_orders > 0 THEN
            SELECT 
                COALESCE(o.customer_name, 'Chưa có dữ liệu'),
                o.user_id
            INTO v_top_customer, v_top_customer_id
            FROM orders o
            WHERE DATE(o.created_at) = target_date
            GROUP BY o.customer_name, o.user_id
            ORDER BY COUNT(*) DESC, SUM(o.total_amount) DESC
            LIMIT 1;
        END IF;
        
        -- Tính tổng doanh thu tích lũy đến ngày này
        SELECT COALESCE(SUM(total_amount), 0.00)
        INTO v_cumulative_total
        FROM orders 
        WHERE DATE(created_at) <= target_date;
        
        -- Cập nhật hoặc thêm mới vào daily_reports
        INSERT INTO daily_reports (
            report_date, total_orders, total_revenue, total_amount, 
            total_products_sold, top_product, top_product_id, 
            top_customer, top_customer_id
        )
        VALUES (
            target_date, v_total_orders, v_total_revenue, v_cumulative_total, 
            v_total_products, v_top_product, v_top_product_id, 
            v_top_customer, v_top_customer_id
        )
        ON DUPLICATE KEY UPDATE
            total_orders = v_total_orders,
            total_revenue = v_total_revenue,
            total_amount = v_cumulative_total,
            total_products_sold = v_total_products,
            top_product = v_top_product,
            top_product_id = v_top_product_id,
            top_customer = v_top_customer,
            top_customer_id = v_top_customer_id,
            updated_at = CURRENT_TIMESTAMP;
    END$$

--
-- Các hàm
--
CREATE DEFINER=`root`@`localhost` FUNCTION `GetDailyRevenueByDate` (`target_date` DATE) RETURNS DECIMAL(15,2) DETERMINISTIC READS SQL DATA BEGIN
        DECLARE revenue DECIMAL(15,2) DEFAULT 0.00;
        
        SELECT COALESCE(total_revenue, 0.00) INTO revenue
        FROM daily_reports 
        WHERE report_date = target_date;
        
        RETURN revenue;
    END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`id`, `name`, `created_at`) VALUES
(1, 'Cà phê', '2025-12-18 12:41:49'),
(2, 'Matcha ', '2025-12-18 12:41:49'),
(3, 'Trà ', '2025-12-18 12:41:49'),
(4, 'Bánh ngọt', '2025-12-20 13:31:14');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `daily_reports`
--

CREATE TABLE `daily_reports` (
  `id` int(11) NOT NULL,
  `report_date` date DEFAULT NULL,
  `total_orders` int(11) DEFAULT 0,
  `total_revenue` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `total_products_sold` int(11) DEFAULT 0,
  `top_product` varchar(100) DEFAULT NULL,
  `top_product_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `top_customer` varchar(100) DEFAULT 'Chưa có dữ liệu',
  `top_customer_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `daily_reports`
--

INSERT INTO `daily_reports` (`id`, `report_date`, `total_orders`, `total_revenue`, `total_amount`, `total_products_sold`, `top_product`, `top_product_id`, `created_at`, `updated_at`, `top_customer`, `top_customer_id`) VALUES
(6, '2025-12-18', 13, 480000.00, 480000.00, 18, 'Cà phê đen', 1, '2025-12-21 10:32:32', '2025-12-21 11:12:04', 'Chưa có dữ liệu', NULL),
(7, '2025-12-21', 14, 2015000.00, 2495000.00, 17, 'Cà phê sữa', 2, '2025-12-21 10:32:32', '2025-12-21 11:13:24', 'Hinguyen', 4);

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `daily_reports_detailed`
-- (See below for the actual view)
--
CREATE TABLE `daily_reports_detailed` (
`id` int(11)
,`report_date` date
,`total_orders` int(11)
,`total_revenue` decimal(15,2)
,`total_amount` decimal(15,2)
,`total_products_sold` int(11)
,`top_product` varchar(100)
,`top_customer` varchar(100)
,`created_at` timestamp
,`updated_at` timestamp
,`order_ids` mediumtext
,`customers` mediumtext
,`products_sold` mediumtext
,`unique_customers` bigint(21)
,`unique_products` bigint(21)
);

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `daily_reports_with_relations`
-- (See below for the actual view)
--
CREATE TABLE `daily_reports_with_relations` (
`id` int(11)
,`report_date` date
,`total_orders` int(11)
,`total_revenue` decimal(15,2)
,`total_amount` decimal(15,2)
,`total_products_sold` int(11)
,`top_product` varchar(100)
,`top_product_id` int(11)
,`top_product_full_name` varchar(100)
,`top_product_price` decimal(10,2)
,`top_product_category_id` int(11)
,`top_customer` varchar(100)
,`top_customer_id` int(11)
,`top_customer_username` varchar(50)
,`top_customer_email` varchar(100)
,`top_customer_full_name` varchar(100)
,`created_at` timestamp
,`updated_at` timestamp
,`unique_customers` bigint(21)
,`unique_products` bigint(21)
);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT 0.00,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `Payment_method` varchar(50) NOT NULL,
  `Notes` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `total_amount`, `status`, `created_at`, `Payment_method`, `Notes`, `updated_at`) VALUES
(1, 2, 'User 1', 55000.00, 'completed', '2025-12-18 12:41:49', 'cash', 'Đơn hàng cafe tại Thinker', '2025-12-21 10:09:07'),
(2, 3, 'User 2', 70000.00, 'pending', '2025-12-18 12:41:49', 'cash', 'Đơn hàng cafe tại Thinker', '2025-12-21 10:09:07'),
(3, 4, 'Hinguyen', 50000.00, 'pending', '2025-12-18 13:11:19', 'cash', 'Đơn hàng cafe tại Thinker', '2025-12-21 10:09:07'),
(5, 4, 'Hinguyen', 25000.00, 'pending', '2025-12-18 13:21:24', 'cash', 'Đơn hàng cafe tại Thinker', '2025-12-21 10:09:07'),
(6, 4, 'Hinguyen', 25000.00, 'pending', '2025-12-18 13:24:40', 'cash', 'kh da', '2025-12-21 10:09:07'),
(7, 4, 'Hinguyen', 30000.00, 'pending', '2025-12-18 13:39:47', 'cash', 'k da', '2025-12-21 10:09:07'),
(8, 4, 'Hinguyen', 25000.00, 'pending', '2025-12-18 13:44:43', 'cash', 'nuocnogt', '2025-12-21 10:09:07'),
(9, 4, 'Hinguyen', 75000.00, 'pending', '2025-12-18 13:46:59', 'cash', 'đá nhiều', '2025-12-21 10:09:07'),
(10, 4, 'Hinguyen', 25000.00, 'pending', '2025-12-18 13:49:08', 'cash', 'mập', '2025-12-21 10:09:07'),
(11, 4, 'Hinguyen', 25000.00, 'pending', '2025-12-18 14:02:20', 'cash', 'ok', '2025-12-21 10:09:07'),
(12, 4, 'Hinguyen', 25000.00, 'pending', '2025-12-18 14:04:57', 'cash', 'Không có ghi chú', '2025-12-21 10:42:55'),
(13, 4, 'Hinguyen', 25000.00, 'pending', '2025-12-18 14:05:13', 'cash', 'vfhbfdgn', '2025-12-21 10:09:07'),
(14, 4, 'Hinguyen', 25000.00, 'pending', '2025-12-18 14:15:57', 'cash', 'okem', '2025-12-21 10:09:07'),
(15, 4, 'Hinguyen', 325000.00, 'pending', '2025-12-21 09:33:38', 'momo', 'k', '2025-12-21 10:09:07'),
(16, 4, 'Hinguyen', 25000.00, 'pending', '2025-12-21 09:36:05', 'bank_transfer', 'không đá', '2025-12-21 10:09:07'),
(17, 4, 'Hinguyen', 30000.00, 'pending', '2025-12-21 09:43:41', 'cash', 'Không có ghi chú', '2025-12-21 10:42:55'),
(18, 4, 'Hinguyen', 30000.00, 'pending', '2025-12-21 09:50:15', 'cash', 'Không có ghi chú', '2025-12-21 10:42:55'),
(19, 4, 'Hinguyen', 30000.00, 'pending', '2025-12-21 10:06:36', 'cash', 'Không có ghi chú', '2025-12-21 10:42:55'),
(21, 4, 'Hinguyen', 30000.00, 'pending', '2025-12-21 10:15:28', 'cash', 'Không có ghi chú', '2025-12-21 10:42:55'),
(22, 4, 'Hinguyen', 1135000.00, 'pending', '2025-12-21 10:23:08', 'cash', 'Không có ghi chú', '2025-12-21 10:42:55'),
(23, 4, 'Hinguyen', 80000.00, 'pending', '2025-12-21 10:29:03', 'cash', 'Không có ghi chú', '2025-12-21 10:42:55'),
(24, 4, 'Hinguyen', 75000.00, 'pending', '2025-12-21 10:33:23', 'cash', 'Không có ghi chú', '2025-12-21 10:42:55'),
(25, 4, 'Hinguyen', 30000.00, 'pending', '2025-12-21 10:35:33', 'cash', 'Không có ghi chú', '2025-12-21 10:42:55'),
(26, 4, 'Hinguyen', 30000.00, 'pending', '2025-12-21 10:39:43', 'cash', 'Không có ghi chú', '2025-12-21 10:42:55'),
(27, 4, 'Hinguyen', 30000.00, 'pending', '2025-12-21 10:53:22', 'cash', '', '2025-12-21 10:53:22'),
(28, 4, 'Hinguyen', 140000.00, 'pending', '2025-12-21 10:58:27', 'cash', '', '2025-12-21 10:58:27'),
(30, 4, 'Hinguyen', 25000.00, 'pending', '2025-12-21 11:13:24', 'cash', '', '2025-12-21 11:13:24');

--
-- Bẫy `orders`
--
DELIMITER $$
CREATE TRIGGER `update_daily_reports_after_order_delete` AFTER DELETE ON `orders` FOR EACH ROW BEGIN
        CALL UpdateDailyReport(DATE(OLD.created_at));
    END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_daily_reports_after_order_insert` AFTER INSERT ON `orders` FOR EACH ROW BEGIN
        CALL UpdateDailyReport(DATE(NEW.created_at));
    END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_daily_reports_after_order_update` AFTER UPDATE ON `orders` FOR EACH ROW BEGIN
        CALL UpdateDailyReport(DATE(OLD.created_at));
        IF DATE(OLD.created_at) != DATE(NEW.created_at) THEN
            CALL UpdateDailyReport(DATE(NEW.created_at));
        END IF;
    END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `product_price` decimal(10,2) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `price`, `product_price`, `quantity`, `created_at`) VALUES
(1, 1, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-18 12:41:49'),
(2, 1, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-18 12:41:49'),
(3, 2, 3, 'Trà sữa', 40000.00, 40000.00, 1, '2025-12-18 12:41:49'),
(4, 2, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-18 12:41:49'),
(5, 3, 1, 'Cà phê đen', 25000.00, 25000.00, 2, '2025-12-18 13:11:19'),
(6, 5, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-18 13:21:24'),
(7, 6, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-18 13:24:40'),
(8, 7, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-18 13:39:47'),
(9, 8, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-18 13:44:43'),
(10, 9, 1, 'Cà phê đen', 25000.00, 25000.00, 3, '2025-12-18 13:46:59'),
(11, 10, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-18 13:49:08'),
(12, 11, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-18 14:02:20'),
(13, 12, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-18 14:04:57'),
(24, 18, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-21 09:50:15'),
(34, 23, 7, 'Americano', 50000.00, 50000.00, 1, '2025-12-21 10:29:03'),
(39, 27, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-21 10:53:22'),
(40, 28, 3, 'Capuchino', 40000.00, 40000.00, 1, '2025-12-21 10:58:27'),
(41, 28, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-21 10:58:27'),
(42, 28, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-21 10:58:27'),
(44, 26, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-21 11:02:55'),
(45, 25, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-21 11:02:55'),
(46, 24, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-21 11:02:55'),
(47, 24, 7, 'Americano', 50000.00, 50000.00, 1, '2025-12-21 11:02:55'),
(48, 22, NULL, 'Đơn hàng tổng hợp', 1135000.00, 1135000.00, 1, '2025-12-21 11:02:55'),
(49, 21, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-21 11:02:55'),
(50, 19, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-21 11:02:55'),
(51, 17, 2, 'Cà phê sữa', 30000.00, 30000.00, 1, '2025-12-21 11:02:55'),
(52, 16, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-21 11:02:55'),
(53, 15, NULL, 'Đơn hàng tổng hợp', 325000.00, 325000.00, 1, '2025-12-21 11:02:55'),
(54, 14, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-21 11:02:55'),
(55, 13, 1, 'Cà phê đen', 25000.00, 25000.00, 1, '2025-12-21 11:02:55'),
(56, 30, NULL, 'Cà phê đen', 0.00, 25000.00, 1, '2025-12-21 11:13:24');

--
-- Bẫy `order_items`
--
DELIMITER $$
CREATE TRIGGER `update_daily_reports_after_item_delete` AFTER DELETE ON `order_items` FOR EACH ROW BEGIN
        DECLARE order_date DATE;
        SELECT DATE(created_at) INTO order_date FROM orders WHERE id = OLD.order_id;
        CALL UpdateDailyReport(order_date);
    END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_daily_reports_after_item_insert` AFTER INSERT ON `order_items` FOR EACH ROW BEGIN
        DECLARE order_date DATE;
        SELECT DATE(created_at) INTO order_date FROM orders WHERE id = NEW.order_id;
        CALL UpdateDailyReport(order_date);
    END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_daily_reports_after_item_update` AFTER UPDATE ON `order_items` FOR EACH ROW BEGIN
        DECLARE order_date DATE;
        SELECT DATE(created_at) INTO order_date FROM orders WHERE id = NEW.order_id;
        CALL UpdateDailyReport(order_date);
    END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `image`, `status`, `created_at`) VALUES
(1, 1, 'Cà phê đen', 'Cà phê đen đậm đà hương vị nguyên bản. Đắng nhẹ, thơm lâu, tỉnh táo cả ngày.', 25000.00, 'Hinhanh/3.jpg', 'available', '2025-12-18 12:41:49'),
(2, 1, 'Cà phê sữa', 'Cà phê sữa béo ngậy, hài hòa vị đắng, sự kết hợp hoàn hảo giữa cà phê và sữa. Ngọt dịu, thơm ngon, dễ uống.', 30000.00, 'Hinhanh/caphesua.jpg', 'available', '2025-12-18 12:41:49'),
(3, 1, 'Capuchino', 'Cappuccino – béo mịn lớp bọt sữa, đậm vị cà phê. Sự cân bằng hoàn hảo giữa espresso và sữa. Nhẹ nhàng, thơm mịn, đầy cuốn hút.\r\nCappuccino cho những khoảnh khắc thư giãn.', 40000.00, 'Hinhanh/capuchino.jpg', 'available', '2025-12-18 12:41:49'),
(4, 1, 'Cafés Chauds', 'Cafés Chauds thưởng thức hương vị ấm áp từ những hạt cà phê tuyển chọn, được pha chế tinh tế để sưởi ấm tâm hồn bạn vào bất kỳ thời điểm nào trong ngày.', 45000.00, 'Hinhanh/americano.jpg', 'available', '2025-12-18 12:41:49'),
(5, 1, 'Cà phê muối', 'Cà phê muối – mặn nhẹ, béo thơm, lạ mà ngon. Sự hòa quyện độc đáo giữa cà phê và vị mặn.', 30000.00, 'Hinhanh/caphemuoi.jpg', 'available', '2025-12-20 13:25:46'),
(6, 1, 'Cà phê sữa tươi', 'Cà phê sữa tươi – béo mịn, thơm dịu. Vị cà phê đậm hòa quyện cùng sữa tươi thanh ngọt.\r\nMềm mại vị sữa, đậm đà vị cà phê.', 25000.00, 'Hinhanh/caphesuatuoi.jpg', 'available', '2025-12-20 13:32:37'),
(7, 1, 'Americano', 'Americano – nhẹ nhàng, thanh vị cà phê. Espresso pha loãng, dễ uống. Vị cà phê rõ, không quá đắng.', 50000.00, 'Hinhanh/americano.jpg', 'available', '2025-12-20 13:36:40'),
(8, 1, 'Cà phê Arabica', 'Arabica – hương thơm thanh nhẹ, vị chua dịu. Cà phê Arabica tinh tế, dễ uống.\r\nVị chua thanh, hậu vị ngọt nhẹ.', 50000.00, 'Hinhanh/arabica.jpg', 'available', '2025-12-20 13:37:47'),
(9, 1, 'Cà phê Robusta', 'Robusta – đậm mạnh, hàm lượng caffeine cao.\r\nVị đắng rõ, hậu vị mạnh mẽ. Cà phê Robusta cho người thích vị đậm.', 45000.00, 'Hinhanh/robusta.jpg', 'available', '2025-12-20 13:39:32'),
(10, 2, 'Matcha Latte', 'Matcha Latte – vị trà xanh thanh mát hòa quyện cùng sữa béo mịn. Thơm nhẹ matcha, ngọt dịu, dễ uống.\r\n\r\n', 35000.00, 'Hinhanh/matcha.jpg', 'available', '2025-12-20 13:44:19'),
(11, 2, 'Matcha machiato', 'Matcha Macchiato – trà xanh đậm vị, phủ kem sữa béo mịn. Vị matcha thanh nhẹ kết hợp lớp macchiato mằn mặn. Đắng nhẹ, béo dịu, hậu vị cân bằng.', 40000.00, 'Hinhanh/matcha machiato.jpg', 'available', '2025-12-20 13:46:44'),
(12, 2, 'Matcha kem sữa', 'Matcha kem sữa – béo mịn, thơm đậm trà xanh. Vị matcha thanh nhẹ kết hợp lớp kem sữa mềm mịn.\r\n\r\n', 30000.00, 'Hinhanh/matcha kemsua.jpg', 'available', '2025-12-20 13:51:04'),
(13, 3, 'Trà nhài đắc thơm', 'Trà nhài đặc thơm – hương hoa nhài lan tỏa dịu nhẹ. Vị trà thanh mát, thơm lâu, dễ chịu. Hương nhài tinh tế, uống là thư giãn.', 30000.00, 'Hinhanh/tranhaidacthom.jpg', 'available', '2025-12-20 13:53:16'),
(14, 3, 'Trà chanh thái', 'Trà chanh thái chua nhẹ, thanh mát, giải khát tức thì. Vị trà dịu hòa cùng chanh tươi sảng khoái. Mát lành, dễ uống.', 25000.00, 'Hinhanh/tra chanh thai.jpg', 'available', '2025-12-20 13:55:02'),
(15, 3, 'Trà vải lài', 'Trà vải lài hương vải ngọt ngào hòa cùng trà nhài thơm dịu. Vị trà thanh mát, quyện hương vải tươi.', 30000.00, 'Hinhanh/travai.jpg', 'available', '2025-12-20 13:58:33'),
(16, 3, 'Trà nhiệt đới', 'Trà nhiệt đới tươi mát, bùng vị trái cây.\r\nHòa quyện hương vị trái cây nhiệt đới sảng khoái.', 30000.00, 'Hinhanh/tranhietdoi.jpg', 'available', '2025-12-20 14:02:37'),
(17, 3, 'Trà sữa Olong', 'Trà sữa Ô Long – đậm vị trà, béo nhẹ sữa. Hương Ô Long rang thơm, hậu vị sâu.', 35000.00, 'Hinhanh/trasuaolong.jpg', 'available', '2025-12-20 14:04:16'),
(18, 3, 'Trà sữa gạo rang', 'Trà sữa gạo rang – thơm bùi, béo nhẹ.\r\nHương gạo rang ấm áp hòa cùng sữa mịn.', 35000.00, 'Hinhanh/trasuagaorang.jpg', 'available', '2025-12-20 14:05:37'),
(19, 3, 'Trà sữa đậm', 'Trà sữa đậm – đậm vị trà, béo vừa sữa.\r\nHương trà rõ nét, hậu vị sâu. Uống là cảm nhận trọn vị trà.', 30000.00, 'Hinhanh/trasuadam.jpg', 'available', '2025-12-20 14:10:49'),
(20, 3, 'Trà sữa chocolate', 'Trà sữa chocolate – ngọt ngào, béo mịn, thơm cacao. Sự kết hợp hài hòa giữa trà sữa và chocolate. Đậm vị chocolate, dễ uống.', 35000.00, 'Hinhanh/trasuasocola.jpg', 'available', '2025-12-20 14:15:17'),
(21, 3, 'Trà sữa kem cheese', 'Trà sữa kem cheese – béo mặn nhẹ, thơm ngậy. Lớp kem cheese mịn màng phủ trên nền trà sữa đậm vị.', 30000.00, 'Hinhanh/trasuakemcheese.jpg', 'available', '2025-12-20 14:16:44'),
(22, 4, 'Croissant Socola', 'Croissant socola – giòn xốp bên ngoài, tan chảy socola bên trong. Lớp bánh bơ thơm lừng kết hợp socola ngọt ngào. Giòn nhẹ, béo bơ, đậm vị socola.', 45000.00, 'Hinhanh/banhngot.jpg', 'available', '2025-12-20 14:18:40'),
(23, 4, 'Panna Cotta', 'Panna Cotta – mềm mịn, béo nhẹ, tan ngay trong miệng. Tráng miệng Ý tinh tế với vị sữa dịu ngọt. Mát lạnh, nhẹ nhàng, dễ thưởng thức.', 25000.00, 'Hinhanh/panacotta.jpg', 'available', '2025-12-20 14:22:34'),
(24, 4, 'Tiramisu', 'Tiramisu – mềm mịn, đậm vị cà phê. Bánh Ý kinh điển với lớp kem béo nhẹ. Hòa quyện cacao, cà phê và kem mascarpone.', 45000.00, 'Hinhanh/tiramisu.jpg', 'available', '2025-12-20 14:26:02'),
(25, 4, 'Donuts', 'Bánh donuts mềm mịn, ngọt ngào với đa dạng lớp phủ và nhân kem, mang lại hương vị hạnh phúc trong từng miếng cắn.', 25000.00, 'Hinhanh/donuts.jpg', 'available', '2025-12-21 07:52:02'),
(26, 4, 'Macaron', 'Nàng thơ của ẩm thực Pháp với lớp vỏ giòn tan, nhân kem mềm mượt và bảng màu sắc ngọt ngào, mang đến trải nghiệm vị giác đầy tinh tế.', 30000.00, 'Hinhanh/macaron.jpg', 'available', '2025-12-21 07:55:08'),
(27, 4, 'Cupcake', 'Những chiếc bánh kem mini xinh xắn với cốt bánh bông lan mềm xốp, kết hợp cùng lớp kem tươi béo ngậy trang trí cầu kỳ, mang lại niềm vui trong từng miếng bánh.', 30000.00, 'Hinhanh/cupcake.jpg', 'available', '2025-12-21 07:57:41'),
(28, 1, 'Cortado', 'Sự cân bằng hoàn hảo giữa vị Espresso đậm đà và một lượng sữa nóng tương đương, giúp làm dịu độ đắng nhưng vẫn giữ trọn hương thơm nồng nàn của cà phê.', 30000.00, 'Hinhanh/26.jpg', 'available', '2025-12-21 08:00:07'),
(29, 1, 'Cà phê phin', 'Cà phê truyền thống được pha chế thủ công qua phin nhôm, giữ trọn hương vị đậm đà và phong cách thưởng thức chậm rãi của người Việt.', 25000.00, 'Hinhanh/22.jpg', 'available', '2025-12-21 08:06:34'),
(30, 1, 'Flat White', 'Flat White sự kết hợp tinh tế giữa Espresso đậm đặc và lớp sữa nóng đánh bọt mịn màng (microfoam), mang lại hương vị cà phê nồng nàn nhưng vẫn vô cùng mượt mà.', 45000.00, 'Hinhanh/25.jpg', 'available', '2025-12-21 08:11:52'),
(31, 1, 'Espresso Macchiato', 'Espresso nguyên chất được điểm xuyết một lớp bọt sữa mịn màng trên bề mặt.', 50000.00, 'Hinhanh/23.jpg', 'available', '2025-12-21 08:13:15'),
(32, 1, 'Cà phê chuối', 'Sự kết hợp độc đáo giữa Espresso đậm đà và hỗn hợp chuối tươi xay nhuyễn mịn màng. Một thức uống đầy năng lượng, vừa có vị đắng nhẹ, vừa có vị ngọt thơm tự nhiên của trái cây nhiệt đới.', 30000.00, 'Hinhanh/caphechuoi.jpg', 'available', '2025-12-21 08:19:14'),
(33, 1, 'Cà phê dừa', 'Sự hòa quyện tuyệt vời giữa cốt dừa đá xay béo ngậy, ngọt thơm và cà phê phin đậm đà. Một thức uống mát lạnh, mang đậm hương vị nhiệt đới.', 35000.00, 'Hinhanh/caphedua.jpg', 'available', '2025-12-21 08:20:19'),
(34, 1, 'Latte', 'Latte trong tiếng Ý nghĩa là \"sữa\". Một ly Latte tiêu chuẩn bao gồm: 1 phần Espresso, 3 phần sữa nóng (được làm nóng bằng hơi nước), 1 lớp bọt sữa mỏng (khoảng 1cm) trên cùng để nghệ nhân vẽ hình.', 40000.00, 'Hinhanh/latte.jpg', 'available', '2025-12-21 08:22:44'),
(36, 1, 'Doppio', 'Suất Espresso gấp đôi đậm đặc, giữ trọn vẹn hương vị nồng nàn và lớp crema quyến rũ.', 45000.00, 'Hinhanh/doppio.jpg', 'available', '2025-12-21 08:36:10'),
(37, NULL, 'Cà phê Irish', 'Cà phê Irish (Irish Coffee) là một loại đồ uống cocktail nóng đầy quyến rũ, kết hợp giữa cà phê, rượu Whiskey Ireland và lớp kem tươi.', 50000.00, 'Hinhanh/cpirish.jpg', 'available', '2025-12-21 08:39:04');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` varchar(20) DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `phone`, `full_name`, `role`, `created_at`) VALUES
(2, 'user1', 'user1@gmail.com', 'password', NULL, 'User 1', 'customer', '2025-12-18 12:41:49'),
(3, 'user2', 'user2@gmail.com', 'password', NULL, 'User 2', 'customer', '2025-12-18 12:41:49'),
(4, 'Hinguyen', 'nguyenthanhthinh078@gmail.com', '$2y$10$LbImPTWFsbCmQuQhHhSFWOkJ/XsScMf5fOJVoGglHP61V34Y3UV5u', NULL, NULL, 'customer', '2025-12-18 13:11:02');

-- --------------------------------------------------------

--
-- Cấu trúc cho view `daily_reports_detailed`
--
DROP TABLE IF EXISTS `daily_reports_detailed`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `daily_reports_detailed`  AS SELECT `dr`.`id` AS `id`, `dr`.`report_date` AS `report_date`, `dr`.`total_orders` AS `total_orders`, `dr`.`total_revenue` AS `total_revenue`, `dr`.`total_amount` AS `total_amount`, `dr`.`total_products_sold` AS `total_products_sold`, `dr`.`top_product` AS `top_product`, coalesce(`dr`.`top_customer`,'Chưa có dữ liệu') AS `top_customer`, `dr`.`created_at` AS `created_at`, `dr`.`updated_at` AS `updated_at`, group_concat(distinct `o`.`id` order by `o`.`id` ASC separator ',') AS `order_ids`, group_concat(distinct `o`.`customer_name` order by `o`.`customer_name` ASC separator ',') AS `customers`, group_concat(distinct `oi`.`product_name` order by `oi`.`product_name` ASC separator ',') AS `products_sold`, count(distinct `o`.`customer_name`) AS `unique_customers`, count(distinct `oi`.`product_name`) AS `unique_products` FROM ((`daily_reports` `dr` left join `orders` `o` on(cast(`o`.`created_at` as date) = `dr`.`report_date`)) left join `order_items` `oi` on(`o`.`id` = `oi`.`order_id`)) GROUP BY `dr`.`id`, `dr`.`report_date`, `dr`.`total_orders`, `dr`.`total_revenue`, `dr`.`total_amount`, `dr`.`total_products_sold`, `dr`.`top_product`, `dr`.`top_customer`, `dr`.`created_at`, `dr`.`updated_at` ;

-- --------------------------------------------------------

--
-- Cấu trúc cho view `daily_reports_with_relations`
--
DROP TABLE IF EXISTS `daily_reports_with_relations`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `daily_reports_with_relations`  AS SELECT `dr`.`id` AS `id`, `dr`.`report_date` AS `report_date`, `dr`.`total_orders` AS `total_orders`, `dr`.`total_revenue` AS `total_revenue`, `dr`.`total_amount` AS `total_amount`, `dr`.`total_products_sold` AS `total_products_sold`, `dr`.`top_product` AS `top_product`, `dr`.`top_product_id` AS `top_product_id`, `p`.`name` AS `top_product_full_name`, `p`.`price` AS `top_product_price`, `p`.`category_id` AS `top_product_category_id`, `dr`.`top_customer` AS `top_customer`, `dr`.`top_customer_id` AS `top_customer_id`, `u`.`username` AS `top_customer_username`, `u`.`email` AS `top_customer_email`, `u`.`full_name` AS `top_customer_full_name`, `dr`.`created_at` AS `created_at`, `dr`.`updated_at` AS `updated_at`, (select count(distinct `o`.`customer_name`) from `orders` `o` where cast(`o`.`created_at` as date) = `dr`.`report_date`) AS `unique_customers`, (select count(distinct `oi`.`product_name`) from (`order_items` `oi` join `orders` `o` on(`oi`.`order_id` = `o`.`id`)) where cast(`o`.`created_at` as date) = `dr`.`report_date`) AS `unique_products` FROM ((`daily_reports` `dr` left join `products` `p` on(`dr`.`top_product_id` = `p`.`id`)) left join `users` `u` on(`dr`.`top_customer_id` = `u`.`id`)) ;

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `daily_reports`
--
ALTER TABLE `daily_reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `report_date` (`report_date`),
  ADD KEY `fk_daily_reports_top_customer` (`top_customer_id`),
  ADD KEY `fk_daily_reports_top_product` (`top_product_id`);

--
-- Chỉ mục cho bảng `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Chỉ mục cho bảng `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `daily_reports`
--
ALTER TABLE `daily_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT cho bảng `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT cho bảng `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `daily_reports`
--
ALTER TABLE `daily_reports`
  ADD CONSTRAINT `fk_daily_reports_top_customer` FOREIGN KEY (`top_customer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_daily_reports_top_product` FOREIGN KEY (`top_product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Các ràng buộc cho bảng `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Các ràng buộc cho bảng `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
