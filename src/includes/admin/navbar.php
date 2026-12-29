<?php
// Mỗi mục menu ứng với một thư mục trang, dùng để đánh dấu mục đang xem
$navItems = [
    '/admin/'            => 'Tổng quan',
    '/admin/categories/' => 'Danh mục',
    '/admin/products/'   => 'Sản phẩm',
    '/admin/suppliers/'  => 'Nhà cung cấp',
    '/admin/shippers/'   => 'Người giao hàng',
    '/admin/customers/'  => 'Khách hàng',
    '/admin/orders/'     => 'Đơn hàng',
    '/admin/reports/'    => 'Thống kê'
];
$navCurrent = dirname($_SERVER['SCRIPT_NAME']) . '/';
?>
<nav class="navbar navbar-expand-xl bg-dark navbar-dark d-print-none">
    <div class="container">
        <a class="navbar-brand" href="/admin/">Quản trị</a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#adminNavbar"
            aria-controls="adminNavbar"
            aria-expanded="false"
            aria-label="Mở hoặc đóng menu"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="adminNavbar">
            <ul class="navbar-nav me-auto small">
                <?php foreach ($navItems as $navPath => $navLabel): ?>
                    <li class="nav-item">
                        <a
                            class="nav-link px-2 text-nowrap<?= $navPath === $navCurrent ? ' active bg-white bg-opacity-10 rounded' : '' ?>"
                            <?= $navPath === $navCurrent ? 'aria-current="true"' : '' ?>
                            href="<?= $navPath ?>"
                        >
                            <?= $navLabel ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <li class="nav-item">
                    <a class="btn btn-outline-light btn-sm" href="/" target="_blank">
                        <i class="bi bi-shop me-1"></i>Xem Cửa Hàng
                    </a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-danger btn-sm" href="/logout.php">
                        <i class="bi bi-box-arrow-right me-1"></i>Đăng xuất
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
