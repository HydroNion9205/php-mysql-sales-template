<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/order.php';
require_once '/var/www/src/includes/format.php';

$pageTitle = 'Quản trị hệ thống';

// Số liệu tổng quan
$stats = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM products) AS ProductCount,
        (SELECT COUNT(*) FROM products WHERE StockQuantity <= 5) AS LowStockCount,
        (SELECT COUNT(*) FROM orders) AS OrderCount,
        (SELECT COUNT(*) FROM orders WHERE Status = 'Pending') AS PendingCount,
        (SELECT COALESCE(SUM(TotalAmount), 0) FROM orders WHERE Status = 'Completed') AS Revenue
")->fetch_assoc();

$latestOrders = $conn->query("
    SELECT o.OrderID, o.OrderDate, o.TotalAmount, o.Status, c.CustomerName
    FROM orders o
    INNER JOIN customers c ON c.CustomerID = o.CustomerID
    ORDER BY o.OrderDate DESC, o.OrderID DESC
    LIMIT 5
");

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

$cards = [
    ['Sản phẩm', number_format((int) $stats['ProductCount']), '/admin/products/'],
    ['Sắp hết hàng (≤ 5)', number_format((int) $stats['LowStockCount']), '/admin/products/?status=low-stock'],
    ['Đơn hàng', number_format((int) $stats['OrderCount']), '/admin/orders/'],
    ['Đơn chờ xử lý', number_format((int) $stats['PendingCount']), '/admin/orders/?status=Pending'],
    ['Doanh thu (đơn hoàn thành)', format_price($stats['Revenue']), '/admin/orders/?status=Completed'],
];
?>

<main class="container py-4">
    <h1 class="mb-4">Quản trị hệ thống</h1>

    <div class="row g-3 mb-4">
        <?php foreach ($cards as [$label, $value, $link]): ?>
            <div class="col-6 col-lg">
                <a href="<?= $link ?>" class="card text-decoration-none h-100 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small"><?= htmlspecialchars($label) ?></div>
                        <div class="fs-4 fw-bold text-dark"><?= htmlspecialchars($value) ?></div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 class="h5">Đơn hàng mới nhất</h2>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle">
            <thead>
                <tr><th>Mã đơn</th><th>Ngày đặt</th><th>Khách hàng</th><th class="text-end">Tổng tiền</th><th>Trạng thái</th></tr>
            </thead>
            <tbody>
            <?php while ($order = $latestOrders->fetch_assoc()): ?>
                <tr>
                    <td><a href="/admin/orders/detail.php?id=<?= (int) $order['OrderID'] ?>">#<?= (int) $order['OrderID'] ?></a></td>
                    <td><?= htmlspecialchars(format_order_date($order['OrderDate'])) ?></td>
                    <td><?= htmlspecialchars($order['CustomerName']) ?></td>
                    <td class="text-end"><?= format_price($order['TotalAmount']) ?></td>
                    <td><?= htmlspecialchars(order_status_label($order['Status'])) ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
