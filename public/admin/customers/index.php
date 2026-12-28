<?php
require_once '/var/www/src/includes/admin/auth.php';
$pageTitle = 'Quản lý khách hàng';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/search.php';
require_once '/var/www/src/includes/validation.php';

$keyword = is_string($_GET['keyword'] ?? null) ? trim($_GET['keyword']) : '';

// Số điện thoại được lưu liền nhau và bắt đầu bằng 0, nên bỏ dấu cách và +84 khi tìm
$phoneKeyword = normalize_phone($keyword)
    ?? (preg_replace('/[\s.\-()]+/', '', $keyword) ?: $keyword);

$namePattern = like_pattern($keyword);
$phonePattern = like_pattern($phoneKeyword);

// Chỉ lấy khách có tài khoản, bỏ qua khách đặt hàng không đăng ký
$stmt = $conn->prepare("
    SELECT
        c.CustomerID,
        c.CustomerName,
        c.Email,
        c.Phone,
        (SELECT COUNT(*) FROM orders o WHERE o.CustomerID = c.CustomerID) AS OrderCount
    FROM customers c
    WHERE c.Role = 'customer'
      AND c.PasswordHash IS NOT NULL
      AND (
          c.CustomerName LIKE ? COLLATE " . SEARCH_COLLATION . "
          OR c.Email LIKE ?
          OR c.Phone LIKE ?
          OR ? = ''
      )
    ORDER BY c.CustomerID DESC
");
$stmt->bind_param('ssss', $namePattern, $namePattern, $phonePattern, $keyword);
$stmt->execute();
$result = $stmt->get_result();

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container mt-4">
    <h2 class="mb-3">Quản lý khách hàng</h2>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="get" class="row g-2 mb-3">
        <div class="col-12 col-sm">
            <input
                type="search"
                name="keyword"
                class="form-control"
                aria-label="Tìm khách hàng"
                placeholder="Tìm theo tên, email hoặc số điện thoại"
                value="<?= htmlspecialchars($keyword) ?>"
            >
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Tìm</button>
            <?php if ($keyword !== ''): ?>
                <a href="/admin/customers/" class="btn btn-secondary">Xem tất cả</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($result->num_rows === 0): ?>
        <div class="alert alert-info">
            <?= $keyword === ''
                ? 'Chưa có khách hàng nào đăng ký tài khoản.'
                : 'Không tìm thấy khách hàng nào khớp với "' . htmlspecialchars($keyword) . '".' ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Họ và tên</th>
                        <th>Email</th>
                        <th>Số điện thoại</th>
                        <th class="text-end">Số đơn hàng</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($customer = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int) $customer['CustomerID'] ?></td>
                        <td class="text-break" style="min-width: 10rem;">
                            <?= htmlspecialchars($customer['CustomerName']) ?>
                        </td>
                        <td class="text-break" style="min-width: 14rem;">
                            <?= htmlspecialchars($customer['Email'] ?? '') ?>
                        </td>
                        <td><?= htmlspecialchars($customer['Phone'] ?? '') ?></td>
                        <td class="text-end"><?= (int) $customer['OrderCount'] ?></td>
                        <td>
                            <a
                                href="/admin/customers/reset-password.php?id=<?= (int) $customer['CustomerID'] ?>"
                                class="btn btn-sm btn-warning text-nowrap"
                            >
                                Đặt lại mật khẩu
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
