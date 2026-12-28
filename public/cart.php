<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/cart.php';
require_once '/var/www/src/includes/format.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nút "Tiến hành đặt hàng" cũng lưu số lượng đang nhập trước khi chuyển trang
    if (isset($_POST['update_cart']) || isset($_POST['checkout'])) {
        $quantities = $_POST['quantities'] ?? [];
        if (!is_array($quantities)) {
            $quantities = [];
        }
        $hasInvalidQuantity = false;

        foreach ($quantities as $productID => $quantity) {
            $productID = (int) $productID;
            $quantity = (int) $quantity;

            if (!isset($_SESSION['cart'][$productID])) {
                continue;
            }

            // Ô để trống hoặc nhỏ hơn 1: giữ số lượng cũ, chỉ nút "Xóa" mới bỏ sản phẩm
            if ($quantity <= 0) {
                $hasInvalidQuantity = true;
                continue;
            }

            // Trang giỏ hàng bên dưới sẽ so với tồn kho và báo cho khách nếu phải giảm
            $_SESSION['cart'][$productID] = $quantity;
        }

        if ($hasInvalidQuantity) {
            $_SESSION['flash_cart'] = [
                'type' => 'warning',
                'text' => 'Số lượng phải từ 1 trở lên nên số lượng cũ được giữ nguyên.'
                    . ' Nếu muốn bỏ sản phẩm, hãy bấm "Xóa".',
            ];
            header('Location: /cart.php');
            exit;
        }

        header('Location: ' . (isset($_POST['checkout']) ? '/checkout.php' : '/cart.php'));
        exit;
    }

    if (isset($_POST['add_to_cart'])) {
        $productID = (int) ($_POST['product_id'] ?? 0);
        $quantity = max(1, (int) ($_POST['quantity'] ?? 1));
        $cartMessage = [
            'type' => 'warning',
            'text' => 'Sản phẩm không tồn tại hoặc đã ngừng bán.'
        ];

        if ($productID > 0) {
            $sqlStock = "
                SELECT ProductName, StockQuantity
                FROM products
                WHERE ProductID = ?
                  AND IsActive = 1
            ";
            $stmtStock = $conn->prepare($sqlStock);
            $stmtStock->bind_param('i', $productID);
            $stmtStock->execute();
            $stockResult = $stmtStock->get_result();
            $stockRow = $stockResult->fetch_assoc();
            $stockResult->free();
            $stmtStock->close();

            if ($stockRow) {
                $cartMessage = add_to_cart(
                    $productID,
                    $stockRow['ProductName'],
                    $quantity,
                    (int) $stockRow['StockQuantity']
                );
            }
        }

        // assets/js/add-to-cart.js gửi ngầm và tự hiện thông báo, không chuyển trang
        if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($cartMessage + ['count' => array_sum($_SESSION['cart'] ?? [])]);
            exit;
        }

        $_SESSION['flash_cart'] = $cartMessage;
        header('Location: /cart.php');
        exit;
    }

    if (isset($_POST['remove_product'])) {
        $productID = (int) $_POST['remove_product'];
        if ($productID > 0) {
            unset($_SESSION['cart'][$productID]);
        }
        header('Location: /cart.php');
        exit;
    }
}

// Thông báo của lần thêm vào giỏ trước đó, chỉ hiện một lần
$cartMessage = $_SESSION['flash_cart'] ?? null;
unset($_SESSION['flash_cart']);

$cart = $_SESSION['cart'] ?? [];
$cartItems = [];
$removedProducts = [];
$stockWarnings = [];
$totalAmount = 0;

if (!empty($cart)) {
    foreach ($cart as $productID => $quantity) {
        $sql = "
            SELECT
                p.ProductID,
                p.ProductCode,
                p.ProductName,
                p.Price,
                p.StockQuantity,
                p.IsActive,
                (
                    SELECT pi.ImageFile
                    FROM product_images pi
                    WHERE pi.ProductID = p.ProductID
                      AND pi.IsPrimary = 1
                    LIMIT 1
                ) AS ImageFile
            FROM products p
            WHERE
                p.ProductID = ?
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $productID);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $result->free();
        $stmt->close();

        // Sản phẩm đã ngừng bán hoặc bị xóa: bỏ khỏi giỏ và báo cho khách biết
        if (!$product || (int) $product['IsActive'] !== 1) {
            unset($_SESSION['cart'][$productID]);
            $removedProducts[] = $product['ProductName'] ?? 'Sản phẩm không còn tồn tại';
        } elseif ((int) $product['StockQuantity'] <= 0) {
            unset($_SESSION['cart'][$productID]);
            $stockWarnings[] = "\"{$product['ProductName']}\" đã hết hàng nên được bỏ khỏi giỏ hàng.";
        } else {
            $quantity = (int) $quantity;
            $stockQuantity = (int) $product['StockQuantity'];

            // Tồn kho đã giảm từ lúc thêm vào giỏ: hạ số lượng và báo cho khách biết
            if ($quantity > $stockQuantity) {
                $stockWarnings[] = "\"{$product['ProductName']}\" chỉ còn $stockQuantity trong kho"
                    . " nên số lượng được giảm từ $quantity xuống $stockQuantity.";
                $quantity = $stockQuantity;
                $_SESSION['cart'][$productID] = $quantity;
            }

            $subtotal = (float) $product['Price'] * $quantity;
            $product['Quantity'] = $quantity;
            $product['Subtotal'] = $subtotal;
            $cartItems[] = $product;
            $totalAmount += $subtotal;
        }
    }
}

