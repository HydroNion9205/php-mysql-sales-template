<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/validation.php';

$pageTitle = 'Thêm đơn vị giao hàng';
$formTitle = 'Thêm đơn vị giao hàng';
$shipperName = '';
$phone = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipperName = trim($_POST['shipper_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $phoneValue = $phone === '' ? null : normalize_business_phone($phone);

    if ($shipperName === '') {
        $errorMessage = 'Vui lòng nhập tên đơn vị giao hàng.';
    } elseif (mb_strlen($shipperName) > 100) {
        $errorMessage = 'Tên đơn vị giao hàng tối đa 100 ký tự.';
    } elseif ($phone !== '' && $phoneValue === null) {
        $errorMessage = 'Số điện thoại không hợp lệ. Ví dụ đúng: 0912345678 hoặc 19001234.';
    } else {
        $stmt = $conn->prepare('INSERT INTO shippers (ShipperName, Phone) VALUES (?, ?)');
        $stmt->bind_param('ss', $shipperName, $phoneValue);
        $stmt->execute();
        $stmt->close();

        $_SESSION['flash_success'] = 'Đã thêm đơn vị giao hàng "' . $shipperName . '".';
        header('Location: /admin/shippers/');
        exit;
    }
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
require __DIR__ . '/_form.php';
require_once '/var/www/src/includes/admin/footer.php';
