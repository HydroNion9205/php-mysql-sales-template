<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/shippers/');
    exit;
}

$shipperId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$shipperId) {
    $_SESSION['flash_error'] = 'Mã đơn vị giao hàng không hợp lệ.';
    header('Location: /admin/shippers/');
    exit;
}

try {
    $stmt = $conn->prepare('DELETE FROM shippers WHERE ShipperID = ?');
    $stmt->bind_param('i', $shipperId);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    $_SESSION[$deleted > 0 ? 'flash_success' : 'flash_error'] = $deleted > 0
        ? 'Đã xóa đơn vị giao hàng.'
        : 'Không tìm thấy đơn vị giao hàng cần xóa.';
} catch (mysqli_sql_exception $e) {
    // 1451: đơn vị giao hàng đang được gán cho đơn hàng (khóa ngoại)
    $_SESSION['flash_error'] = $e->getCode() === 1451
        ? 'Không thể xóa: đơn vị giao hàng này đang được gán cho đơn hàng.'
        : 'Không thể xóa đơn vị giao hàng do lỗi cơ sở dữ liệu.';
}

header('Location: /admin/shippers/');
exit;
