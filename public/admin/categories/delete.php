<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/categories/');
    exit;
}

$categoryId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$categoryId) {
    $_SESSION['flash_error'] = 'Mã danh mục không hợp lệ.';
    header('Location: /admin/categories/');
    exit;
}

try {
    $stmt = $conn->prepare('DELETE FROM categories WHERE CategoryID = ?');
    $stmt->bind_param('i', $categoryId);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    $_SESSION[$deleted > 0 ? 'flash_success' : 'flash_error'] = $deleted > 0
        ? 'Đã xóa danh mục.'
        : 'Không tìm thấy danh mục cần xóa.';
} catch (mysqli_sql_exception $e) {
    // 1451: danh mục đang có sản phẩm tham chiếu (khóa ngoại)
    $_SESSION['flash_error'] = $e->getCode() === 1451
        ? 'Không thể xóa: danh mục này đang có sản phẩm. Hãy chuyển hoặc xóa các sản phẩm trước.'
        : 'Không thể xóa danh mục do lỗi cơ sở dữ liệu.';
}

header('Location: /admin/categories/');
exit;
