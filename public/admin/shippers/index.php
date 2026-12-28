<?php
require_once '/var/www/src/includes/admin/auth.php';
$pageTitle = 'Quản lý người giao hàng';
require_once '/var/www/src/config/database.php';

$sql = "
    SELECT
        ShipperID,
        ShipperName,
        Phone
    FROM shippers
    ORDER BY ShipperID
";
$result = $conn->query($sql);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Quản lý người giao hàng</h2>
        <a href="/admin/shippers/create.php" class="btn btn-primary">
            Thêm đơn vị giao hàng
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
                    <th>Tên đơn vị giao hàng</th>
                    <th>Số điện thoại</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($shipper = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $shipper['ShipperID'] ?></td>
                    <td><?= htmlspecialchars($shipper['ShipperName']) ?></td>
                    <td><?= htmlspecialchars($shipper['Phone'] ?? '') ?></td>
                    <td>
                        <a href="/admin/shippers/edit.php?id=<?= (int) $shipper['ShipperID'] ?>" class="btn btn-sm btn-warning">
                            Sửa
                        </a>
                        <form method="post" action="/admin/shippers/delete.php" class="d-inline"
                              onsubmit="return confirm('Xóa đơn vị giao hàng này?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $shipper['ShipperID'] ?>">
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
