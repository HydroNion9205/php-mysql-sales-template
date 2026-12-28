<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/search.php';
require_once '/var/www/src/includes/frontend/product_card.php';

// Các khoảng giá để lọc: [tên hiển thị, giá từ, giá đến (không tính mức này)]
const PRICE_RANGES = [
    'under-1'  => ['Dưới 1 triệu', 0, 1_000_000],
    '1-to-5'   => ['Từ 1 đến dưới 5 triệu', 1_000_000, 5_000_000],
    '5-to-10'  => ['Từ 5 đến dưới 10 triệu', 5_000_000, 10_000_000],
    '10-to-20' => ['Từ 10 đến dưới 20 triệu', 10_000_000, 20_000_000],
    'from-20'  => ['Từ 20 triệu trở lên', 20_000_000, null]
];

// Các cách sắp xếp: [tên hiển thị, mệnh đề ORDER BY], cách đầu tiên là mặc định
const SORT_OPTIONS = [
    'newest'     => ['Mới nhất', 'p.ProductID DESC'],
    'price-asc'  => ['Giá thấp đến cao', 'p.Price ASC, p.ProductID DESC'],
    'price-desc' => ['Giá cao đến thấp', 'p.Price DESC, p.ProductID DESC']
];

// 1. Lấy danh sách danh mục cho bộ lọc
$sqlCategories = "
    SELECT
        CategoryID,
        CategoryName
    FROM categories
    ORDER BY CategoryName
";

$categoryResult = $conn->query($sqlCategories);
$categories = [];
while ($category = $categoryResult->fetch_assoc()) {
    $categories[] = $category;
}
$categoryResult->free();

// 2. Nhận điều kiện tìm kiếm từ URL (GET)
$categoryID = isset($_GET['category'])
    ? (int) $_GET['category']
    : 0;

$keyword = isset($_GET['keyword']) && is_string($_GET['keyword'])
    ? trim($_GET['keyword'])
    : '';

// Giá trị lạ trên URL được coi như không chọn
$priceRange = $_GET['price'] ?? '';
if (!is_string($priceRange) || !isset(PRICE_RANGES[$priceRange])) {
    $priceRange = '';
}

$sort = $_GET['sort'] ?? '';
if (!is_string($sort) || !isset(SORT_OPTIONS[$sort])) {
    $sort = array_key_first(SORT_OPTIONS);
}

// 3. Cấu hình phân trang
$itemsPerPage = 6;
$page = isset($_GET['page'])
    ? (int) $_GET['page']
    : 1;

if ($page < 1) {
    $page = 1;
}

// 4. Ghép điều kiện lọc và đếm tổng số sản phẩm phù hợp (COUNT(*))
$conditions = 'p.CategoryID = c.CategoryID AND p.IsActive = 1';
$paramTypes = '';
$params = [];

if ($categoryID > 0) {
    $conditions .= ' AND p.CategoryID = ?';
    $paramTypes .= 'i';
    $params[] = $categoryID;
}

if ($keyword !== '') {
    $conditions .= ' AND (p.ProductName LIKE ? COLLATE ' . SEARCH_COLLATION . ' OR p.ProductCode LIKE ?)';
    $paramTypes .= 'ss';
    array_push($params, like_pattern($keyword), like_pattern($keyword));
}

if ($priceRange !== '') {
    [, $minPrice, $maxPrice] = PRICE_RANGES[$priceRange];
    $conditions .= ' AND p.Price >= ?';
    $paramTypes .= 'i';
    $params[] = $minPrice;

    if ($maxPrice !== null) {
        $conditions .= ' AND p.Price < ?';
        $paramTypes .= 'i';
        $params[] = $maxPrice;
    }
}