$pageTitle = 'Giỏ hàng';
require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container py-5">
    <div class="mb-4">
        <h1>Giỏ hàng</h1>
        <p class="text-muted">
            Các sản phẩm bạn đã chọn.
        </p>
    </div>

    <?php if ($cartMessage !== null): ?>
        <div class="alert alert-<?= $cartMessage['type'] ?>">
            <?= htmlspecialchars($cartMessage['text']) ?>
        </div>
    <?php endif; ?>

    <?php foreach ($stockWarnings as $stockWarning): ?>
        <div class="alert alert-warning">
            <?= htmlspecialchars($stockWarning) ?>
        </div>
    <?php endforeach; ?>

    <?php if (!empty($removedProducts)): ?>
        <div class="alert alert-warning">
            Các sản phẩm sau đã ngừng bán nên được bỏ khỏi giỏ hàng:
            <strong><?= htmlspecialchars(implode(', ', $removedProducts)) ?></strong>.
        </div>
    <?php endif; ?>

    <?php if (empty($cartItems)): ?>
        <div class="alert alert-info">
            Giỏ hàng của bạn đang trống.
        </div>
        <a href="/products.php" class="btn btn-primary">
            Tiếp tục mua hàng
        </a>
    <?php else: ?>
        <form method="post" action="/cart.php" id="cart-form">
            <?= csrf_field() ?>
            <!--
                Nút submit mặc định: khi nhấn Enter trong ô số lượng, trình duyệt dùng nút submit
                đầu tiên của form. Nếu không có nút này, Enter sẽ kích hoạt nút "Xóa" đầu tiên.
            -->
            <button type="submit" name="update_cart" tabindex="-1" aria-hidden="true"
                    style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">
                Cập nhật giỏ hàng
            </button>
            <div class="table-responsive">
                <table class="table align-middle cart-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-center">Số lượng</th>
                            <th class="text-end">Thành tiền</th>
                            <th class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if (!empty($item['ImageFile'])): ?>
                                            <img
                                                src="/uploads/products/<?= htmlspecialchars($item['ImageFile']) ?>"
                                                alt="<?= htmlspecialchars($item['ProductName']) ?>"
                                                style="width: 80px; height: 80px; object-fit: contain;"
                                            >
                                        <?php endif; ?>
                                        <div>
                                            <strong>
                                                <?= htmlspecialchars($item['ProductName']) ?>
                                            </strong>
                                            <div class="text-muted small">
                                                <?= htmlspecialchars($item['ProductCode']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end" data-label="Đơn giá">
                                    <?= format_price($item['Price']) ?>
                                </td>
                                <td class="text-center" data-label="Số lượng">
                                    <input
                                        type="number"
                                        name="quantities[<?= (int) $item['ProductID'] ?>]"
                                        value="<?= (int) $item['Quantity'] ?>"
                                        min="1"
                                        max="<?= (int) $item['StockQuantity'] ?>"
                                        required
                                        aria-label="Số lượng <?= htmlspecialchars($item['ProductName']) ?>"
                                        class="form-control mx-auto"
                                        style="width: 90px;"
                                    >
                                </td>
                                <td class="text-end fw-bold" data-label="Thành tiền">
                                    <?= format_price($item['Subtotal']) ?>
                                </td>
                                <td class="text-center">
                                    <button
                                        type="submit"
                                        name="remove_product"
                                        value="<?= (int) $item['ProductID'] ?>"
                                        aria-label="Xóa <?= htmlspecialchars($item['ProductName']) ?>"
                                        class="btn btn-sm btn-outline-danger"
                                        formnovalidate
                                    >
                                        Xóa
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">
                                Tổng cộng
                            </th>
                            <th class="text-end fs-5">
                                <?= format_price($totalAmount) ?>
                            </th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button
                    type="submit"
                    name="update_cart"
                    class="btn btn-primary"
                >
                    Cập nhật giỏ hàng
                </button>
            </div>
        </form>

        <div class="d-flex justify-content-between align-items-center mt-4">
            <a href="/products.php" class="btn btn-outline-secondary">
                Tiếp tục mua hàng
            </a>
            <button type="submit" form="cart-form" name="checkout" class="btn btn-success">
                Tiến hành đặt hàng
            </button>
        </div>
    <?php endif; ?>
</main>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
