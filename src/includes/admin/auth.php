<?php
/*
 * Bảo vệ khu vực quản trị.
 * Mọi trang trong /admin/ phải nạp tệp này ở dòng đầu tiên,
 * trước khi xử lý bất kỳ dữ liệu GET/POST nào.
 */
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';

$isAdminUser = false;

if (isset($_SESSION['customer_id'])) {
    // Đọc quyền từ CSDL ở mỗi trang vì quyền có thể đã đổi sau khi đăng nhập
    $stmt = $conn->prepare('SELECT Role FROM customers WHERE CustomerID = ?');
    $stmt->bind_param('i', $_SESSION['customer_id']);
    $stmt->execute();
    $currentRole = $stmt->get_result()->fetch_column();
    $stmt->close();

    if ($currentRole === false) {
        // Tài khoản đã bị xóa
        unset(
            $_SESSION['customer_id'],
            $_SESSION['customer_name'],
            $_SESSION['customer_role'],
            $_SESSION['is_admin']
        );
    } else {
        $isAdminUser = $currentRole === 'admin';
        $_SESSION['customer_role'] = $currentRole;
        $_SESSION['is_admin'] = $isAdminUser;
    }
}

if (!$isAdminUser) {
    header('Location: /login.php?next=admin');
    exit;
}
