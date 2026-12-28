<?php
require_once '/var/www/src/includes/format.php';

/*
 * Thẻ sản phẩm dùng chung cho trang chủ và trang sản phẩm.
 * $badge là nhãn ở góc ảnh, ví dụ "Hot". Để trống thì không hiện nhãn.
 * products-api.php dựng cùng kiểu thẻ này bằng JavaScript, nên sửa ở đây thì sửa cả ở đó.
 */
function render_product_card(array $product, string $badge = ''): void
{
    $productName = htmlspecialchars($product['ProductName']);
    $detailUrl = '/product-detail.php?id=' . (int) $product['ProductID'];
    $stock = (int) $product['StockQuantity'];
    $inStock = $stock > 0;
    ?>
    <div class="product-card">
        <?php if ($badge !== ''): ?>
            <span class="product-badge-new">
                <i class="bi bi-lightning-charge-fill me-1"></i><?= htmlspecialchars($badge) ?>
            </span>
        <?php endif; ?>

        <!-- Khung hình ảnh chuẩn -->
        <div class="product-img-wrapper">
            <?php if (!empty($product['ImageFile'])): ?>
                <img
                    src="/uploads/products/<?= htmlspecialchars($product['ImageFile']) ?>"
                    alt="<?= $productName ?>"
                    class="product-img"
                    loading="lazy"
                >
            <?php else: ?>
                <div class="d-flex flex-column align-items-center justify-content-center text-muted">
                    <i class="bi bi-image fs-1 opacity-50"></i>
                    <span class="small mt-1">Chưa có ảnh</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Nội dung thông tin sản phẩm -->
        <div class="product-body">
            <div class="d-flex justify-content-between gap-2">
                <span class="product-category"><?= htmlspecialchars($product['CategoryName']) ?></span>
                <span class="product-code">Mã: <?= htmlspecialchars($product['ProductCode']) ?></span>
            </div>

            <h3 class="product-title" title="<?= $productName ?>">
                <a href="<?= $detailUrl ?>" class="text-decoration-none text-dark"><?= $productName ?></a>
            </h3>

            <div class="product-stock<?= $inStock ? '' : ' out-of-stock' ?>">
                <span class="stock-indicator"></span>
                <span><?= $inStock ? 'Còn ' . $stock . ' sản phẩm' : 'Hết hàng' ?></span>
            </div>

            <div class="product-price"><?= format_price($product['Price']) ?></div>

            <!-- Nút thao tác -->
            <div class="product-actions">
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
                <a href="<?= $detailUrl ?>" class="btn btn-view-detail" title="Xem chi tiết sản phẩm">
                    <i class="bi bi-eye"></i>
                </a>
            </div>
        </div>
    </div>
    <?php
}
