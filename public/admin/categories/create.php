<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/admin/category_fields.php';

$pageTitle = 'Thêm danh mục';
$formTitle = 'Thêm danh mục';
$categoryName = '';
$description = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryName = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    $errorMessage = category_input_error($conn, $categoryName, $description);

    if ($errorMessage === '') {
        $stmt = $conn->prepare('INSERT INTO categories (CategoryName, Description) VALUES (?, ?)');
        $descriptionValue = $description === '' ? null : $description;
        $stmt->bind_param('ss', $categoryName, $descriptionValue);
        $stmt->execute();
        $stmt->close();

        $_SESSION['flash_success'] = 'Đã thêm danh mục "' . $categoryName . '".';
        header('Location: /admin/categories/');
        exit;
    }
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
require __DIR__ . '/_form.php';
require_once '/var/www/src/includes/admin/footer.php';
