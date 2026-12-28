<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/order.php';
require_once '/var/www/src/includes/frontend/order_info.php';
require_once '/var/www/src/includes/login_redirect.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: ' . with_next('/login.php', $_SERVER['REQUEST_URI']));
    exit;
}

$orderID = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$order = get_order($conn, $orderID);

// Khách chỉ được xem đơn của chính mình
if (!$order || (int) $order['CustomerID'] !== (int) $_SESSION['customer_id']) {
    $_SESSION['flash_error'] = 'Không tìm thấy đơn hàng này trong tài khoản của bạn.';
    header('Location: /orders.php');
    exit;
}

$orderItems = get_order_items($conn, $orderID);

$pageTitle = 'Đơn hàng #' . $orderID;
require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container py-4">
    <h1 class="h3 mb-4">Đơn hàng #<?= $orderID ?></h1>

    <?php render_order_info($order, $orderItems); ?>

    <a href="/orders.php" class="btn btn-outline-secondary">Quay lại đơn hàng của tôi</a>
</main>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
