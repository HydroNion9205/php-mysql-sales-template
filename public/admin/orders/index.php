<?php
require_once '/var/www/src/includes/admin/auth.php';
$pageTitle = 'Quản lý đơn hàng';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/order.php';
require_once '/var/www/src/includes/format.php';
require_once '/var/www/src/includes/pagination.php';
require_once '/var/www/src/includes/search.php';

$keyword = is_string($_GET['keyword'] ?? null) ? trim($_GET['keyword']) : '';
$status = $_GET['status'] ?? '';
if (!is_string($status) || !isset(ORDER_STATUS_LABELS[$status])) {
    $status = '';
}

$filters = ['keyword' => $keyword, 'status' => $status];
$hasFilter = $keyword !== '' || $status !== '';

$conditions = 'o.CustomerID = c.CustomerID';
$params = [];

if ($keyword !== '') {
    // Mã đơn phải khớp hoàn toàn, có thể gõ kèm dấu # như trên trang
    $conditions .= ' AND (
        c.CustomerName LIKE ? COLLATE ' . SEARCH_COLLATION . '
        OR COALESCE(o.ShippingPhone, c.Phone) LIKE ?
        OR CAST(o.OrderID AS CHAR) = ?
    )';
    array_push($params, like_pattern($keyword), phone_like_pattern($keyword), ltrim($keyword, '#'));
}

if ($status !== '') {
    $conditions .= ' AND o.Status = ?';
    $params[] = $status;
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM orders AS o, customers AS c WHERE $conditions");
$stmt->execute($params);
$totalOrders = (int) $stmt->get_result()->fetch_column();
$stmt->close();

[$page, $totalPages, $offset] = paginate($totalOrders, ADMIN_ITEMS_PER_PAGE);
remember_list('/admin/orders/', $filters, $page);

$stmt = $conn->prepare("
    SELECT
        o.OrderID,
        o.OrderDate,
        o.TotalAmount,
        o.Status,
        c.CustomerName,
        COALESCE(o.ShippingPhone, c.Phone) AS Phone
    FROM
        orders AS o,
        customers AS c
    WHERE
        $conditions
    ORDER BY
        o.OrderID DESC
    LIMIT " . ADMIN_ITEMS_PER_PAGE . " OFFSET $offset
");
$stmt->execute($params);
$result = $stmt->get_result();

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Quản lý đơn hàng</h2>
    </div>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="get" class="row g-2 mb-3">
        <div class="col-12 col-md">
            <input
                type="search"
                name="keyword"
                class="form-control"
                aria-label="Tìm đơn hàng"
                placeholder="Mã đơn, tên khách hoặc số điện thoại"
                value="<?= htmlspecialchars($keyword) ?>"
            >
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
            <select name="status" class="form-select" aria-label="Lọc theo trạng thái">
                <option value="">Tất cả trạng thái</option>
                <?php foreach (ORDER_STATUS_LABELS as $statusKey => $statusLabel): ?>
                    <option value="<?= $statusKey ?>" <?= $status === $statusKey ? 'selected' : '' ?>>
                        <?= $statusLabel ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Tìm</button>
            <?php if ($hasFilter): ?>
                <a href="/admin/orders/" class="btn btn-secondary">Xem tất cả</a>
            <?php endif; ?>
        </div>
    </form>

    <p class="text-muted">Tìm thấy <strong><?= $totalOrders ?></strong> đơn hàng.</p>

    <?php if ($totalOrders === 0): ?>
        <div class="alert alert-info">
            <?= $hasFilter ? 'Không có đơn hàng nào khớp với điều kiện đang chọn.' : 'Chưa có đơn hàng nào.' ?>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Mã đơn</th>
                    <th>Ngày đặt</th>
                    <th>Khách hàng</th>
                    <th>Điện thoại</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($order = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        #<?= (int) $order['OrderID'] ?>
                    </td>
                    <td>
                        <?= htmlspecialchars(format_order_date($order['OrderDate'])) ?>
                    </td>
                    <td>
                        <?= htmlspecialchars($order['CustomerName']) ?>
                    </td>
                    <td>
                        <?= htmlspecialchars($order['Phone'] ?? '') ?>
                    </td>
                    <td class="text-end">
                        <?= format_price($order['TotalAmount']) ?>
                    </td>
                    <td>
                        <?= order_status_badge($order['Status']) ?>
                    </td>
                    <td>
                        <a
                            href="/admin/orders/detail.php?id=<?= (int) $order['OrderID'] ?>"
                            class="btn btn-sm btn-primary"
                        >
                            Xem
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <?php render_pagination('/admin/orders/', $filters, $page, $totalPages); ?>
    <?php endif; ?>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
