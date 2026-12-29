<?php
require_once '/var/www/src/includes/admin/auth.php';
$pageTitle = 'Thống kê bán hàng';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/order.php';
require_once '/var/www/src/includes/format.php';

const TOP_PRODUCT_COUNT = 10;
const LOW_STOCK_LIMIT = 5;

// Đọc ngày dạng YYYY-MM-DD từ URL, trả về null nếu thiếu, không có thật hoặc ngoài năm 2000 đến 2100
function read_date(string $name): ?DateTimeImmutable
{
    $value = $_GET[$name] ?? '';
    $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;

    if (!$date || $date->format('Y-m-d') !== $value) {
        return null;
    }

    $year = (int) $date->format('Y');

    return $year >= 2000 && $year <= 2100 ? $date : null;
}

/*
 * 1. Khoảng ngày cần xem, mặc định từ đầu năm đến hôm nay.
 * Ghi rõ múi giờ vì PHP mặc định dùng UTC.
 */
$today = new DateTimeImmutable(
    (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d')
);
$fromDate = read_date('from');
$toDate = read_date('to');
$dateError = '';

if (!$fromDate || !$toDate || $fromDate > $toDate) {
    if (isset($_GET['from']) || isset($_GET['to'])) {
        $dateError = 'Khoảng ngày không hợp lệ nên trang đang hiện số liệu từ đầu năm đến hôm nay.';
    }
    $fromDate = $today->modify('first day of January');
    $toDate = $today;
}

$quickRanges = [
    '7 ngày qua'  => $today->modify('-6 days'),
    '30 ngày qua' => $today->modify('-29 days'),
    'Từ đầu năm'  => $today->modify('first day of January')
];

// Điều kiện dùng chung: lấy trọn ngày cuối cùng của khoảng
$dateCondition = 'o.OrderDate >= ? AND o.OrderDate < ? + INTERVAL 1 DAY';
$dateParams = [$fromDate->format('Y-m-d'), $toDate->format('Y-m-d')];

/*
 * 2. Số đơn và giá trị theo từng trạng thái.
 */
$stmt = $conn->prepare("
    SELECT o.Status, COUNT(*) AS OrderCount, SUM(o.TotalAmount) AS Amount
    FROM orders AS o
    WHERE $dateCondition
    GROUP BY o.Status
");
$stmt->execute($dateParams);
$statusStats = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), null, 'Status');
$stmt->close();

$orderCount = array_sum(array_column($statusStats, 'OrderCount'));
$completedCount = (int) ($statusStats['Completed']['OrderCount'] ?? 0);
$revenue = (float) ($statusStats['Completed']['Amount'] ?? 0);
$openAmount = 0.0;
foreach (['Pending', 'Confirmed', 'Shipping'] as $openStatus) {
    $openAmount += (float) ($statusStats[$openStatus]['Amount'] ?? 0);
}

/*
 * 3. Doanh thu theo ngày, tháng hoặc năm tùy độ dài khoảng thời gian.
 * [định dạng của MySQL, định dạng của PHP, bước nhảy, tên cột]
 */
$dayCount = $fromDate->diff($toDate)->days + 1;
if ($dayCount <= 31) {
    [$sqlFormat, $phpFormat, $step, $periodLabel] = ['%d/%m/%Y', 'd/m/Y', '+1 day', 'Ngày'];
    $period = $fromDate;
} elseif ($dayCount <= 731) {
    [$sqlFormat, $phpFormat, $step, $periodLabel] = ['%m/%Y', 'm/Y', '+1 month', 'Tháng'];
    $period = $fromDate->modify('first day of this month');
} else {
    [$sqlFormat, $phpFormat, $step, $periodLabel] = ['%Y', 'Y', '+1 year', 'Năm'];
    $period = $fromDate->modify('first day of January');
}

