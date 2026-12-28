-- ===================================================
-- Thêm nơi giao hàng vào bảng orders cho CSDL đã tạo trước đó.
-- CSDL tạo mới đã có sẵn hai cột này trong schema.sql.
-- Chạy lại nhiều lần vẫn an toàn, không xóa dữ liệu.
-- ===================================================

SET NAMES utf8mb4;

SELECT COUNT(*) INTO @col_exists
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'orders'
  AND COLUMN_NAME = 'ShippingAddress';

SET @alter_sql = IF(@col_exists = 0,
    'ALTER TABLE orders ADD COLUMN ShippingPhone VARCHAR(20) AFTER Status, ADD COLUMN ShippingAddress VARCHAR(200) AFTER ShippingPhone',
    'SELECT 1');
PREPARE stmt FROM @alter_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Đơn cũ: chép địa chỉ hiện tại của khách để các đơn sau không làm thay đổi nữa
UPDATE orders o
INNER JOIN customers c ON c.CustomerID = o.CustomerID
SET o.ShippingPhone = COALESCE(o.ShippingPhone, c.Phone),
    o.ShippingAddress = COALESCE(o.ShippingAddress, c.Address);
