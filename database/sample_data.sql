-- ===================================================
-- Dữ liệu mẫu bổ sung cho dự án Cửa Hàng Của Tôi
-- Chạy an toàn với IF NOT EXISTS / INSERT IGNORE
-- ===================================================

SET NAMES utf8mb4;
USE ql_banhang;

-- 1. Đảm bảo cột Role tồn tại trong bảng customers
SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists 
FROM information_schema.COLUMNS 
WHERE TABLE_SCHEMA = 'ql_banhang' 
  AND TABLE_NAME = 'customers' 
  AND COLUMN_NAME = 'Role';

SET @alter_sql = IF(@col_exists = 0, 
    'ALTER TABLE customers ADD COLUMN Role VARCHAR(20) NOT NULL DEFAULT \'customer\' AFTER PasswordHash;', 
    'SELECT 1;');
PREPARE stmt FROM @alter_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Thêm hoặc cập nhật tài khoản Quản trị viên mẫu
-- Tài khoản 1: admin@admin.com (Mật khẩu: admin)
-- Tài khoản 2: admin@cuahang.vn (Mật khẩu: admin hoặc admin123)
INSERT INTO customers (CustomerName, ContactName, Address, City, PostalCode, Country, Phone, Email, PasswordHash, Role)
VALUES 
    ('Quản Trị Viên', 'Admin System', '01 Đại Lộ Khoa Học', 'TP. Hồ Chí Minh', '700000', 'Việt Nam', '0909999888', 'admin@admin.com', '$2y$10$3LdFOAdhurM/0hHJ7nyPR.bTVVulgGwXEBGMNnDiW3d00bmaFXFTW', 'admin'),
    ('Quản Trị Viên', 'Admin System', '01 Đại Lộ Khoa Học', 'TP. Hồ Chí Minh', '700000', 'Việt Nam', '0909999888', 'admin@cuahang.vn', '$2y$10$3LdFOAdhurM/0hHJ7nyPR.bTVVulgGwXEBGMNnDiW3d00bmaFXFTW', 'admin')
ON DUPLICATE KEY UPDATE 
    Role = 'admin', 
    PasswordHash = VALUES(PasswordHash), 
    CustomerName = 'Quản Trị Viên';

-- Cập nhật quyền admin cho tài khoản người dùng hiện tại nếu có
UPDATE customers SET Role = 'admin' WHERE Email = 'hydronion14598@gmail.com';

-- 3. Bổ sung sản phẩm mẫu để đủ ít nhất 8 sản phẩm cho lưới 4 cột x 2 hàng
INSERT INTO products (ProductID, ProductCode, ProductName, Description, Unit, Price, StockQuantity, IsActive, SupplierID, CategoryID)
VALUES
    (7, 'SP007', 'Bàn phím cơ không dây Asus ROG Azoth Moonlight', 'Bàn phím cơ Custom không dây cao cấp, Switch ROG NX bôi trơn sẵn, màn hình OLED độc đáo, kết nối 3 chế độ.', 'Chiếc', 5890000.00, 15, 1, 1, 3),
    (8, 'SP008', 'Màn hình Gaming Asus ROG Swift OLED PG27AQDM', 'Màn hình chuyên game 27 inch OLED 2K QHD 240Hz 0.03ms, độ phủ màu 99% DCI-P3, tản nhiệt tùy chỉnh độc quyền.', 'Chiếc', 21490000.00, 8, 1, 1, 2)
ON DUPLICATE KEY UPDATE 
    ProductName = VALUES(ProductName),
    Description = VALUES(Description),
    Unit = VALUES(Unit),
    Price = VALUES(Price),
    StockQuantity = VALUES(StockQuantity),
    IsActive = 1;

-- 4. Bổ sung hình ảnh sản phẩm cho các sản phẩm mới
INSERT INTO product_images (ProductImageID, ProductID, ImageFile, AltText, IsPrimary, SortOrder)
VALUES
    (50, 7, 'product-4cd55feb5f38980e.png', 'Bàn phím cơ không dây Asus ROG Azoth - ảnh chính', 1, 1),
    (51, 8, 'product-51db0c19f4a8cb30.webp', 'Màn hình Gaming Asus ROG Swift OLED - ảnh chính', 1, 1)
ON DUPLICATE KEY UPDATE 
    AltText = VALUES(AltText),
    IsPrimary = 1;
