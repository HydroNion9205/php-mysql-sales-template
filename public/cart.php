<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/cart.php';
require_once '/var/www/src/includes/format.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // assets/js/cart-page.js gửi ngầm mỗi khi khách đổi số lượng ở trang giỏ hàng
    if (isset($_POST['update_quantity'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(update_cart_quantity(
            $conn,
            (int) $_POST['update_quantity'],
            (int) ($_POST['quantity'] ?? 0)
        ));
        exit;
    }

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
        if (isset($_SESSION['cart'][$productID])) {
            unset($_SESSION['cart'][$productID]);

            $stmtName = $conn->prepare('SELECT ProductName FROM products WHERE ProductID = ?');
            $stmtName->bind_param('i', $productID);
            $stmtName->execute();
            $removedName = $stmtName->get_result()->fetch_column();
            $stmtName->close();

            $_SESSION['flash_cart'] = [
                'type' => 'success',
                'text' => $removedName
                    ? "Đã xóa \"$removedName\" khỏi giỏ hàng."
                    : 'Đã xóa sản phẩm khỏi giỏ hàng.',
            ];
        }
        header('Location: /cart.php');
        exit;
    }
}

// Thông báo của lần thêm, đổi số lượng hoặc xóa trước đó, chỉ hiện một lần
$cartMessage = $_SESSION['flash_cart'] ?? null;
unset($_SESSION['flash_cart']);

['items' => $cartItems, 'total' => $totalAmount, 'notices' => $cartNotices] = load_cart($conn);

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
        <div class="alert alert-<?= $cartMessage['type'] ?>" role="status">
            <?= htmlspecialchars($cartMessage['text']) ?>
        </div>
    <?php endif; ?>

    <?php foreach ($cartNotices as $cartNotice): ?>
        <div class="alert alert-warning" role="status">
            <?= htmlspecialchars($cartNotice) ?>
        </div>
    <?php endforeach; ?>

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
                            <tr data-product-id="<?= (int) $item['ProductID'] ?>">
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
                                    <div class="input-group cart-quantity">
                                        <button
                                            type="button"
                                            class="btn btn-outline-secondary cart-step"
                                            data-step="-1"
                                            aria-label="Giảm số lượng <?= htmlspecialchars($item['ProductName']) ?>"
                                        ><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                                        <input
                                            type="number"
                                            name="quantities[<?= (int) $item['ProductID'] ?>]"
                                            value="<?= (int) $item['Quantity'] ?>"
                                            min="1"
                                            max="<?= (int) $item['StockQuantity'] ?>"
                                            required
                                            autocomplete="off"
                                            aria-label="Số lượng <?= htmlspecialchars($item['ProductName']) ?>"
                                            class="form-control text-center"
                                        >
                                        <button
                                            type="button"
                                            class="btn btn-outline-secondary cart-step"
                                            data-step="1"
                                            aria-label="Tăng số lượng <?= htmlspecialchars($item['ProductName']) ?>"
                                        ><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                                    </div>
                                </td>
                                <td class="text-end fw-bold cart-subtotal" data-label="Thành tiền">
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
                            <th class="text-end fs-5" id="cart-total" aria-live="polite">
                                <?= format_price($totalAmount) ?>
                            </th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <!-- Giá tự cập nhật bằng JavaScript, nút này chỉ hiện khi trình duyệt tắt JavaScript -->
            <noscript>
                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" name="update_cart" class="btn btn-primary">
                        Cập nhật giỏ hàng
                    </button>
                </div>
            </noscript>
        </form>

        <div class="d-flex justify-content-between align-items-center mt-4">
            <a href="/products.php" class="btn btn-outline-secondary">
                Tiếp tục mua hàng
            </a>
            <button type="submit" form="cart-form" name="checkout" class="btn btn-success">
                Tiến hành đặt hàng
            </button>
        </div>
        <script src="<?= asset_url('/assets/js/cart-page.js') ?>" defer></script>
    <?php endif; ?>
</main>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
