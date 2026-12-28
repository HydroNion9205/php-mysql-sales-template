<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/order.php';
require_once '/var/www/src/includes/format.php';
require_once '/var/www/src/includes/login_redirect.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: ' . with_next('/login.php', $_SERVER['REQUEST_URI']));
    exit;
}

$pageTitle = 'Đơn hàng của tôi';

$stmt = $conn->prepare("
    SELECT
        o.OrderID,
        o.OrderDate,
        o.TotalAmount,
        o.Status,
        COALESCE(SUM(od.Quantity), 0) AS ItemCount
    FROM orders o
    LEFT JOIN orderdetail od ON od.OrderID = o.OrderID
    WHERE o.CustomerID = ?
    GROUP BY o.OrderID, o.OrderDate, o.TotalAmount, o.Status
    ORDER BY o.OrderID DESC
");
$stmt->bind_param('i', $_SESSION['customer_id']);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container py-4">
    <h1 class="h3 mb-4">Đơn hàng của tôi</h1>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if (!$orders): ?>
        <div class="alert alert-info">
            Bạn chưa có đơn hàng nào. Đơn đặt khi chưa đăng nhập sẽ không hiện ở đây.
        </div>
        <a href="/products.php" class="btn btn-primary">Xem sản phẩm</a>
    <?php else: ?>
        <div class="list-group shadow-sm">
            <?php foreach ($orders as $order): ?>
                <a
                    href="/order-detail.php?id=<?= (int) $order['OrderID'] ?>"
                    class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3 py-3"
                >
                    <div>
                        <div class="fw-semibold">Đơn hàng #<?= (int) $order['OrderID'] ?></div>
                        <div class="text-muted small"><?= htmlspecialchars(format_order_date($order['OrderDate'])) ?></div>
                        <div class="text-muted small"><?= (int) $order['ItemCount'] ?> sản phẩm</div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="fw-bold"><?= format_price($order['TotalAmount']) ?></div>
                        <?= order_status_badge($order['Status']) ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
