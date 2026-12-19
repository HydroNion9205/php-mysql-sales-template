<?php
/*
 * Bảo vệ khu vực quản trị.
 * Mọi trang trong /admin/ phải nạp tệp này ở dòng đầu tiên,
 * trước khi xử lý bất kỳ dữ liệu GET/POST nào.
 */
require_once '/var/www/src/config/session.php';

$isAdminUser = isset($_SESSION['customer_id'])
    && (($_SESSION['customer_role'] ?? '') === 'admin');

if (!$isAdminUser) {
    header('Location: /login.php?next=admin');
    exit;
}
