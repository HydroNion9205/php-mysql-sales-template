<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/validation.php';
require_once '/var/www/src/includes/format.php';
require_once '/var/www/src/includes/order.php';
require_once '/var/www/src/includes/login_redirect.php';

$pageTitle = 'Đặt hàng';
$cart = $_SESSION['cart'] ?? [];

// Bấm đặt hàng hai lần: lần gửi sau mở lại đơn vừa tạo thay vì giỏ hàng trống
$submittedToken = $_POST['checkout_token'] ?? '';
if (is_string($submittedToken) && isset($_SESSION['placed_orders'][$submittedToken])) {
    header('Location: /order-success.php?id=' . $_SESSION['placed_orders'][$submittedToken]);
    exit;
}

if (empty($cart)) {
    header('Location: /cart.php');
    exit;
}

// Mã của lần đặt hàng này, được đổi sau khi tạo đơn thành công
$_SESSION['checkout_token'] ??= bin2hex(random_bytes(16));

function getCartItems($conn, $cart)
{
    $items = [];
    $total = 0;
    $sql = "
        SELECT
            p.ProductID,
            p.ProductCode,
            p.ProductName,
            p.Price,
            p.StockQuantity,
            (
                SELECT pi.ImageFile
                FROM product_images pi
                WHERE pi.ProductID = p.ProductID
                  AND pi.IsPrimary = 1
                LIMIT 1
            ) AS ImageFile
        FROM products p
        WHERE p.ProductID = ?
          AND p.IsActive = 1
    ";
    $stmt = $conn->prepare($sql);

    foreach ($cart as $productID => $quantity) {
        $productID = (int) $productID;
        $quantity = (int) $quantity;
        if ($productID <= 0 || $quantity <= 0) {
            continue;
        }

        $stmt->bind_param('i', $productID);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $result->free();

        if (!$product) {
            continue;
        }

        $product['Quantity'] = $quantity;
        $product['Subtotal'] = (float) $product['Price'] * $quantity;
        $total += $product['Subtotal'];
        $items[] = $product;
    }
    $stmt->close();

    return [
        'items' => $items,
        'total' => $total
    ];
}

$cartData = getCartItems($conn, $cart);
$cartItems = $cartData['items'];
$total = $cartData['total'];

// Có sản phẩm đã ngừng bán: quay về giỏ hàng để bỏ sản phẩm đó và báo cho khách
if (count($cartItems) < count($cart)) {
    header('Location: /cart.php');
    exit;
}

// Tồn kho không còn đủ: quay về giỏ hàng để điều chỉnh số lượng và báo cho khách
foreach ($cartItems as $item) {
    if ($item['Quantity'] > (int) $item['StockQuantity']) {
        header('Location: /cart.php');
        exit;
    }
}

$isLoggedIn = isset($_SESSION['customer_id']);
$customerID = null;
$customerName = '';
$email = '';
$phone = '';
$address = '';
$errorMessage = '';

