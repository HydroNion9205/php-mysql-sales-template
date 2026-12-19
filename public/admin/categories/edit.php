<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';

$categoryId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$categoryId) {
    header('Location: /admin/categories/');
    exit;
}

$stmt = $conn->prepare('SELECT CategoryID, CategoryName, Description FROM categories WHERE CategoryID = ?');
$stmt->bind_param('i', $categoryId);
$stmt->execute();
$category = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$category) {
    $_SESSION['flash_error'] = 'Không tìm thấy danh mục cần sửa.';
    header('Location: /admin/categories/');
    exit;
}

$pageTitle = 'Sửa danh mục';
$formTitle = 'Sửa danh mục #' . $categoryId;
$categoryName = $category['CategoryName'];
$description = $category['Description'] ?? '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryName = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($categoryName === '') {
        $errorMessage = 'Vui lòng nhập tên danh mục.';
    } elseif (mb_strlen($categoryName) > 200) {
        $errorMessage = 'Tên danh mục tối đa 200 ký tự.';
    } else {
        $stmt = $conn->prepare('UPDATE categories SET CategoryName = ?, Description = ? WHERE CategoryID = ?');
        $descriptionValue = $description === '' ? null : $description;
        $stmt->bind_param('ssi', $categoryName, $descriptionValue, $categoryId);
        $stmt->execute();
        $stmt->close();

        $_SESSION['flash_success'] = 'Đã cập nhật danh mục "' . $categoryName . '".';
        header('Location: /admin/categories/');
        exit;
    }
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
require __DIR__ . '/_form.php';
require_once '/var/www/src/includes/admin/footer.php';
