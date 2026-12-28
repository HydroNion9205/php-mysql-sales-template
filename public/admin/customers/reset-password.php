<?php
require_once '/var/www/src/includes/admin/auth.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/pagination.php';

/*
 * Tạo mật khẩu tạm dễ đọc qua điện thoại:
 * chỉ gồm chữ thường và số, bỏ các ký tự dễ nhầm như 0 với o, 1 với l.
 */
function temporary_password(int $length = 10): string
{
    $characters = 'abcdefghjkmnpqrstuvwxyz23456789';
    $password = '';

    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[random_int(0, strlen($characters) - 1)];
    }

    return $password;
}

$customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$customerId) {
    header('Location: /admin/customers/');
    exit;
}

// Không cho đặt lại mật khẩu của quản trị viên khác hoặc khách không có tài khoản
$stmt = $conn->prepare("
    SELECT CustomerName, Email, Phone
    FROM customers
    WHERE CustomerID = ?
      AND Role = 'customer'
      AND PasswordHash IS NOT NULL
");
$stmt->bind_param('i', $customerId);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$customer) {
    $_SESSION['flash_error'] = 'Không tìm thấy tài khoản khách hàng cần đặt lại mật khẩu.';
    header('Location: /admin/customers/');
    exit;
}

$newPassword = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = temporary_password();
    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

    $stmt = $conn->prepare('UPDATE customers SET PasswordHash = ? WHERE CustomerID = ?');
    $stmt->bind_param('si', $passwordHash, $customerId);
    $stmt->execute();
    $stmt->close();

    // Bỏ khóa do nhập sai nhiều lần để khách đăng nhập được ngay
    $stmt = $conn->prepare('DELETE FROM login_attempts WHERE Email = ?');
    $stmt->bind_param('s', $customer['Email']);
    $stmt->execute();
    $stmt->close();
}

$pageTitle = 'Đặt lại mật khẩu';
require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container mt-4">
    <h2 class="mb-4">Đặt lại mật khẩu</h2>

    <dl class="row">
        <dt class="col-sm-3">Họ và tên</dt>
        <dd class="col-sm-9"><?= htmlspecialchars($customer['CustomerName']) ?></dd>
        <dt class="col-sm-3">Email đăng nhập</dt>
        <dd class="col-sm-9 text-break"><?= htmlspecialchars($customer['Email'] ?? '') ?></dd>
        <dt class="col-sm-3">Số điện thoại</dt>
        <dd class="col-sm-9"><?= htmlspecialchars(($customer['Phone'] ?? '') ?: 'Chưa có') ?></dd>
    </dl>

    <?php if ($newPassword !== ''): ?>
        <div class="alert alert-success">
            <p class="mb-2">Đã đặt lại mật khẩu. Mật khẩu mới của khách là:</p>
            <p class="fs-3 font-monospace user-select-all mb-2" id="new-password"><?= $newPassword ?></p>
            <p class="mb-0">
                Mật khẩu này chỉ hiện một lần. Hãy đọc cho khách và nhắc khách
                đổi mật khẩu trong trang Tài khoản của tôi sau khi đăng nhập.
            </p>
        </div>
        <a href="<?= htmlspecialchars(list_url('/admin/customers/')) ?>" class="btn btn-secondary">Về danh sách khách hàng</a>
    <?php else: ?>
        <div class="alert alert-warning">
            Trước khi đặt lại, hãy hỏi khách họ tên, email và số điện thoại đã đăng ký
            để chắc chắn người gọi là chủ tài khoản. Mật khẩu cũ sẽ không dùng được nữa.
        </div>
        <form method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-warning">Tạo mật khẩu mới</button>
            <a href="<?= htmlspecialchars(list_url('/admin/customers/')) ?>" class="btn btn-secondary">Hủy</a>
        </form>
    <?php endif; ?>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
