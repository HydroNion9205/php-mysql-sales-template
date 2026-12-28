<?php

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/login_throttle.php';
require_once '/var/www/src/includes/login_redirect.php';

$pageTitle = 'Đăng nhập';
$next = next_path();

if (isset($_SESSION['customer_id'])) {
    header('Location: ' . ($next ?: '/'));
    exit;
}

$email = '';
$inputAccount = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $inputAccount = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Hỗ trợ nhập nhanh 'admin' thay vì phải gõ cả 'admin@admin.com'
    if (strtolower($inputAccount) === 'admin') {
        $email = 'admin@admin.com';
    } else {
        $email = $inputAccount;
    }

    if ($inputAccount === '' || $password === '') {
        $errorMessage = 'Vui lòng nhập email hoặc tài khoản và mật khẩu.';
    } elseif (strtolower($inputAccount) !== 'admin' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Email không hợp lệ.';
    } elseif (($lockMinutes = login_lock_minutes($conn, $email, $_SERVER['REMOTE_ADDR'])) > 0) {
        $errorMessage = 'Bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau '
            . $lockMinutes . ' phút.';
    } else {

        $sql = "
            SELECT
                CustomerID,
                CustomerName,
                Email,
                PasswordHash,
                Role
            FROM customers
            WHERE Email = ?
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $customer = $result->fetch_assoc();
        $result->free();
        $stmt->close();

        // Chỉ chấp nhận mật khẩu khớp với hash đã lưu (không có mật khẩu dự phòng)
        $isPasswordValid = $customer
            && !empty($customer['PasswordHash'])
            && password_verify($password, $customer['PasswordHash']);

        if ($customer && $isPasswordValid) {
            clear_failed_logins($conn, $email, $_SERVER['REMOTE_ADDR']);
            session_regenerate_id(true);

            $_SESSION['customer_id'] = (int) $customer['CustomerID'];
            $_SESSION['customer_name'] = $customer['CustomerName'];

            $role = $customer['Role'] ?? 'customer';
            $_SESSION['customer_role'] = $role;
            $_SESSION['is_admin'] = ($role === 'admin');

            // Quản trị viên sau khi đăng nhập thành công sẽ được chuyển thẳng tới trang quản trị
            if ($role === 'admin') {
                header('Location: /admin/');
                exit;
            }

            // Khách quay lại trang đang xem trước khi đăng nhập
            header('Location: ' . ($next ?: '/'));
            exit;

        } else {
            record_failed_login($conn, $email, $_SERVER['REMOTE_ADDR']);
            $errorMessage = 'Email/Tài khoản hoặc mật khẩu không đúng.';
        }
    }
}

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';

?>

<div class="container py-4">

    <div class="row justify-content-center">

        <div class="col-md-7 col-lg-5">

            <h1 class="h3 mb-4">
                Đăng nhập
            </h1>

            <?php if (isset($_GET['registered']) && $errorMessage === ''): ?>

                <div class="alert alert-success">
                    Đăng ký thành công.
                    Bạn có thể đăng nhập.
                </div>

            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>

                <div class="alert alert-danger">
                    <?= htmlspecialchars($errorMessage) ?>
                </div>

            <?php endif; ?>

            <form method="post">
                <?= csrf_field() ?>

                <div class="mb-3">

                    <label
                        for="email"
                        class="form-label"
                    >
                        Email / Tài khoản
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars($inputAccount) ?>"
                        placeholder="Nhập email..."
                        required
                    >

                </div>

                <div class="mb-3">

                    <label
                        for="password"
                        class="form-label"
                    >
                        Mật khẩu
                    </label>

                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Nhập mật khẩu..."
                        required
                    >

                </div>

                <button
                    type="submit"
                    class="btn btn-primary w-100"
                >
                    <i class="bi bi-box-arrow-in-right me-1"></i>Đăng nhập
                </button>

            </form>

            <p class="text-center mt-3 mb-0">
                Chưa có tài khoản?
                <a href="<?= htmlspecialchars(with_next('/register.php', $next)) ?>">Đăng ký</a>
            </p>
            <p class="small text-center mt-2 mb-0">
                Quên mật khẩu? Gọi hotline <a href="tel:19006868">1900 6868</a>
                để được cấp mật khẩu mới.
            </p>

        </div>

    </div>

</div>

<?php

require_once '/var/www/src/includes/frontend/footer.php';

$conn->close();