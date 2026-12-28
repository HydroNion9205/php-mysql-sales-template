<?php
require_once '/var/www/src/includes/admin/auth.php';
$pageTitle = 'Quản lý danh mục';

require_once '/var/www/src/config/database.php';

$sql = "
    SELECT
        CategoryID,
        CategoryName,
        Description
    FROM categories
    ORDER BY CategoryID
";

$result = $conn->query($sql);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">

        <h2>Quản lý danh mục</h2>

        <a href="/admin/categories/create.php" class="btn btn-primary">
            Thêm danh mục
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
                    <th>Tên danh mục</th>
                    <th>Mô tả</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>

            <?php while ($category = $result->fetch_assoc()): ?>

                <tr>

                    <td>
                        <?= $category['CategoryID'] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($category['CategoryName']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($category['Description'] ?? '') ?>
                    </td>

                    <td>

                        <a href="/admin/categories/edit.php?id=<?= (int) $category['CategoryID'] ?>" class="btn btn-sm btn-warning">
                            Sửa
                        </a>

                        <form method="post" action="/admin/categories/delete.php" class="d-inline"
                              onsubmit="return confirm('Xóa danh mục này?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $category['CategoryID'] ?>">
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
