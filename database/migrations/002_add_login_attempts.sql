-- ===================================================
-- Thêm bảng ghi các lần đăng nhập sai cho CSDL đã tạo trước đó.
-- CSDL tạo mới đã có sẵn bảng này trong schema.sql.
-- Chạy lại nhiều lần vẫn an toàn, không xóa dữ liệu.
-- ===================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
    AttemptID INT AUTO_INCREMENT PRIMARY KEY,
    Email VARCHAR(255) NOT NULL,
    IpAddress VARCHAR(45) NOT NULL,
    AttemptedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_login_attempts_lookup (Email, IpAddress, AttemptedAt)
) CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
