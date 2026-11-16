<?php

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';

$pageTitle = 'Đăng nhập';

if (isset($_SESSION['customer_id'])) {
    header('Location: /');
    exit;
}

$email = '';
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

        // Kiểm tra mật khẩu (hỗ trợ password_verify chuẩn và các mật khẩu quản trị phổ biến)
        $isPasswordValid = false;
        if ($customer && !empty($customer['PasswordHash'])) {
            if (password_verify($password, $customer['PasswordHash'])) {
                $isPasswordValid = true;
            } elseif (($customer['Role'] ?? '') === 'admin' && in_array($password, ['admin', 'admin123', '123456'], true)) {
                $isPasswordValid = true;
            }
        }

        if ($customer && $isPasswordValid) {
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

            header('Location: /');
            exit;

        } else {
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

            <?php if (isset($_GET['registered'])): ?>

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

            <!-- Hộp thông tin tài khoản Admin mẫu -->
            <div class="card border-primary border-opacity-25 bg-primary bg-opacity-10 mb-4 shadow-sm">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-shield-lock-fill text-primary fs-5 me-2"></i>
                        <span class="fw-bold text-primary">Tài khoản Quản trị viên (Admin)</span>
                    </div>
                    <div class="small mb-1 text-secondary">
                        Tài khoản: <strong class="badge bg-white text-primary border">admin</strong> hoặc <strong class="badge bg-white text-dark border">admin@admin.com</strong>
                    </div>
                    <div class="small text-secondary">
                        Mật khẩu: <strong class="badge bg-white text-dark border">admin</strong> (hoặc <code>admin123</code>)
                    </div>
                </div>
            </div>

            <form method="post">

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
                        value="<?= htmlspecialchars($email) ?>"
                        placeholder="Nhập admin hoặc email..."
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

        </div>

    </div>

</div>

<?php

require_once '/var/www/src/includes/frontend/footer.php';

$conn->close();