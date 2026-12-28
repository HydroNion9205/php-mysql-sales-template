<?php
require_once '/var/www/src/includes/order.php';
require_once '/var/www/src/includes/format.php';

/*
 * Thông tin giao hàng và danh sách sản phẩm của một đơn.
 * Dùng chung cho trang đặt hàng thành công và trang xem lại đơn.
 */
function render_order_info(array $order, array $orderItems): void
{
    ?>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5 mb-3">Thông tin đơn hàng</h2>
            <p>
                <strong>Khách hàng:</strong>
                <?= htmlspecialchars($order['CustomerName']) ?>
            </p>
            <p>
                <strong>Số điện thoại:</strong>
                <?= htmlspecialchars($order['Phone'] ?? '') ?>
            </p>
            <p>
                <strong>Địa chỉ:</strong>
                <?= htmlspecialchars($order['Address'] ?? '') ?>
            </p>
            <p>
                <strong>Ngày đặt:</strong>
                <?= htmlspecialchars(format_order_date($order['OrderDate'])) ?>
            </p>
            <?php if (!in_array($order['Status'], ['Completed', 'Cancelled'], true)): ?>
                <p>
                    <strong>Dự kiến giao:</strong>
                    <?= delivery_estimate($order['OrderDate']) ?>
                </p>
            <?php endif; ?>
            <p>
                <strong>Thanh toán:</strong>
                Tiền mặt khi nhận hàng (COD)
            </p>
            <?php if ($order['ShipperName'] !== null): ?>
                <p>
                    <strong>Đơn vị giao hàng:</strong>
                    <?= htmlspecialchars($order['ShipperName']) ?>
                    <?= $order['ShipperPhone'] ? '(' . htmlspecialchars($order['ShipperPhone']) . ')' : '' ?>
                </p>
            <?php endif; ?>
            <p class="mb-0">
                <strong>Trạng thái:</strong>
                <?= order_status_badge($order['Status']) ?>
            </p>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5 mb-3">Chi tiết sản phẩm</h2>
            <ul class="list-group list-group-flush">
                <?php foreach ($orderItems as $item): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <div class="fw-semibold"><?= htmlspecialchars($item['ProductName']) ?></div>
                            <div class="text-muted small">Mã: <?= htmlspecialchars($item['ProductCode']) ?></div>
                            <div class="text-muted small">
                                <?= format_price($item['UnitPrice']) ?> × <?= (int) $item['Quantity'] ?>
                            </div>
                        </div>
                        <div class="flex-shrink-0"><?= format_price($item['Subtotal']) ?></div>
                    </li>
                <?php endforeach; ?>
                <li class="list-group-item px-0 d-flex justify-content-between gap-3">
                    <span>Phí giao hàng</span>
                    <span class="flex-shrink-0">Miễn phí</span>
                </li>
                <li class="list-group-item px-0 d-flex justify-content-between gap-3 fw-bold">
                    <span>Tổng cộng</span>
                    <span class="flex-shrink-0"><?= format_price($order['TotalAmount']) ?></span>
                </li>
            </ul>
        </div>
    </div>
    <?php
}
