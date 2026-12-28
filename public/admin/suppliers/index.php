<?php
require_once '/var/www/src/includes/admin/auth.php';
$pageTitle = 'Quản lý nhà cung cấp';
require_once '/var/www/src/config/database.php';

$result = $conn->query("
    SELECT
        s.SupplierID,
        s.SupplierName,
        s.ContactName,
        s.Phone,
        s.City,
        (SELECT COUNT(*) FROM products p WHERE p.SupplierID = s.SupplierID) AS ProductCount
    FROM suppliers s
    ORDER BY s.SupplierID
");

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Quản lý nhà cung cấp</h2>
        <a href="/admin/suppliers/create.php" class="btn btn-primary">
            Thêm nhà cung cấp
        </a>
    </div>

    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Tên nhà cung cấp</th>
                    <th>Người liên hệ</th>
                    <th>Số điện thoại</th>
                    <th>Thành phố</th>
                    <th class="text-end">Số sản phẩm</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($supplier = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= (int) $supplier['SupplierID'] ?></td>
                    <td><?= htmlspecialchars($supplier['SupplierName']) ?></td>
                    <td><?= htmlspecialchars($supplier['ContactName'] ?? '') ?></td>
                    <td><?= htmlspecialchars($supplier['Phone'] ?? '') ?></td>
                    <td><?= htmlspecialchars($supplier['City'] ?? '') ?></td>
                    <td class="text-end"><?= (int) $supplier['ProductCount'] ?></td>
                    <td>
                        <a href="/admin/suppliers/edit.php?id=<?= (int) $supplier['SupplierID'] ?>" class="btn btn-sm btn-warning">
                            Sửa
                        </a>
                        <form method="post" action="/admin/suppliers/delete.php" class="d-inline"
                              onsubmit="return confirm('Xóa nhà cung cấp này?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $supplier['SupplierID'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
