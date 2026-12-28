<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/format.php';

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

// Hàm hỗ trợ ánh xạ icon cho từng danh mục
function getCategoryIcon($catName) {
    $name = mb_strtolower($catName, 'UTF-8');
    if (str_contains($name, 'thoại') || str_contains($name, 'phone')) {
        return 'bi-phone';
    } elseif (str_contains($name, 'tính') || str_contains($name, 'laptop') || str_contains($name, 'pc')) {
        return 'bi-laptop';
    } elseif (str_contains($name, 'kiện') || str_contains($name, 'tai nghe') || str_contains($name, 'chuột')) {
        return 'bi-headphones';
    }
    return 'bi-cpu';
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
                        Khám phá hàng ngàn sản phẩm công nghệ cao cấp: Điện thoại thông minh, Laptop thế hệ mới và Phụ kiện chính hãng với mức giá ưu đãi cùng chế độ bảo hành uy tín số 1.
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
                                src="/uploads/products/product-51db0c19f4a8cb30.webp"
                                alt="Sản phẩm công nghệ cao cấp"
                                class="img-fluid rounded-3"
                                style="max-height: 280px; object-fit: contain; filter: drop-shadow(0 15px 25px rgba(0,0,0,0.4));"
                                onerror="this.onerror=null; this.src='/uploads/products/phone-a-1.jpg';"
                            >
                            <div class="mt-3 text-start">
                                <div class="badge bg-warning text-dark fw-bold mb-1">MỚI RA MẮT</div>
                                <h6 class="text-white mb-0 fw-bold">Gaming & High Performance</h6>
                                <p class="text-light small mb-0 opacity-75">Ưu đãi giảm giá tới 25% tuần này</p>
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
                            <h6 class="fw-bold mb-0 fs-6">Giao hàng 2H</h6>
                            <small class="text-muted">Nhanh chóng & an toàn</small>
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
                            <h6 class="fw-bold mb-0 fs-6">Hỗ trợ 24/7</h6>
                            <small class="text-muted">Kỹ thuật viên tư vấn</small>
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

            <!-- Lưới 8 sản phẩm (Desktop: 4 cột, Tablet: 2 cột, Mobile: 1 cột) -->
            <div class="row g-4">
                <?php if (!empty($featuredProducts)): ?>
                    <?php foreach ($featuredProducts as $product): ?>
                        <div class="col-12 col-md-6 col-lg-3">
                            <div class="product-card">
                                <!-- Badge "Mới" -->
                                <span class="product-badge-new">
                                    <i class="bi bi-lightning-charge-fill me-1"></i>Hot
                                </span>

                                <!-- Khung hình ảnh chuẩn -->
                                <div class="product-img-wrapper">
                                    <?php if (!empty($product['ImageFile'])): ?>
                                        <img
                                            src="/uploads/products/<?= htmlspecialchars($product['ImageFile']) ?>"
                                            alt="<?= htmlspecialchars($product['ProductName']) ?>"
                                            class="product-img"
                                            loading="lazy"
                                        >
                                    <?php else: ?>
                                        <!-- Placeholder SVG thanh lịch khi chưa có ảnh -->
                                        <div class="d-flex flex-column align-items-center justify-content-center text-muted">
                                            <i class="bi bi-image fs-1 opacity-50"></i>
                                            <span class="small mt-1">Chưa có ảnh</span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Nội dung thông tin sản phẩm -->
                                <div class="product-body">
                                    <span class="product-category">
                                        <?= htmlspecialchars($product['CategoryName']) ?>
                                    </span>

                                    <h3 class="product-title" title="<?= htmlspecialchars($product['ProductName']) ?>">
                                        <a href="/product-detail.php?id=<?= (int) $product['ProductID'] ?>" class="text-decoration-none text-dark">
                                            <?= htmlspecialchars($product['ProductName']) ?>
                                        </a>
                                    </h3>

                                    <?php $inStock = (int) $product['StockQuantity'] > 0; ?>
                                    <div class="product-stock<?= $inStock ? '' : ' out-of-stock' ?>">
                                        <span class="stock-indicator"></span>
                                        <span><?= $inStock ? 'Còn ' . (int) $product['StockQuantity'] . ' sản phẩm' : 'Hết hàng' ?></span>
                                    </div>

                                    <div class="product-price">
                                        <?= format_price($product['Price']) ?>
                                    </div>

                                    <!-- Nút thao tác -->
                                    <div class="product-actions">
                                        <!-- Form Thêm trực tiếp vào giỏ -->
                                        <form method="post" action="/cart.php" class="flex-grow-1">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="product_id" value="<?= (int) $product['ProductID'] ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <button
                                                type="submit"
                                                name="add_to_cart"
                                                class="btn btn-add-cart w-100"
                                                title="Thêm ngay vào giỏ hàng"
                                                <?= $inStock ? '' : 'disabled' ?>
                                            >
                                                <i class="bi bi-cart-plus"></i>
                                                <span>Thêm vào giỏ</span>
                                            </button>
                                        </form>

                                        <!-- Nút Xem chi tiết -->
                                        <a
                                            href="/product-detail.php?id=<?= (int) $product['ProductID'] ?>"
                                            class="btn btn-view-detail"
                                            title="Xem chi tiết sản phẩm"
                                        >
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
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
                        <h4 class="feature-title">Giao Hàng Siêu Tốc</h4>
                        <p class="feature-desc">
                            Vận chuyển nhanh chóng toàn quốc. Hỗ trợ giao hỏa tốc 2 giờ tại các thành phố lớn, đóng gói chống sốc an toàn chuyên nghiệp.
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
                        <h4 class="feature-title">Thanh Toán An Toàn</h4>
                        <p class="feature-desc">
                            Đa dạng hình thức thanh toán: Chuyển khoản, Thẻ tín dụng, Ví điện tử hoặc Thanh toán khi nhận hàng (COD), bảo mật dữ liệu tuyệt đối.
                        </p>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon-box">
                            <i class="bi bi-headset"></i>
                        </div>
                        <h4 class="feature-title">Hỗ Trợ Tận Tâm 24/7</h4>
                        <p class="feature-desc">
                            Đội ngũ tư vấn viên và kỹ thuật viên chuyên nghiệp luôn sẵn sàng hỗ trợ giải đáp mọi thắc mắc trước, trong và sau khi mua sắm.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================================
         5. SECTION KHUYẾN MÃI & ĐĂNG KÝ NHẬN TIN
         ======================================================== -->
    <section class="pb-5">
        <div class="container">
            <div class="newsletter-card">
                <div class="row align-items-center gy-4">
                    <div class="col-lg-7">
                        <div class="d-inline-flex align-items-center gap-2 bg-white bg-opacity-10 px-3 py-1 rounded-pill small fw-semibold text-warning mb-2">
                            <i class="bi bi-gift-fill"></i>
                            <span>ƯU ĐÃI ĐỘC QUYỀN</span>
                        </div>
                        <h3 class="newsletter-title">Nhận Voucher Giảm 10% Cho Đơn Hàng Đầu Tiên!</h3>
                        <p class="newsletter-subtitle mb-0">
                            Đăng ký nhận bản tin để không bỏ lỡ các đợt Flash Sale, mã giảm giá độc quyền và thông tin sản phẩm công nghệ mới nhất.
                        </p>
                    </div>
                    <div class="col-lg-5">
                        <form class="d-flex flex-column flex-sm-row gap-2" onsubmit="event.preventDefault(); alert('Cảm ơn bạn đã đăng ký! Mã ưu đãi WELCOME10 đã được gửi đến email của bạn.'); this.reset();">
                            <input
                                type="email"
                                class="form-control form-control-lg border-0 shadow-sm"
                                placeholder="Nhập email của bạn..."
                                required
                            >
                            <button type="submit" class="btn btn-accent btn-lg px-4 flex-shrink-0">
                                Đăng ký ngay
                            </button>
                        </form>
                        <small class="d-block mt-2 text-white-50 small">
                            <i class="bi bi-shield-lock me-1"></i>Chúng tôi cam kết bảo mật thông tin và không gửi thư rác.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php
$conn->close();
require_once '/var/www/src/includes/frontend/footer.php';
?>
