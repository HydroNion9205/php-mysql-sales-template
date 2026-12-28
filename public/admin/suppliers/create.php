<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/admin/supplier_fields.php';

$pageTitle = 'Thêm nhà cung cấp';
$formTitle = 'Thêm nhà cung cấp';
$supplier = [];
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier = read_supplier_input();
    $errorMessage = supplier_input_error($supplier);

    if ($errorMessage === '') {
        $stmt = $conn->prepare('
            INSERT INTO suppliers
                (SupplierName, ContactName, Phone, Address, City, PostalCode, Country)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute(supplier_db_values($supplier));
        $stmt->close();

        $_SESSION['flash_success'] = 'Đã thêm nhà cung cấp "' . $supplier['SupplierName'] . '".';
        header('Location: /admin/suppliers/');
        exit;
    }
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
require __DIR__ . '/_form.php';
require_once '/var/www/src/includes/admin/footer.php';
