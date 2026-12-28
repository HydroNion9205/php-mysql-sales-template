<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/validation.php';

$shipperId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$shipperId) {
    header('Location: /admin/shippers/');
    exit;
}

$stmt = $conn->prepare('SELECT ShipperName, Phone FROM shippers WHERE ShipperID = ?');
$stmt->bind_param('i', $shipperId);
$stmt->execute();
$shipper = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$shipper) {
    $_SESSION['flash_error'] = 'Không tìm thấy đơn vị giao hàng cần sửa.';
    header('Location: /admin/shippers/');
    exit;
}

$pageTitle = 'Sửa đơn vị giao hàng';
$formTitle = 'Sửa đơn vị giao hàng #' . $shipperId;
$shipperName = $shipper['ShipperName'];
$phone = $shipper['Phone'] ?? '';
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
        $stmt = $conn->prepare('UPDATE shippers SET ShipperName = ?, Phone = ? WHERE ShipperID = ?');
        $stmt->bind_param('ssi', $shipperName, $phoneValue, $shipperId);
        $stmt->execute();
        $stmt->close();

        $_SESSION['flash_success'] = 'Đã cập nhật đơn vị giao hàng "' . $shipperName . '".';
        header('Location: /admin/shippers/');
        exit;
    }
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
require __DIR__ . '/_form.php';
require_once '/var/www/src/includes/admin/footer.php';
