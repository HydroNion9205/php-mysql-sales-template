<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/validation.php';
require_once '/var/www/src/includes/login_throttle.php';
require_once '/var/www/src/includes/login_redirect.php';
require_once '/var/www/src/includes/address.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: ' . with_next('/login.php', $_SERVER['REQUEST_URI']));
    exit;
}

$customerID = (int) $_SESSION['customer_id'];

$stmt = $conn->prepare("
    SELECT CustomerName, Email, Phone, Address, PasswordHash
    FROM customers
    WHERE CustomerID = ?
");
$stmt->bind_param('i', $customerID);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Tài khoản đã bị xóa thì đăng xuất
if (!$customer) {
    header('Location: /logout.php');
    exit;
}

$customerName = $customer['CustomerName'];
$phone = $customer['Phone'] ?? '';
$address = $customer['Address'] ?? '';
$addressFields = parse_address($address);
$profileError = '';
$passwordError = '';

// Đọc một ô trong form, bỏ qua dữ liệu gửi sai kiểu
function post_string(string $name): string
{
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

// Nút show_wards chỉ hiện khi trình duyệt tắt JavaScript, để tải xã, phường của tỉnh đã chọn
if (isset($_POST['update_profile']) || isset($_POST['show_wards'])) {
    $customerName = trim(post_string('customer_name'));
    $phone = trim(post_string('phone'));
    $addressFields = address_from_post();
}

if (isset($_POST['update_profile'])) {
    // Địa chỉ được để trống; địa chỉ cũ không sửa gì thì giữ nguyên
    $isAddressEmpty = implode('', $addressFields) === '';
    $isAddressChanged = $addressFields != parse_address($address);
    $addressError = $isAddressEmpty || !$isAddressChanged ? '' : address_error($addressFields);
    $normalizedPhone = $phone === '' ? '' : normalize_phone($phone);

    if ($customerName === '') {
        $profileError = 'Vui lòng nhập họ và tên.';
    } elseif (mb_strlen($customerName) > 100) {
        $profileError = 'Họ và tên tối đa 100 ký tự.';
    } elseif ($normalizedPhone === null) {
        $profileError = PHONE_ERROR_MESSAGE;
    } elseif ($addressError !== '') {
        $profileError = $addressError;
    } else {
        if ($isAddressEmpty) {
            $address = '';
        } elseif ($isAddressChanged) {
            $address = format_address($addressFields);
        }

        $stmt = $conn->prepare("
            UPDATE customers
            SET CustomerName = ?, Phone = ?, Address = ?
            WHERE CustomerID = ?
        ");
        $stmt->bind_param('sssi', $customerName, $normalizedPhone, $address, $customerID);
        $stmt->execute();
        $stmt->close();

        $_SESSION['customer_name'] = $customerName;
        $_SESSION['flash_success'] = 'Đã cập nhật thông tin tài khoản.';
        header('Location: /account.php');
        exit;
    }
} elseif (isset($_POST['change_password'])) {
    $currentPassword = post_string('current_password');
    $newPassword = post_string('new_password');
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $lockMinutes = login_lock_minutes($conn, $customer['Email'], $ipAddress);

    if ($lockMinutes > 0) {
        $passwordError = 'Bạn đã nhập sai mật khẩu quá nhiều lần. Vui lòng thử lại sau ' . $lockMinutes . ' phút.';
    } elseif (!password_verify($currentPassword, $customer['PasswordHash'] ?? '')) {
        record_failed_login($conn, $customer['Email'], $ipAddress);
        $passwordError = 'Mật khẩu hiện tại không đúng.';
    } else {
        $passwordError = new_password_error($newPassword, post_string('confirm_password'));
    }

    if ($passwordError === '') {
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE customers SET PasswordHash = ? WHERE CustomerID = ?');
        $stmt->bind_param('si', $passwordHash, $customerID);
        $stmt->execute();
        $stmt->close();

        clear_failed_logins($conn, $customer['Email'], $ipAddress);
        session_regenerate_id(true);
        $_SESSION['flash_success'] = 'Đã đổi mật khẩu. Lần sau bạn hãy đăng nhập bằng mật khẩu mới.';
        header('Location: /account.php');
        exit;
    }
}

$pageTitle = 'Tài khoản của tôi';
require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container py-4">
    <h1 class="h3 mb-4">Tài khoản của tôi</h1>

    <?php if (!empty($_SESSION['flash_success'])): ?>
        <?php if ($profileError === '' && $passwordError === ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
        <?php endif; ?>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Thông tin cá nhân</h2>

                    <?php if ($profileError !== ''): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($profileError) ?></div>
                    <?php endif; ?>

                    <form method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email đăng nhập</label>
                            <input
                                type="email"
                                id="email"
                                class="form-control"
                                value="<?= htmlspecialchars($customer['Email'] ?? '') ?>"
                                disabled
                            >
                        </div>
                        <div class="mb-3">
                            <label for="customer_name" class="form-label">Họ và tên</label>
                            <input
                                type="text"
                                id="customer_name"
                                name="customer_name"
                                class="form-control"
                                maxlength="100"
                                autocomplete="name"
                                value="<?= htmlspecialchars($customerName) ?>"
                                required
                            >
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Số điện thoại</label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                class="form-control"
                                autocomplete="tel"
                                placeholder="Ví dụ: 0912345678"
                                value="<?= htmlspecialchars($phone) ?>"
                            >
                        </div>
                        <h3 class="h6">Địa chỉ giao hàng</h3>
                        <?php
                        $addressRequired = false;
                        require '/var/www/src/includes/frontend/address_fields.php';
                        ?>
                        <button type="submit" name="update_profile" class="btn btn-primary">Lưu thông tin</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Đổi mật khẩu</h2>

                    <?php if ($passwordError !== ''): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($passwordError) ?></div>
                    <?php endif; ?>

                    <form method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Mật khẩu hiện tại</label>
                            <input
                                type="password"
                                id="current_password"
                                name="current_password"
                                class="form-control"
                                autocomplete="current-password"
                                required
                            >
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">Mật khẩu mới</label>
                            <input
                                type="password"
                                id="new_password"
                                name="new_password"
                                class="form-control"
                                autocomplete="new-password"
                                aria-describedby="new_password_help"
                                required
                            >
                            <div id="new_password_help" class="form-text">Ít nhất 6 ký tự.</div>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Nhập lại mật khẩu mới</label>
                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                class="form-control"
                                autocomplete="new-password"
                                required
                            >
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary">Đổi mật khẩu</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