$stmtCount = $conn->prepare("
    SELECT COUNT(*)
    FROM products p, categories c
    WHERE $conditions
");

if ($params) {
    $stmtCount->bind_param($paramTypes, ...$params);
}

$stmtCount->execute();
$totalProducts = (int) $stmtCount->get_result()->fetch_column();
$stmtCount->close();

// 5. Tính tổng số trang và vị trí bắt đầu (OFFSET)
$totalPages = (int) ceil(
    $totalProducts / $itemsPerPage
);

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $itemsPerPage;

// 6. Xây dựng truy vấn lấy sản phẩm động với LIMIT và OFFSET
$sql = "
    SELECT
        p.ProductID,
        p.ProductCode,
        p.ProductName,
        p.Price,
        p.StockQuantity,
        c.CategoryName,
        (
            SELECT pi.ImageFile
            FROM product_images pi
            WHERE pi.ProductID = p.ProductID
              AND pi.IsPrimary = 1
            LIMIT 1
        ) AS ImageFile
    FROM
        products p,
        categories c
    WHERE
        $conditions
    ORDER BY
        " . SORT_OPTIONS[$sort][1] . "
    LIMIT ?
    OFFSET ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param($paramTypes . 'ii', ...[...$params, $itemsPerPage, $offset]);
$stmt->execute();
$result = $stmt->get_result();

// Đường dẫn tới một trang kết quả, giữ nguyên các điều kiện đang chọn
$pageUrl = fn (int $pageNumber): string => '/products.php?' . http_build_query([
    'keyword' => $keyword,
    'category' => $categoryID,
    'price' => $priceRange,
    'sort' => $sort,
    'page' => $pageNumber
]);

$pageTitle = 'Sản phẩm';
require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container py-5">
    <div class="mb-4">
        <h1>Sản phẩm</h1>
        <p class="text-muted">
            Khám phá các sản phẩm hiện có tại cửa hàng.
        </p>
    </div>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <!-- Form tìm kiếm, lọc và sắp xếp -->
    <form
        method="get"
        action="/products.php"
        class="row g-3 mb-4"
    >
        <div class="col-md-6 col-lg-3">
            <label for="keyword" class="form-label">
                Tìm sản phẩm
            </label>
            <input
                type="text"
                name="keyword"
                id="keyword"
                class="form-control"
                value="<?= htmlspecialchars($keyword) ?>"
                placeholder="Nhập tên hoặc mã sản phẩm"
            >
        </div>

        <div class="col-md-6 col-lg-3">
            <label for="category" class="form-label">
                Danh mục
            </label>
            <select
                name="category"
                id="category"
                class="form-select"
            >
                <option value="0">
                    Tất cả danh mục
                </option>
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

        <div class="col-md-6 col-lg-3">
            <label for="price" class="form-label">
                Khoảng giá
            </label>
            <select name="price" id="price" class="form-select">
                <option value="">Tất cả mức giá</option>
                <?php foreach (PRICE_RANGES as $rangeKey => [$rangeLabel]): ?>
                    <option value="<?= $rangeKey ?>" <?= $priceRange === $rangeKey ? 'selected' : '' ?>>
                        <?= $rangeLabel ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6 col-lg-3">
            <label for="sort" class="form-label">
                Sắp xếp
            </label>
            <select name="sort" id="sort" class="form-select">
                <?php foreach (SORT_OPTIONS as $sortKey => [$sortLabel]): ?>
                    <option value="<?= $sortKey ?>" <?= $sort === $sortKey ? 'selected' : '' ?>>
                        <?= $sortLabel ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-12">
            <button
                type="submit"
                class="btn btn-primary"
            >
                Tìm kiếm
            </button>
            <a
                href="/products.php"
                class="btn btn-outline-secondary"
            >
                Xóa bộ lọc
            </a>
        </div>
    </form>

    <!-- Hiển thị tổng số kết quả -->
    <p class="text-muted">
        Tìm thấy <strong><?= $totalProducts ?></strong> sản phẩm.
    </p>

    <!-- Danh sách sản phẩm -->
    <?php if ($result->num_rows > 0): ?>
        <div class="row g-4">
            <?php while ($product = $result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <?php render_product_card($product); ?>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Phân trang -->
        <?php if ($totalPages > 1): ?>
            <nav class="mt-5" aria-label="Phân trang sản phẩm">
                <ul class="pagination justify-content-center flex-wrap">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a
                            class="page-link"
                            href="<?= htmlspecialchars($pageUrl(max(1, $page - 1))) ?>"
                        >
                            &laquo; Trước
                        </a>
                    </li>

                    <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                        <li class="page-item <?= $pageNumber === $page ? 'active' : '' ?>">
                            <a
                                class="page-link"
                                href="<?= htmlspecialchars($pageUrl($pageNumber)) ?>"
                            >
                                <?= $pageNumber ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a
                            class="page-link"
                            href="<?= htmlspecialchars($pageUrl(min($totalPages, $page + 1))) ?>"
                        >
                            Sau &raquo;
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

    <?php else: ?>
        <div class="alert alert-info">
            Hiện chưa có sản phẩm nào để hiển thị.
        </div>
    <?php endif; ?>
</main>

<?php
$result->free();
$stmt->close();
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