if ($isLoggedIn) {
    $customerID = (int) $_SESSION['customer_id'];
    $sqlCustomerAccount = "
        SELECT
            CustomerID,
            CustomerName,
            Email,
            Phone,
            Address
        FROM customers
        WHERE CustomerID = ?
          AND Email IS NOT NULL
    ";
    $stmtCustomerAccount = $conn->prepare($sqlCustomerAccount);
    $stmtCustomerAccount->bind_param('i', $customerID);
    $stmtCustomerAccount->execute();
    $customerResult = $stmtCustomerAccount->get_result();
    $customer = $customerResult->fetch_assoc();
    $customerResult->free();
    $stmtCustomerAccount->close();

    if (!$customer) {
        unset(
            $_SESSION['customer_id'],
            $_SESSION['customer_name']
        );
        header('Location: ' . with_next('/login.php', '/checkout.php'));
        exit;
    }

    $customerName = $customer['CustomerName'];
    $email = $customer['Email'] ?? '';
    $phone = $customer['Phone'] ?? '';
    $address = $customer['Address'] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    if ($isLoggedIn) {
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($phone === '' || $address === '') {
            $errorMessage = 'Vui lòng nhập đầy đủ thông tin khách hàng.';
        }
    } else {
        $customerName = trim($_POST['customer_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($customerName === '' || $phone === '' || $address === '') {
            $errorMessage = 'Vui lòng nhập đầy đủ thông tin khách hàng.';
        }
    }

    if ($errorMessage === '') {
        if (mb_strlen($customerName) > 100) {
            $errorMessage = 'Họ và tên tối đa 100 ký tự.';
        } elseif (mb_strlen($address) > 200) {
            $errorMessage = 'Địa chỉ tối đa 200 ký tự.';
        }
    }

    if ($errorMessage === '') {
        $normalizedPhone = normalize_phone($phone);

        if ($normalizedPhone === null) {
            $errorMessage = PHONE_ERROR_MESSAGE;
        } else {
            $phone = $normalizedPhone;
        }
    }

    if ($errorMessage === '') {
        try {
            $conn->begin_transaction();

            $orderItems = [];
            $orderTotal = 0;

            $sqlProduct = "
                SELECT
                    ProductID,
                    ProductName,
                    Price,
                    StockQuantity
                FROM products
                WHERE ProductID = ?
                  AND IsActive = 1
                FOR UPDATE
            ";
            $stmtProduct = $conn->prepare($sqlProduct);

            foreach ($cart as $productID => $quantity) {
                $productID = (int) $productID;
                $quantity = (int) $quantity;

                if ($productID <= 0 || $quantity <= 0) {
                    throw new Exception('Dữ liệu giỏ hàng không hợp lệ.');
                }

                $stmtProduct->bind_param('i', $productID);
                $stmtProduct->execute();
                $productResult = $stmtProduct->get_result();
                $product = $productResult->fetch_assoc();
                $productResult->free();

                if (!$product) {
                    throw new Exception('Có sản phẩm không còn khả dụng.');
                }

                if ($quantity > (int) $product['StockQuantity']) {
                    throw new Exception(
                        'Sản phẩm "' . $product['ProductName'] . '" không đủ số lượng tồn kho.'
                    );
                }

                $unitPrice = (float) $product['Price'];
                $subtotal = $unitPrice * $quantity;
                $orderTotal += $subtotal;

                $orderItems[] = [
                    'ProductID' => $productID,
                    'Quantity' => $quantity,
                    'UnitPrice' => $unitPrice
                ];
            }
            $stmtProduct->close();

            // Chỉ đặt hàng khi tổng tiền đúng bằng số khách đã thấy trên trang
            if (($_POST['expected_total'] ?? '') !== number_format($orderTotal, 2, '.', '')) {
                throw new Exception(
                    'Giá hoặc sản phẩm trong giỏ vừa thay đổi nên đơn hàng chưa được đặt.'
                    . ' Tổng tiền mới là ' . format_price($orderTotal) . '.'
                    . ' Vui lòng kiểm tra lại rồi bấm "Xác nhận đặt hàng".'
                );
            }

            /*
             * 2. Xác định khách hàng.
             */
            if ($isLoggedIn) {
                $sqlAccount = "
                    SELECT CustomerID
                    FROM customers
                    WHERE CustomerID = ?
                      AND Email IS NOT NULL
                    FOR UPDATE
                ";
                $stmtAccount = $conn->prepare($sqlAccount);
                $stmtAccount->bind_param('i', $customerID);
                $stmtAccount->execute();
                $accountResult = $stmtAccount->get_result();
                $account = $accountResult->fetch_assoc();
                $accountResult->free();
                $stmtAccount->close();

                if (!$account) {
                    throw new Exception('Tài khoản khách hàng không còn hợp lệ.');
                }

                $sqlUpdateCustomer = "
                    UPDATE customers
                    SET Phone = ?, Address = ?
                    WHERE CustomerID = ?
                ";
                $stmtUpdateCustomer = $conn->prepare($sqlUpdateCustomer);
                $stmtUpdateCustomer->bind_param(
                    'ssi',
                    $phone,
                    $address,
                    $customerID
                );
                $stmtUpdateCustomer->execute();
                $stmtUpdateCustomer->close();
            } else {
                $sqlCustomer = "
                    INSERT INTO customers
                        (CustomerName, Address, Phone)
                    VALUES (?, ?, ?)
                ";
                $stmtCustomer = $conn->prepare($sqlCustomer);
                $stmtCustomer->bind_param(
                    'sss',
                    $customerName,
                    $address,
                    $phone
                );
                $stmtCustomer->execute();
                $customerID = $conn->insert_id;
                $stmtCustomer->close();
            }

            // Lưu nơi giao hàng vào đơn để đơn sau không làm đổi địa chỉ đơn trước
            $status = 'Pending';
            $sqlOrder = "
                INSERT INTO orders
                    (TotalAmount, Status, ShippingPhone, ShippingAddress, CustomerID)
                VALUES (?, ?, ?, ?, ?)
            ";
            $stmtOrder = $conn->prepare($sqlOrder);
            $stmtOrder->bind_param(
                'dsssi',
                $orderTotal,
                $status,
                $phone,
                $address,
                $customerID
            );
            $stmtOrder->execute();
            $orderID = $conn->insert_id;
            $stmtOrder->close();

            $sqlDetail = "
                INSERT INTO orderdetail
                    (Quantity, UnitPrice, OrderID, ProductID)
                VALUES (?, ?, ?, ?)
            ";
            $stmtDetail = $conn->prepare($sqlDetail);

            $sqlStock = "
                UPDATE products
                SET StockQuantity = StockQuantity - ?
                WHERE ProductID = ?
            ";
            $stmtStock = $conn->prepare($sqlStock);

            foreach ($orderItems as $item) {
                $quantity = $item['Quantity'];
                $unitPrice = $item['UnitPrice'];
                $productID = $item['ProductID'];

                $stmtDetail->bind_param(
                    'idii',
                    $quantity,
                    $unitPrice,
                    $orderID,
                    $productID
                );
                $stmtDetail->execute();

                $stmtStock->bind_param(
                    'ii',
                    $quantity,
                    $productID
                );
                $stmtStock->execute();
            }
            $stmtDetail->close();
            $stmtStock->close();

            $conn->commit();

            $_SESSION['cart'] = [];
            // Ghi nhớ các đơn vừa đặt trong phiên để chỉ người đặt mới xem được trang xác nhận
            $_SESSION['placed_orders'][$_SESSION['checkout_token']] = (int) $orderID;
            unset($_SESSION['checkout_token']);

            header('Location: /order-success.php?id=' . $orderID);
            exit;
        } catch (Throwable $e) {
            $conn->rollback();

            // Không hiện lỗi SQL cho khách, chỉ ghi vào log máy chủ
            if ($e instanceof mysqli_sql_exception) {
                error_log('Checkout failed: ' . $e->getMessage());
                $errorMessage = 'Không thể đặt hàng lúc này. Vui lòng thử lại sau.';
            } else {
                $errorMessage = $e->getMessage();
            }
        }
    }
}

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<div class="container py-4">
    <h1 class="h3 mb-4">Đặt hàng</h1>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>

    <?php if (!$isLoggedIn): ?>
        <div class="alert alert-info">
            Bạn đã có tài khoản?
            <a href="<?= with_next('/login.php', '/checkout.php') ?>" class="alert-link">Đăng nhập</a>
            để tự điền thông tin và xem lại đơn hàng sau này. Bạn cũng có thể đặt hàng ngay
            mà không cần tài khoản.
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">
                        Thông tin khách hàng
                    </h2>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input
                            type="hidden"
                            name="checkout_token"
                            value="<?= htmlspecialchars($_SESSION['checkout_token']) ?>"
                        >
                        <input
                            type="hidden"
                            name="expected_total"
                            value="<?= number_format((float) $total, 2, '.', '') ?>"
                        >
                        <?php if ($isLoggedIn): ?>
                            <div class="mb-3">
                                <label class="form-label">
                                    Họ và tên
                                </label>
                                <input
                                    type="text"
                                    class="form-control"
                                    value="<?= htmlspecialchars($customerName) ?>"
                                    readonly
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    Email
                                </label>
                                <input
                                    type="email"
                                    class="form-control"
                                    value="<?= htmlspecialchars($email) ?>"
                                    readonly
                                >
                            </div>
                        <?php else: ?>
                            <div class="mb-3">
                                <label for="customer_name" class="form-label">
                                    Họ và tên
                                </label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="customer_name"
                                    name="customer_name"
                                    maxlength="100"
                                    value="<?= htmlspecialchars($customerName) ?>"
                                    required
                                >
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="phone" class="form-label">
                                Số điện thoại
                            </label>
                            <input
                                type="tel"
                                class="form-control"
                                id="phone"
                                name="phone"
                                autocomplete="tel"
                                placeholder="Ví dụ: 0912345678"
                                value="<?= htmlspecialchars($phone) ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label">
                                Địa chỉ
                            </label>
                            <textarea
                                class="form-control"
                                id="address"
                                name="address"
                                maxlength="200"
                                rows="3"
                                required
                            ><?= htmlspecialchars($address) ?></textarea>
                        </div>

                        <div class="border rounded bg-light p-3 mb-3">
                            <h3 class="h6">Giao hàng và thanh toán</h3>
                            <p class="mb-1">
                                <i class="bi bi-truck me-1"></i>
                                Dự kiến giao <strong><?= delivery_estimate() ?></strong>,
                                miễn phí giao hàng.
                            </p>
                            <p class="mb-0">
                                <i class="bi bi-cash-coin me-1"></i>
                                Bạn trả tiền mặt khi nhận hàng (COD).
                            </p>
                        </div>

                        <button
                            type="submit"
                            name="place_order"
                            class="btn btn-success"
                        >
                            Xác nhận đặt hàng
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">
                        Đơn hàng của bạn
                    </h2>

                    <?php foreach ($cartItems as $item): ?>
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <div>
                                <strong>
                                    <?= htmlspecialchars($item['ProductName']) ?>
                                </strong>
                                <div class="small text-muted">
                                    <?= (int) $item['Quantity'] ?>
                                    ×
                                    <?= format_price($item['Price']) ?>
                                </div>
                            </div>
                            <div>
                                <?= format_price($item['Subtotal']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex justify-content-between pt-3">
                        <span>Phí giao hàng</span>
                        <span>Miễn phí</span>
                    </div>
                    <div class="d-flex justify-content-between fw-bold fs-5 pt-2">
                        <span>Tổng cộng</span>
                        <span>
                            <?= format_price($total) ?>
                        </span>
                    </div>

                    <a href="/cart.php" class="btn btn-outline-secondary mt-3">
                        Quay lại giỏ hàng
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
