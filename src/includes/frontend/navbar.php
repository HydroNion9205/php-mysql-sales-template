<?php
require_once '/var/www/src/includes/login_redirect.php';

$cartCount = array_sum(
    $_SESSION['cart'] ?? []
);
$isLoggedIn = isset($_SESSION['customer_id']);
$navCustomerName = $_SESSION['customer_name'] ?? '';

// Kiểm tra quyền Admin: qua session role hoặc flag is_admin
$isAdmin = !empty($_SESSION['is_admin'])
    || (isset($_SESSION['customer_role']) && $_SESSION['customer_role'] === 'admin');

// Mục menu của trang đang xem
$navPage = basename($_SERVER['SCRIPT_NAME']);
$navOnHome = $navPage === 'index.php';
$navOnProducts = in_array($navPage, ['products.php', 'product-detail.php', 'products-api.php'], true);

// Trang quay lại sau khi đăng nhập. Trang đăng nhập và đăng ký giữ trang đã có trên URL
$navNext = in_array($navPage, ['login.php', 'register.php'], true)
    ? next_path()
    : ($navOnHome ? '' : $_SERVER['REQUEST_URI']);
?>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top shadow-sm">
    <div class="container">
        <!-- Logo & Thương hiệu -->
        <a class="navbar-brand" href="/">
            <i class="bi bi-shop text-warning fs-4 me-2"></i>
            <span>Cửa Hàng Của Tôi</span>
        </a>

        <!-- Nút toggle cho mobile -->
        <button
            class="navbar-toggler border-secondary"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#frontendNavbar"
            aria-controls="frontendNavbar"
            aria-expanded="false"
            aria-label="Mở hoặc đóng menu"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Menu điều hướng chính & tiện ích -->
        <div class="collapse navbar-collapse" id="frontendNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link<?= $navOnHome ? ' active' : '' ?>" <?= $navOnHome ? 'aria-current="true"' : '' ?> href="/">
                        <i class="bi bi-house-door me-1"></i>Trang chủ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $navOnProducts ? ' active' : '' ?>" <?= $navOnProducts ? 'aria-current="true"' : '' ?> href="/products.php">
                        <i class="bi bi-grid me-1"></i>Sản phẩm
                    </a>
                </li>
            </ul>

            <!-- Nhóm tiện ích bên phải: Giỏ hàng + Tài khoản -->
            <div class="d-flex align-items-center gap-2 flex-wrap mt-2 mt-lg-0">
                <!-- Nút giỏ hàng với icon và badge nổi bật -->
                <a
                    class="btn cart-btn d-inline-flex align-items-center"
                    href="/cart.php"
                    title="Xem giỏ hàng"
                >
                    <i class="bi bi-cart3 fs-6 me-1"></i>
                    <span>Giỏ hàng</span>
                    <span class="cart-badge"><?= (int) $cartCount ?></span>
                </a>

                <?php if ($isLoggedIn): ?>
                    <!-- Dropdown Người dùng khi đã đăng nhập -->
                    <div class="dropdown">
                        <button
                            class="btn user-avatar-btn dropdown-toggle d-inline-flex align-items-center gap-2"
                            type="button"
                            id="userDropdown"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            <i class="bi bi-person-circle fs-6 text-warning"></i>
                            <span class="d-inline-block text-truncate" style="max-width: 140px;">
                                <?= htmlspecialchars($navCustomerName) ?>
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userDropdown">
                            <li class="px-3 py-2 text-muted small border-bottom">
                                Xin chào, <strong class="text-dark d-block"><?= htmlspecialchars($navCustomerName) ?></strong>
                            </li>
                            <?php if ($isAdmin): ?>
                                <li>
                                    <a class="dropdown-item py-2 text-primary fw-semibold" href="/admin/">
                                        <i class="bi bi-speedometer2 me-2"></i>Trang quản trị
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1"></li>
                            <?php endif; ?>
                            <li>
                                <a class="dropdown-item py-2" href="/account.php">
                                    <i class="bi bi-person me-2"></i>Tài khoản của tôi
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="/orders.php">
                                    <i class="bi bi-receipt me-2"></i>Đơn hàng của tôi
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 text-danger" href="/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <!-- Các nút cho khách vãng lai -->
                    <a
                        class="btn btn-outline-light btn-sm d-inline-flex align-items-center gap-1"
                        href="<?= htmlspecialchars(with_next('/register.php', $navNext)) ?>"
                    >
                        <i class="bi bi-person-plus"></i>
                        <span>Đăng ký</span>
                    </a>
                    <a
                        class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1"
                        href="<?= htmlspecialchars(with_next('/login.php', $navNext)) ?>"
                    >
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Đăng nhập</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
