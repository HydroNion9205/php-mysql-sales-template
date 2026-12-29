<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/order.php';
require_once '/var/www/src/includes/frontend/product_card.php';

$pageTitle = 'Cửa Hàng Của Tôi - Thiết Bị Công Nghệ Chính Hãng & Giá Tốt';

// 1. Lấy danh sách danh mục nổi bật cùng số lượng sản phẩm
$sqlCategories = "
    SELECT
        c.CategoryID,
        c.CategoryName,
        c.Description,
        COUNT(p.ProductID) AS ProductCount
    FROM categories c
    LEFT JOIN products p ON c.CategoryID = p.CategoryID AND p.IsActive = 1
    GROUP BY c.CategoryID, c.CategoryName, c.Description
    ORDER BY c.CategoryID ASC
";
$catResult = $conn->query($sqlCategories);
$categories = [];
if ($catResult) {
    while ($row = $catResult->fetch_assoc()) {
        $categories[] = $row;
    }
    $catResult->free();
}

// 2. Lấy 8 sản phẩm mới nhất / nổi bật từ cơ sở dữ liệu
$sqlProducts = "
    SELECT
        p.ProductID,
        p.ProductCode,
        p.ProductName,
        p.Price,
        p.StockQuantity,
        c.CategoryName,
        (
            SELECT pi.ImageFile
            FROM product_images pi
            WHERE pi.ProductID = p.ProductID
              AND pi.IsPrimary = 1
            LIMIT 1
        ) AS ImageFile
    FROM products p
    JOIN categories c ON p.CategoryID = c.CategoryID
    WHERE p.IsActive = 1
    ORDER BY p.ProductID DESC
    LIMIT 8
";
$prodResult = $conn->query($sqlProducts);
$featuredProducts = [];
if ($prodResult) {
    while ($row = $prodResult->fetch_assoc()) {
        $featuredProducts[] = $row;
    }
    $prodResult->free();
}

/*
 * Biểu tượng của danh mục theo từ khóa trong tên, dòng nào khớp trước thì dùng dòng đó.
 * Tên cụ thể đứng trước tên chung, ví dụ "Màn hình máy tính" phải ra màn hình.
 */
const CATEGORY_ICONS = [
    'phụ kiện'                                        => 'bi-headphones',
    'linh kiện|cpu|ram'                               => 'bi-cpu',
    'màn hình|monitor'                                => 'bi-display',
    'máy tính bảng|tablet|ipad'                       => 'bi-tablet',
    'đồng hồ|smartwatch|watch'                        => 'bi-smartwatch',
    'pin|sạc'                                         => 'bi-battery-charging',
    'máy ảnh|máy quay|camera'                         => 'bi-camera',
    'gaming|game|play ?station|xbox|nintendo|tay cầm' => 'bi-controller',
    'mạng|wifi|router'                                => 'bi-router',
    'tai nghe|headphone'                              => 'bi-headphones',
    'loa|âm thanh'                                    => 'bi-speaker',
    'bàn phím'                                        => 'bi-keyboard',
    'chuột'                                           => 'bi-mouse',
    'máy in'                                          => 'bi-printer',
    'tivi|tv'                                         => 'bi-tv',
    'ổ cứng|ssd|usb|thẻ nhớ|lưu trữ'                  => 'bi-device-ssd',
    'điện thoại|smartphone|iphone|phone'              => 'bi-phone',
    'máy tính|laptop|macbook|pc'                      => 'bi-laptop'
];

