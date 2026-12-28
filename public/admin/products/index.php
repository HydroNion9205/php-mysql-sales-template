<?php
require_once '/var/www/src/includes/admin/auth.php';
$pageTitle = 'Quản lý sản phẩm';

require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/format.php';
require_once '/var/www/src/includes/pagination.php';
require_once '/var/www/src/includes/search.php';

// Các trạng thái để lọc: [tên hiển thị, điều kiện SQL]
const PRODUCT_STATUS_FILTERS = [
    'active'    => ['Đang bán', 'p.IsActive = 1'],
    'inactive'  => ['Ngừng bán', 'p.IsActive = 0'],
    'low-stock' => ['Sắp hết hàng (≤ 5)', 'p.StockQuantity <= 5']
];

$keyword = is_string($_GET['keyword'] ?? null) ? trim($_GET['keyword']) : '';
$categoryID = max(0, (int) ($_GET['category'] ?? 0));
$status = $_GET['status'] ?? '';
if (!is_string($status) || !isset(PRODUCT_STATUS_FILTERS[$status])) {
    $status = '';
}

$filters = ['keyword' => $keyword, 'category' => $categoryID, 'status' => $status];
$hasFilter = $keyword !== '' || $categoryID > 0 || $status !== '';

$conditions = '1 = 1';
$params = [];

if ($keyword !== '') {
    $conditions .= ' AND (p.ProductName LIKE ? COLLATE ' . SEARCH_COLLATION . ' OR p.ProductCode LIKE ?)';
    array_push($params, like_pattern($keyword), like_pattern($keyword));
}

if ($categoryID > 0) {
    $conditions .= ' AND p.CategoryID = ?';
    $params[] = $categoryID;
}

if ($status !== '') {
    $conditions .= ' AND ' . PRODUCT_STATUS_FILTERS[$status][1];
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM products p WHERE $conditions");
$stmt->execute($params);
$totalProducts = (int) $stmt->get_result()->fetch_column();
$stmt->close();

[$page, $totalPages, $offset] = paginate($totalProducts, ADMIN_ITEMS_PER_PAGE);
remember_list('/admin/products/', $filters, $page);

$stmt = $conn->prepare("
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
    WHERE $conditions
    ORDER BY p.ProductID DESC
    LIMIT " . ADMIN_ITEMS_PER_PAGE . " OFFSET $offset
");
$stmt->execute($params);
$result = $stmt->get_result();

$categories = $conn->query('SELECT CategoryID, CategoryName FROM categories ORDER BY CategoryName');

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

    <form method="get" class="row g-2 mb-3">
        <div class="col-12 col-lg">
            <input
                type="search"
                name="keyword"
                class="form-control"
                aria-label="Tìm sản phẩm"
                placeholder="Tìm theo tên hoặc mã sản phẩm"
                value="<?= htmlspecialchars($keyword) ?>"
            >
        </div>
        <div class="col-sm-6 col-lg-3">
            <select name="category" class="form-select" aria-label="Lọc theo danh mục">
                <option value="">Tất cả danh mục</option>
                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= (int) $category['CategoryID'] ?>"
                        <?= $categoryID === (int) $category['CategoryID'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['CategoryName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <select name="status" class="form-select" aria-label="Lọc theo trạng thái">
                <option value="">Tất cả trạng thái</option>
                <?php foreach (PRODUCT_STATUS_FILTERS as $statusKey => [$statusLabel]): ?>
                    <option value="<?= $statusKey ?>" <?= $status === $statusKey ? 'selected' : '' ?>>
                        <?= $statusLabel ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Tìm</button>
            <?php if ($hasFilter): ?>
                <a href="/admin/products/" class="btn btn-secondary">Xem tất cả</a>
            <?php endif; ?>
        </div>
    </form>

    <p class="text-muted">Tìm thấy <strong><?= $totalProducts ?></strong> sản phẩm.</p>

    <?php if ($totalProducts === 0): ?>
        <div class="alert alert-info">
            <?= $hasFilter ? 'Không có sản phẩm nào khớp với điều kiện đang chọn.' : 'Chưa có sản phẩm nào.' ?>
        </div>
    <?php else: ?>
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
                        <?= format_price($product['Price']) ?>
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

    <?php render_pagination('/admin/products/', $filters, $page, $totalPages); ?>
    <?php endif; ?>

</div>

<?php

require_once '/var/www/src/includes/admin/footer.php';

$conn->close();
