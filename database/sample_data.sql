-- ===================================================
-- Dữ liệu mẫu bổ sung cho dự án Cửa Hàng Của Tôi
-- Chạy an toàn với IF NOT EXISTS / INSERT IGNORE
-- ===================================================

SET NAMES utf8mb4;
-- Không ghi cứng tên CSDL: MySQL chạy script này trong CSDL MYSQL_DATABASE (.env)

-- 1. Đảm bảo cột Role tồn tại trong bảng customers
SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists 
FROM information_schema.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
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
-- Tài khoản 2: admin@cuahang.vn (Mật khẩu: admin)
INSERT INTO customers (CustomerName, ContactName, Address, City, PostalCode, Country, Phone, Email, PasswordHash, Role)
VALUES 
    ('Quản Trị Viên', 'Admin System', '01 Đại Lộ Khoa Học', 'TP. Hồ Chí Minh', '700000', 'Việt Nam', '0909999888', 'admin@admin.com', '$2y$10$3LdFOAdhurM/0hHJ7nyPR.bTVVulgGwXEBGMNnDiW3d00bmaFXFTW', 'admin'),
    ('Quản Trị Viên', 'Admin System', '01 Đại Lộ Khoa Học', 'TP. Hồ Chí Minh', '700000', 'Việt Nam', '0909999888', 'admin@cuahang.vn', '$2y$10$3LdFOAdhurM/0hHJ7nyPR.bTVVulgGwXEBGMNnDiW3d00bmaFXFTW', 'admin')
ON DUPLICATE KEY UPDATE 
    Role = 'admin', 
    PasswordHash = VALUES(PasswordHash), 
    CustomerName = 'Quản Trị Viên';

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

-- 4. Bổ sung hình ảnh cho các sản phẩm mới, bỏ qua sản phẩm đã có ảnh
INSERT INTO product_images (ProductID, ImageFile, AltText, IsPrimary, SortOrder)
SELECT sample.*
FROM (
    SELECT 7 AS ProductID, 'product-8c838bee25ab4ec3.webp' AS ImageFile, 'Bàn phím cơ không dây Asus ROG Azoth - ảnh chính' AS AltText, 1 AS IsPrimary, 1 AS SortOrder
    UNION ALL
    SELECT 7, 'product-c753f181e57690ad.webp', 'Bàn phím cơ không dây Asus ROG Azoth - ảnh 2', 0, 2
    UNION ALL
    SELECT 7, 'product-31b73ce04a7154b5.webp', 'Bàn phím cơ không dây Asus ROG Azoth - ảnh 3', 0, 3
    UNION ALL
    SELECT 7, 'product-60f1c9c5f40cac51.webp', 'Bàn phím cơ không dây Asus ROG Azoth - ảnh 4', 0, 4
    UNION ALL
    SELECT 8, 'product-60ceb518ab8b30ce.webp', 'Màn hình Gaming Asus ROG Swift OLED - ảnh chính', 1, 1
    UNION ALL
    SELECT 8, 'product-05b53828a44f5833.png', 'Màn hình Gaming Asus ROG Swift OLED - ảnh 2', 0, 2
    UNION ALL
    SELECT 8, 'product-6527d8f505372312.png', 'Màn hình Gaming Asus ROG Swift OLED - ảnh 3', 0, 3
    UNION ALL
    SELECT 8, 'product-d07c644cbc396153.png', 'Màn hình Gaming Asus ROG Swift OLED - ảnh 4', 0, 4
) AS sample
WHERE NOT EXISTS (
    SELECT 1
    FROM product_images AS pi
    WHERE pi.ProductID = sample.ProductID
);