// Liệt kê cả những kỳ không bán được đơn nào
$periodStats = [];
while ($period <= $toDate) {
    $periodStats[$period->format($phpFormat)] = ['OrderCount' => 0, 'Amount' => 0.0];
    $period = $period->modify($step);
}

$stmt = $conn->prepare("
    SELECT
        DATE_FORMAT(o.OrderDate, '$sqlFormat') AS Period,
        COUNT(*) AS OrderCount,
        SUM(o.TotalAmount) AS Amount
    FROM orders AS o
    WHERE $dateCondition
      AND o.Status = 'Completed'
    GROUP BY Period
");
$stmt->execute($dateParams);
foreach ($stmt->get_result() as $row) {
    $periodStats[$row['Period']] = $row;
}
$stmt->close();

$maxAmount = max(array_column($periodStats, 'Amount'));

/*
 * 4. Sản phẩm bán chạy, tính theo giá lúc khách mua.
 */
$stmt = $conn->prepare("
    SELECT
        p.ProductID,
        p.ProductCode,
        p.ProductName,
        SUM(od.Quantity) AS SoldQuantity,
        SUM(od.Quantity * od.UnitPrice) AS Amount
    FROM orders AS o
    INNER JOIN orderdetail AS od ON od.OrderID = o.OrderID
    INNER JOIN products AS p ON p.ProductID = od.ProductID
    WHERE $dateCondition
      AND o.Status = 'Completed'
    GROUP BY p.ProductID, p.ProductCode, p.ProductName
    ORDER BY SoldQuantity DESC, Amount DESC, p.ProductID
    LIMIT " . TOP_PRODUCT_COUNT
);
$stmt->execute($dateParams);
$topProducts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/*
 * 5. Sản phẩm sắp hết hàng ở thời điểm hiện tại, không phụ thuộc khoảng ngày.
 */
$lowStockProducts = $conn->query('
    SELECT ProductID, ProductCode, ProductName, StockQuantity
    FROM products
    WHERE StockQuantity <= ' . LOW_STOCK_LIMIT . '
    ORDER BY StockQuantity, ProductID
')->fetch_all(MYSQLI_ASSOC);

$cards = [
    ['Doanh thu', format_price($revenue)],
    ['Đơn hoàn thành', number_format($completedCount, 0, ',', '.')],
    ['Trung bình mỗi đơn', format_price($completedCount > 0 ? $revenue / $completedCount : 0)],
    ['Giá trị đơn chưa hoàn thành', format_price($openAmount)]
];

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<main class="container mt-4" style="print-color-adjust: exact">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Thống kê bán hàng</h2>
        <button type="button" class="btn btn-outline-primary d-print-none" onclick="window.print()">
            <i class="bi bi-printer me-1"></i>In báo cáo
        </button>
    </div>

    <?php if ($dateError !== ''): ?>
        <div class="alert alert-warning"><?= $dateError ?></div>
    <?php endif; ?>

    <form method="get" class="row g-2 align-items-end mb-2 d-print-none">
        <div class="col-6 col-md-3">
            <label for="fromDate" class="form-label">Từ ngày</label>
            <input
                type="date"
                id="fromDate"
                name="from"
                class="form-control"
                value="<?= $fromDate->format('Y-m-d') ?>"
                required
            >
        </div>
        <div class="col-6 col-md-3">
            <label for="toDate" class="form-label">Đến ngày</label>
            <input
                type="date"
                id="toDate"
                name="to"
                class="form-control"
                value="<?= $toDate->format('Y-m-d') ?>"
                required
            >
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Xem</button>
        </div>
    </form>

    <div class="d-flex flex-wrap gap-2 mb-3 d-print-none">
        <?php foreach ($quickRanges as $rangeLabel => $rangeStart): ?>
            <a
                class="btn btn-sm btn-outline-secondary"
                href="?from=<?= $rangeStart->format('Y-m-d') ?>&amp;to=<?= $today->format('Y-m-d') ?>"
            >
                <?= $rangeLabel ?>
            </a>
        <?php endforeach; ?>
    </div>

    <p class="text-muted">
        Số liệu từ <strong><?= $fromDate->format('d/m/Y') ?></strong>
        đến <strong><?= $toDate->format('d/m/Y') ?></strong>, tính theo ngày đặt hàng.
        Doanh thu chỉ gồm các đơn đã hoàn thành.
    </p>

    <div class="row g-3 mb-4">
        <?php foreach ($cards as [$label, $value]): ?>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small"><?= $label ?></div>
                        <div class="fs-4 fw-bold text-nowrap"><?= $value ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <section class="col-lg-7">
            <h3 class="h5">Doanh thu theo <?= mb_strtolower($periodLabel) ?></h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th><?= $periodLabel ?></th>
                            <th class="text-end">Số đơn</th>
                            <th class="w-50 d-none d-sm-table-cell"><span class="visually-hidden">Biểu đồ</span></th>
                            <th class="text-end">Doanh thu</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($periodStats as $periodName => $row): ?>
                        <tr>
                            <td><?= $periodName ?></td>
                            <td class="text-end"><?= (int) $row['OrderCount'] ?></td>
                            <td class="d-none d-sm-table-cell">
                                <?php if ($row['Amount'] > 0): ?>
                                    <div
                                        class="bg-primary rounded-end py-2"
                                        style="width: <?= round($row['Amount'] / $maxAmount * 100, 1) ?>%"
                                    ></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap"><?= format_price($row['Amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="col-lg-5">
            <h3 class="h5">Đơn hàng theo trạng thái</h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Trạng thái</th>
                            <th class="text-end">Số đơn</th>
                            <th class="text-end">Giá trị</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach (ORDER_STATUS_LABELS as $status => $statusLabel): ?>
                        <tr>
                            <td><?= order_status_badge($status) ?></td>
                            <td class="text-end"><?= (int) ($statusStats[$status]['OrderCount'] ?? 0) ?></td>
                            <td class="text-end text-nowrap">
                                <?= format_price($statusStats[$status]['Amount'] ?? 0) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td>Tổng số đơn</td>
                            <td class="text-end"><?= $orderCount ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <section class="col-lg-7">
            <h3 class="h5">Sản phẩm bán chạy</h3>
            <?php if (!$topProducts): ?>
                <div class="alert alert-info">Chưa có đơn hoàn thành nào trong khoảng ngày này.</div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Mã SP</th>
                            <th>Tên sản phẩm</th>
                            <th class="text-end text-nowrap">Đã bán</th>
                            <th class="text-end">Doanh thu</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($topProducts as $product): ?>
                        <tr>
                            <td><?= htmlspecialchars($product['ProductCode']) ?></td>
                            <td class="text-break"><?= htmlspecialchars($product['ProductName']) ?></td>
                            <td class="text-end"><?= (int) $product['SoldQuantity'] ?></td>
                            <td class="text-end text-nowrap"><?= format_price($product['Amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>

        <section class="col-lg-5">
            <h3 class="h5">Sắp hết hàng (còn từ <?= LOW_STOCK_LIMIT ?> trở xuống)</h3>
            <?php if (!$lowStockProducts): ?>
                <div class="alert alert-success">Không có sản phẩm nào sắp hết hàng.</div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Mã SP</th>
                            <th>Tên sản phẩm</th>
                            <th class="text-end">Tồn kho</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lowStockProducts as $product): ?>
                        <tr>
                            <td>
                                <a href="/admin/products/edit.php?id=<?= (int) $product['ProductID'] ?>">
                                    <?= htmlspecialchars($product['ProductCode']) ?>
                                </a>
                            </td>
                            <td class="text-break"><?= htmlspecialchars($product['ProductName']) ?></td>
                            <td class="text-end"><?= (int) $product['StockQuantity'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
