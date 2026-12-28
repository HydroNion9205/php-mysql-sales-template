<?php
/*
 * Thêm sản phẩm vào giỏ hàng, không vượt quá số lượng tồn kho.
 * Trả về kiểu thông báo ('info' hoặc 'warning') và nội dung để báo đúng
 * số lượng thực sự được thêm.
 */
function add_to_cart(int $productID, string $productName, int $quantity, int $stockQuantity): array
{
    if ($stockQuantity <= 0) {
        return [
            'type' => 'warning',
            'text' => "Sản phẩm \"$productName\" hiện đã hết hàng.",
        ];
    }

    $currentQuantity = (int) ($_SESSION['cart'][$productID] ?? 0);
    $available = max(0, $stockQuantity - $currentQuantity);
    $added = min($quantity, $available);

    $_SESSION['cart'][$productID] = min($currentQuantity + $added, $stockQuantity);

    if ($added === $quantity) {
        return [
            'type' => 'info',
            'text' => "Đã thêm \"$productName\" vào giỏ hàng.",
        ];
    }

    if ($added === 0) {
        return [
            'type' => 'warning',
            'text' => "Không thể thêm \"$productName\": kho còn $stockQuantity sản phẩm"
                . ' và giỏ hàng đã có đủ số này.',
        ];
    }

    return [
        'type' => 'warning',
        'text' => "Chỉ thêm được $added sản phẩm \"$productName\" vì kho còn $stockQuantity."
            . " Giỏ hàng hiện có $stockQuantity.",
    ];
}
