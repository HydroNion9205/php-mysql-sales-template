<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/pagination.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/products/');
    exit;
}

$productID = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($productID <= 0) {
    $_SESSION['flash_error'] = 'Mã sản phẩm không hợp lệ.';
    header('Location: /admin/products/');
    exit;
}

// Lấy danh sách file ảnh trước khi xóa (bảng product_images sẽ tự xóa theo ON DELETE CASCADE)
$imageFiles = [];
$stmt = $conn->prepare('SELECT ImageFile FROM product_images WHERE ProductID = ?');
$stmt->bind_param('i', $productID);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $imageFiles[] = $row['ImageFile'];
}
$stmt->close();

try {
    $stmt = $conn->prepare('DELETE FROM products WHERE ProductID = ?');
    $stmt->bind_param('i', $productID);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    if ($deleted > 0) {
        // Xóa file ảnh trên đĩa sau khi xóa dữ liệu thành công
        foreach ($imageFiles as $fileName) {
            $path = '/var/www/html/uploads/products/' . basename($fileName);
            if (is_file($path)) {
                unlink($path);
            }
        }
        $_SESSION['flash_success'] = 'Đã xóa sản phẩm.';
    } else {
        $_SESSION['flash_error'] = 'Không tìm thấy sản phẩm cần xóa.';
    }
} catch (mysqli_sql_exception $e) {
    // 1451: sản phẩm đã có trong đơn hàng (khóa ngoại từ orderdetail)
    $_SESSION['flash_error'] = $e->getCode() === 1451
        ? 'Không thể xóa: sản phẩm đã có trong đơn hàng. Hãy chuyển sang trạng thái ngừng bán thay vì xóa.'
        : 'Không thể xóa sản phẩm do lỗi cơ sở dữ liệu.';
}

$conn->close();
header('Location: ' . list_url('/admin/products/'));
exit;
