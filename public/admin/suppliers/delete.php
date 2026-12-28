<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/suppliers/');
    exit;
}

$supplierId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$supplierId) {
    $_SESSION['flash_error'] = 'Mã nhà cung cấp không hợp lệ.';
    header('Location: /admin/suppliers/');
    exit;
}

try {
    $stmt = $conn->prepare('DELETE FROM suppliers WHERE SupplierID = ?');
    $stmt->bind_param('i', $supplierId);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    $_SESSION[$deleted > 0 ? 'flash_success' : 'flash_error'] = $deleted > 0
        ? 'Đã xóa nhà cung cấp.'
        : 'Không tìm thấy nhà cung cấp cần xóa.';
} catch (mysqli_sql_exception $e) {
    // 1451: nhà cung cấp đang có sản phẩm tham chiếu (khóa ngoại)
    $_SESSION['flash_error'] = $e->getCode() === 1451
        ? 'Không thể xóa: nhà cung cấp này đang có sản phẩm. Hãy chuyển hoặc xóa các sản phẩm trước.'
        : 'Không thể xóa nhà cung cấp do lỗi cơ sở dữ liệu.';
}

header('Location: /admin/suppliers/');
exit;