function getCategoryIcon(string $catName): string
{
    foreach (CATEGORY_ICONS as $keywords => $icon) {
        // Chỉ khớp trọn từ, để "pin" không khớp với "shopping"
        if (preg_match("/(?<!\\pL)(?:$keywords)(?!\\pL)/iu", $catName)) {
            return $icon;
        }
    }

    return 'bi-box-seam';
}

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main>
    <!-- ========================================================
         1. HERO BANNER SECTION
         ======================================================== -->
    <section class="hero-section">
        <div class="container position-relative" style="z-index: 2;">
            <div class="row align-items-center gy-5">
                <div class="col-lg-7">
                    <div class="hero-badge">
                        <i class="bi bi-stars"></i>
                        <span>CÔNG NGHỆ CHÍNH HÃNG 2026</span>
                    </div>
                    <h1 class="hero-title">
                        Trải Nghiệm Đỉnh Cao <br>
                        <span class="hero-highlight">Công Nghệ Tương Lai</span>
                    </h1>
                    <p class="hero-desc">
                        Khám phá điện thoại thông minh, laptop thế hệ mới và phụ kiện chính hãng với mức giá ưu đãi, được bảo hành theo nhà sản xuất.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="/products.php" class="btn btn-accent btn-lg px-4 d-inline-flex align-items-center gap-2">
                            <span>Khám phá sản phẩm</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                        <a href="#featured-products" class="btn btn-outline-light btn-lg px-4 d-inline-flex align-items-center gap-2">
                            <i class="bi bi-fire text-warning"></i>
                            <span>Sản phẩm nổi bật</span>
                        </a>
                    </div>
                </div>
                <div class="col-lg-5 text-center d-none d-lg-block">
                    <div class="position-relative d-inline-block">
                        <div class="p-4 rounded-4 shadow-lg" style="background: rgba(255, 255, 255, 0.08); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.15);">
                            <img
                                src="/assets/images/hero-monitor.webp"
                                alt="Màn hình Gaming Asus ROG Swift OLED"
                                class="img-fluid rounded-3"
                                style="max-height: 280px; object-fit: contain; filter: drop-shadow(0 15px 25px rgba(0,0,0,0.4));"
                            >
                            <div class="mt-3 text-start">
                                <div class="badge bg-warning text-dark fw-bold mb-1">MỚI RA MẮT</div>
                                <h6 class="text-white mb-0 fw-bold">Gaming & High Performance</h6>
                                <p class="text-light small mb-0 opacity-75">Màn hình, laptop và phụ kiện chơi game</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Quick Trust Badges Bar -->
    <div class="container">
        <div class="hero-features-bar">
            <div class="row g-3">
                <div class="col-md-3 col-6">
                    <div class="hero-feature-item">
                        <div class="hero-feature-icon">
                            <i class="bi bi-truck"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 fs-6">Miễn phí giao hàng</h6>
                            <small class="text-muted">Dự kiến <?= DELIVERY_MIN_DAYS ?> đến <?= DELIVERY_MAX_DAYS ?> ngày</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="hero-feature-item">
                        <div class="hero-feature-icon">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 fs-6">100% Chính hãng</h6>
                            <small class="text-muted">Bảo hành toàn diện</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="hero-feature-item">
                        <div class="hero-feature-icon">
                            <i class="bi bi-arrow-repeat"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 fs-6">30 ngày đổi trả</h6>
                            <small class="text-muted">1 đổi 1 nếu phát sinh lỗi</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="hero-feature-item">
                        <div class="hero-feature-icon">
                            <i class="bi bi-headset"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 fs-6">Hỗ trợ mỗi ngày</h6>
                            <small class="text-muted">Từ 8:00 đến 22:00</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================
         2. DANH MỤC NỔI BẬT
         ======================================================== -->
    <section class="py-5 mt-4">
        <div class="container">
            <div class="d-flex justify-content-between align-items-end section-header">
                <div>
                    <span class="section-tag">Khám Phá Theo Nhu Cầu</span>
                    <h2 class="section-title">Danh Mục Nổi Bật</h2>
                    <p class="section-subtitle">Lựa chọn danh mục sản phẩm công nghệ bạn đang quan tâm</p>
                </div>
                <a href="/products.php" class="btn btn-outline-primary btn-sm d-none d-sm-inline-flex align-items-center gap-1">
                    <span>Xem tất cả</span>
                    <i class="bi bi-chevron-right small"></i>
                </a>
            </div>

            <div class="row g-4">
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $cat): ?>
                        <div class="col-lg-4 col-md-4 col-sm-6">
                            <a href="/products.php?category=<?= (int) $cat['CategoryID'] ?>" class="category-card text-decoration-none">
                                <div class="category-icon-wrapper">
                                    <i class="bi <?= getCategoryIcon($cat['CategoryName']) ?>"></i>
                                </div>
                                <h3 class="category-card-title"><?= htmlspecialchars($cat['CategoryName']) ?></h3>
                                <p class="text-muted small mb-2"><?= htmlspecialchars($cat['Description'] ?? 'Thiết bị cao cấp chất lượng') ?></p>
                                <span class="badge bg-light text-primary fw-semibold px-3 py-2 rounded-pill">
                                    <?= (int) $cat['ProductCount'] ?> sản phẩm có sẵn
                                </span>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info">Đang cập nhật danh mục sản phẩm...</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ========================================================
         3. SẢN PHẨM NỔI BẬT / MỚI NHẤT (8 SẢN PHẨM - 4 CỘT DESKTOP)
         ======================================================== -->
    <section id="featured-products" class="py-5 bg-white border-top border-bottom">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end section-header gap-2">
                <div>
                    <span class="section-tag">Lựa Chọn Hàng Đầu</span>
                    <h2 class="section-title">Sản Phẩm Mới & Nổi Bật</h2>
                    <p class="section-subtitle">Các mẫu thiết bị công nghệ bán chạy được người dùng đánh giá cao</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="/products.php" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-funnel"></i>
                        <span>Lọc sản phẩm</span>
                    </a>
                    <a href="/products.php" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                        <span>Tất cả sản phẩm</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <!-- Lưới 8 sản phẩm (từ 1200px: 4 cột, từ 992px: 3 cột, từ 768px: 2 cột, nhỏ hơn: 1 cột) -->
            <div class="row g-4">
                <?php if (!empty($featuredProducts)): ?>
                    <?php foreach ($featuredProducts as $product): ?>
                        <div class="col-12 col-md-6 col-lg-4 col-xl-3">
                            <?php render_product_card($product, 'Hot'); ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-warning text-center py-4">
                            Chưa có sản phẩm nào được hiển thị.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ========================================================
         4. SECTION VÌ SAO CHỌN CHÚNG TÔI
         ======================================================== -->
    <section class="py-5">
        <div class="container">
            <div class="text-center section-header max-w-700 mx-auto">
                <span class="section-tag">Cam Kết Chất Lượng</span>
                <h2 class="section-title">Vì Sao Khách Hàng Tin Chọn Chúng Tôi?</h2>
                <p class="section-subtitle">Chúng tôi không chỉ bán sản phẩm, mà mang lại sự an tâm tuyệt đối cho trải nghiệm mua sắm của bạn.</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-3 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon-box">
                            <i class="bi bi-truck"></i>
                        </div>
                        <h4 class="feature-title">Miễn Phí Giao Hàng</h4>
                        <p class="feature-desc">
                            Giao hàng toàn quốc, dự kiến <?= DELIVERY_MIN_DAYS ?> đến <?= DELIVERY_MAX_DAYS ?> ngày sau khi đặt. Hàng được đóng gói chống sốc an toàn.
                        </p>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon-box">
                            <i class="bi bi-arrow-repeat"></i>
                        </div>
                        <h4 class="feature-title">Đổi Trả Dễ Dàng</h4>
                        <p class="feature-desc">
                            Chính sách 1 đổi 1 trong vòng 30 ngày đối với lỗi từ nhà sản xuất. Thủ tục đổi mới đơn giản, minh bạch và không phát sinh phí.
                        </p>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon-box">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <h4 class="feature-title">Thanh Toán Khi Nhận Hàng</h4>
                        <p class="feature-desc">
                            Bạn trả tiền mặt khi nhận được hàng (COD), không cần chuyển khoản trước hay nhập thông tin thẻ trên web.
                        </p>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon-box">
                            <i class="bi bi-headset"></i>
                        </div>
                        <h4 class="feature-title">Hỗ Trợ Tận Tâm</h4>
                        <p class="feature-desc">
                            Từ 8:00 đến 22:00 mỗi ngày, đội ngũ tư vấn viên và kỹ thuật viên sẵn sàng giải đáp thắc mắc trước, trong và sau khi mua sắm.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================================
         5. SECTION MỜI ĐĂNG KÝ TÀI KHOẢN (chỉ hiện khi chưa đăng nhập)
         ======================================================== -->
    <?php if (!isset($_SESSION['customer_id'])): ?>
        <section class="pb-5">
            <div class="container">
                <div class="signup-card">
                    <div class="row align-items-center gy-4">
                        <div class="col-lg-7">
                            <div class="d-inline-flex align-items-center gap-2 bg-white bg-opacity-10 px-3 py-1 rounded-pill small fw-semibold text-warning mb-2">
                                <i class="bi bi-person-plus-fill"></i>
                                <span>TÀI KHOẢN KHÁCH HÀNG</span>
                            </div>
                            <h3 class="signup-title">Đặt Hàng Nhanh Hơn Với Tài Khoản</h3>
                            <p class="signup-subtitle mb-0">
                                Khi bạn đăng nhập, họ tên, số điện thoại và địa chỉ giao hàng của lần đặt trước sẽ được điền sẵn. Bạn cũng xem lại được các đơn đã đặt.
                            </p>
                        </div>
                        <div class="col-lg-5">
                            <div class="d-flex flex-column flex-sm-row justify-content-lg-end gap-2">
                                <a href="/register.php" class="btn btn-accent btn-lg px-4">Đăng ký</a>
                                <a href="/login.php" class="btn btn-outline-light btn-lg px-4">Đăng nhập</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php
$conn->close();
require_once '/var/www/src/includes/frontend/footer.php';
?>
