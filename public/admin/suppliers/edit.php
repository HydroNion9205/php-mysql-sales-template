<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/admin/supplier_fields.php';

$supplierId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$supplierId) {
    header('Location: /admin/suppliers/');
    exit;
}

$stmt = $conn->prepare('SELECT * FROM suppliers WHERE SupplierID = ?');
$stmt->bind_param('i', $supplierId);
$stmt->execute();
$supplier = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$supplier) {
    $_SESSION['flash_error'] = 'Không tìm thấy nhà cung cấp cần sửa.';
    header('Location: /admin/suppliers/');
    exit;
}

$pageTitle = 'Sửa nhà cung cấp';
$formTitle = 'Sửa nhà cung cấp #' . $supplierId;
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier = read_supplier_input();
    $errorMessage = supplier_input_error($supplier);

    if ($errorMessage === '') {
        $stmt = $conn->prepare('
            UPDATE suppliers
            SET SupplierName = ?, ContactName = ?, Phone = ?, Address = ?,
                City = ?, PostalCode = ?, Country = ?
            WHERE SupplierID = ?
        ');
        $stmt->execute([...supplier_db_values($supplier), $supplierId]);
        $stmt->close();

        $_SESSION['flash_success'] = 'Đã cập nhật nhà cung cấp "' . $supplier['SupplierName'] . '".';
        header('Location: /admin/suppliers/');
        exit;
    }
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
require __DIR__ . '/_form.php';
require_once '/var/www/src/includes/admin/footer.php';
