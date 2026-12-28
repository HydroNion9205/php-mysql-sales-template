<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/cart.php';
require_once '/var/www/src/includes/format.php';

$productID = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($productID <= 0) {
    $_SESSION['flash_error'] = 'Sản phẩm không tồn tại hoặc đã ngừng bán.';
    header('Location: /products.php');
    exit;
}

$sql = "
    SELECT
        p.ProductID,
        p.ProductCode,
        p.ProductName,
        p.Description,
        p.Unit,
        p.Price,
        p.StockQuantity,
        c.CategoryName,
        s.SupplierName
    FROM
        products p,
        categories c,
        suppliers s
    WHERE
        p.CategoryID = c.CategoryID
        AND p.SupplierID = s.SupplierID
        AND p.ProductID = ?
        AND p.IsActive = 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $productID);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$result->free();
$stmt->close();

if (!$product) {
    $_SESSION['flash_error'] = 'Sản phẩm không tồn tại hoặc đã ngừng bán.';
    header('Location: /products.php');
    exit;
}

// Thông báo của lần thêm vào giỏ trước đó, chỉ hiện một lần
$cartMessage = $_SESSION['flash_cart'] ?? null;
unset($_SESSION['flash_cart']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $quantity = isset($_POST['quantity'])
        ? (int) $_POST['quantity']
        : 1;

    if ($quantity < 1) {
        $quantity = 1;
    }

    $stockQuantity = (int) $product['StockQuantity'];

    // Khi hết hàng, trang đã có sẵn thông báo nên không cần báo thêm
    if ($stockQuantity > 0) {
        $_SESSION['flash_cart'] = add_to_cart(
            $productID,
            $product['ProductName'],
            $quantity,
            $stockQuantity
        );
    }

    // Chuyển hướng sau POST để tải lại trang (F5) không thêm sản phẩm lần nữa
    header('Location: /product-detail.php?id=' . $productID);
    exit;
}

$sqlImages = "
    SELECT
        ProductImageID,
        ProductImageID AS ImageID,
        ImageFile,
        IsPrimary
    FROM
        product_images
    WHERE
        ProductID = ?
    ORDER BY
        IsPrimary DESC,
        ImageID ASC
";

$stmtImages = $conn->prepare($sqlImages);
$stmtImages->bind_param('i', $productID);
$stmtImages->execute();
$imageResult = $stmtImages->get_result();

$images = [];
while ($image = $imageResult->fetch_assoc()) {
    $images[] = $image;
}
$imageResult->free();
$stmtImages->close();

$pageTitle = $product['ProductName'];
require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container py-5">
    <div class="mb-4">
        <a href="/products.php" class="text-decoration-none">
            &larr; Quay lại danh sách sản phẩm
        </a>
    </div>

    <div class="row gy-5 gx-lg-5">
        <div class="col-lg-6">
            <?php if (!empty($images)): ?>
                <div
                    class="bg-light d-flex align-items-center justify-content-center p-3 mb-3"
                    style="height: 420px;"
                >
                    <img
                        id="main-image"
                        src="/uploads/products/<?= htmlspecialchars($images[0]['ImageFile']) ?>"
                        alt="<?= htmlspecialchars($product['ProductName']) ?>"
                        style="width: 100%; height: 100%; object-fit: contain;"
                    >
                </div>

                <?php if (count($images) > 1): ?>
                    <!-- Bấm ảnh nhỏ để xem lớn ở khung trên. Khi tắt JavaScript, liên kết mở thẳng file ảnh -->
                    <div class="row g-2">
                        <?php foreach ($images as $index => $image): ?>
                            <div class="col-4">
                                <a
                                    href="/uploads/products/<?= htmlspecialchars($image['ImageFile']) ?>"
                                    class="product-thumb"
                                    <?= $index === 0 ? 'aria-current="true"' : '' ?>
                                >
                                    <img
                                        src="/uploads/products/<?= htmlspecialchars($image['ImageFile']) ?>"
                                        alt="Xem ảnh <?= $index + 1 ?> của <?= htmlspecialchars($product['ProductName']) ?>"
                                    >
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div
                    class="bg-light d-flex align-items-center justify-content-center text-muted"
                    style="height: 420px;"
                >
                    Chưa có hình ảnh
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-6">
            <p class="text-muted mb-2">
                <?= htmlspecialchars($product['CategoryName']) ?>
            </p>

            <h1 class="mb-3">
                <?= htmlspecialchars($product['ProductName']) ?>
            </h1>

            <p class="text-muted">
                Mã sản phẩm: <?= htmlspecialchars($product['ProductCode']) ?>
            </p>

            <p class="fs-3 fw-bold">
                <?= format_price($product['Price']) ?>
            </p>

            <hr>

            <dl class="row">
                <dt class="col-sm-4">Danh mục</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($product['CategoryName']) ?></dd>

                <dt class="col-sm-4">Nhà cung cấp</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($product['SupplierName']) ?></dd>

                <dt class="col-sm-4">Đơn vị tính</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($product['Unit'] ?? '') ?></dd>

                <dt class="col-sm-4">Tồn kho</dt>
                <dd class="col-sm-8"><?= (int) $product['StockQuantity'] ?></dd>
            </dl>

            <?php if ($cartMessage !== null): ?>
                <div class="alert alert-<?= $cartMessage['type'] ?>">
                    <?= htmlspecialchars($cartMessage['text']) ?>
                </div>
            <?php endif; ?>

            <?php if ((int) $product['StockQuantity'] > 0): ?>
                <form method="post" class="mb-4">
                    <?= csrf_field() ?>
                    <div class="row g-3 align-items-end">
                        <div class="col-auto">
                            <label for="quantity" class="form-label">
                                Số lượng
                            </label>
                            <input
                                type="number"
                                name="quantity"
                                id="quantity"
                                class="form-control"
                                value="1"
                                min="1"
                                max="<?= (int) $product['StockQuantity'] ?>"
                                style="width: 100px;"
                            >
                        </div>
                        <div class="col-auto">
                            <button
                                type="submit"
                                name="add_to_cart"
                                class="btn btn-primary"
                            >
                                Thêm vào giỏ hàng
                            </button>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-warning">
                    Sản phẩm hiện đã hết hàng.
                </div>
            <?php endif; ?>

            <?php if (!empty($product['Description'])): ?>
                <hr>
                <h5>Mô tả sản phẩm</h5>
                <p>
                    <?= nl2br(htmlspecialchars($product['Description'])) ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
const mainImage = document.getElementById('main-image');
const thumbs = document.querySelectorAll('.product-thumb');

thumbs.forEach((thumb) => {
    thumb.addEventListener('click', (event) => {
        // Giữ thao tác mở ảnh ở thẻ mới bằng Ctrl, Shift hoặc phím Command
        if (event.ctrlKey || event.shiftKey || event.metaKey) {
            return;
        }

        event.preventDefault();
        mainImage.src = thumb.href;
        thumbs.forEach((other) => other.removeAttribute('aria-current'));
        thumb.setAttribute('aria-current', 'true');
    });
});
</script>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
