<?php
require_once '/var/www/src/includes/admin/auth.php';
$pageTitle = 'Quản lý sản phẩm';

require_once '/var/www/src/config/database.php';

$sql = "
    SELECT
        p.ProductID,
        p.ProductCode,
        p.ProductName,
        p.Unit,
        p.Price,
        p.StockQuantity,
        p.IsActive,
        c.CategoryName,
        s.SupplierName,
        pi.ImageFile,
        pi.AltText
    FROM products AS p
    INNER JOIN categories AS c ON c.CategoryID = p.CategoryID
    INNER JOIN suppliers AS s ON s.SupplierID = p.SupplierID
    LEFT JOIN product_images AS pi
        ON pi.ProductID = p.ProductID
        AND pi.IsPrimary = 1
    ORDER BY
        p.ProductID
";

$result = $conn->query($sql);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Quản lý sản phẩm</h2>

        <a href="/admin/products/create.php" class="btn btn-primary">
            Thêm sản phẩm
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

        <table class="table table-bordered table-striped align-middle">

            <thead class="table-dark">
                <tr>
                    <th>Hình ảnh</th>
                    <th>Mã SP</th>
                    <th>Tên sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Nhà cung cấp</th>
                    <th>Đơn vị</th>
                    <th>Giá</th>
                    <th>Tồn kho</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>

            <?php while ($product = $result->fetch_assoc()): ?>

                <tr>
                    <?php
                    $imageFile = $product['ImageFile'] ?? '';
                    $altText = $product['AltText'] ?? $product['ProductName'];
                    ?>

                    <td>
                        <?php if ($imageFile !== ''): ?>
                        <img
                            src="/uploads/products/<?= htmlspecialchars($imageFile) ?>"
                            alt="<?= htmlspecialchars($altText) ?>"
                            width="80"
                            class="img-thumbnail"
                        >
                        <?php else: ?>
                        <span class="text-muted small">Chưa có ảnh</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($product['ProductCode']) ?></td>

                    <td><?= htmlspecialchars($product['ProductName']) ?></td>

                    <td><?= htmlspecialchars($product['CategoryName']) ?></td>

                    <td><?= htmlspecialchars($product['SupplierName']) ?></td>

                    <td><?= htmlspecialchars($product['Unit'] ?? '') ?></td>

                    <td class="text-end">
                        <?= number_format(
                            (float) $product['Price'],
                            0,
                            ',',
                            '.'
                        ) ?> đ
                    </td>

                    <td class="text-end">
                        <?= (int) $product['StockQuantity'] ?>
                    </td>

                    <td>
                        <?php if ((int) $product['IsActive'] === 1): ?>

                            <span class="badge bg-success">
                                Đang bán
                            </span>

                        <?php else: ?>

                            <span class="badge bg-secondary">
                                Ngừng bán
                            </span>

                        <?php endif; ?>
                    </td>

                    <td>
                        <a href="/admin/products/edit.php?id=<?= $product['ProductID'] ?>" class="btn btn-sm btn-warning">
                            Sửa
                        </a>

                        <form
                            action="/admin/products/delete.php"
                            method="post"
                            class="d-inline"
                            onsubmit="return confirm('Bạn có chắc muốn xóa sản phẩm này?');"
                        >
                            <?= csrf_field() ?>
                            <input
                                type="hidden"
                                name="id"
                                value="<?= $product['ProductID'] ?>"
                            >
                            <button
                                type="submit"
                                class="btn btn-sm btn-danger"
                            >
                                Xóa
                            </button>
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
