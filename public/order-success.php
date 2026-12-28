<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/order.php';
require_once '/var/www/src/includes/frontend/order_info.php';

$pageTitle = 'Đặt hàng thành công';

$orderID = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

$placedOrders = $_SESSION['placed_orders'] ?? [];

// Chỉ người vừa đặt đơn (trong cùng phiên) mới xem được thông tin giao hàng
if ($orderID <= 0 || !in_array($orderID, $placedOrders, true)) {
    header('Location: /');
    exit;
}

$order = get_order($conn, $orderID);

if (!$order) {
    header('Location: /');
    exit;
}

$orderItems = get_order_items($conn, $orderID);

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<div class="container py-4">
    <div class="alert alert-success">
        <h1 class="h4 mb-2">
            Đặt hàng thành công
        </h1>
        <p class="mb-0">
            Mã đơn hàng của bạn là
            <strong>#<?= (int) $order['OrderID'] ?></strong>.
        </p>
    </div>

    <?php render_order_info($order, $orderItems); ?>

    <div class="d-flex flex-wrap gap-2">
        <a href="/products.php" class="btn btn-primary">Tiếp tục mua hàng</a>
        <?php if (isset($_SESSION['customer_id'])): ?>
            <a href="/orders.php" class="btn btn-outline-secondary">Xem đơn hàng của tôi</a>
        <?php endif; ?>
    </div>
</div>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
