<?php
require_once __DIR__ . '/format.php';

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

/*
 * Đọc giỏ hàng kèm thông tin mới nhất từ CSDL. Sản phẩm ngừng bán hoặc hết hàng bị bỏ
 * khỏi giỏ, số lượng vượt tồn kho được hạ xuống; 'notices' cho khách biết các thay đổi này.
 */
function load_cart(mysqli $conn): array
{
    $items = [];
    $notices = [];
    $total = 0;

    $stmt = $conn->prepare("
        SELECT
            p.ProductID,
            p.ProductCode,
            p.ProductName,
            p.Price,
            p.StockQuantity,
            p.IsActive,
            (
                SELECT pi.ImageFile
                FROM product_images pi
                WHERE pi.ProductID = p.ProductID
                  AND pi.IsPrimary = 1
                LIMIT 1
            ) AS ImageFile
        FROM products p
        WHERE p.ProductID = ?
    ");

    foreach ($_SESSION['cart'] ?? [] as $productID => $quantity) {
        $stmt->bind_param('i', $productID);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();

        if (!$product || (int) $product['IsActive'] !== 1) {
            unset($_SESSION['cart'][$productID]);
            $notices[] = $product
                ? "\"{$product['ProductName']}\" đã ngừng bán nên được bỏ khỏi giỏ hàng."
                : 'Một sản phẩm không còn tồn tại nên được bỏ khỏi giỏ hàng.';
            continue;
        }

        $quantity = (int) $quantity;
        $stockQuantity = (int) $product['StockQuantity'];

        if ($stockQuantity <= 0) {
            unset($_SESSION['cart'][$productID]);
            $notices[] = "\"{$product['ProductName']}\" đã hết hàng nên được bỏ khỏi giỏ hàng.";
            continue;
        }

        if ($quantity > $stockQuantity) {
            $notices[] = "\"{$product['ProductName']}\" chỉ còn $stockQuantity trong kho"
                . " nên số lượng được giảm từ $quantity xuống $stockQuantity.";
            $quantity = $stockQuantity;
            $_SESSION['cart'][$productID] = $quantity;
        }

        $product['Quantity'] = $quantity;
        $product['Subtotal'] = (float) $product['Price'] * $quantity;
        $items[] = $product;
        $total += $product['Subtotal'];
    }
    $stmt->close();

    return ['items' => $items, 'total' => $total, 'notices' => $notices];
}

/*
 * Đổi số lượng một sản phẩm trong giỏ, giữ trong khoảng từ 1 đến số tồn kho.
 * Trả về giá đã tính lại để trang giỏ hàng hiện ngay. 'reload' là true khi giỏ hàng đã
 * thay đổi ngoài sản phẩm này (hết hàng, ngừng bán, xóa ở thẻ khác) nên cần tải lại trang.
 */
function update_cart_quantity(mysqli $conn, int $productID, int $quantity): array
{
    $cart = load_cart($conn);
    $item = null;
    foreach ($cart['items'] as $cartItem) {
        if ((int) $cartItem['ProductID'] === $productID) {
            $item = $cartItem;
        }
    }

    if ($item !== null) {
        $stockQuantity = (int) $item['StockQuantity'];
        $newQuantity = max(1, min($quantity, $stockQuantity));
        $subtotal = (float) $item['Price'] * $newQuantity;
        $_SESSION['cart'][$productID] = $newQuantity;
    }

    if ($item === null || $cart['notices']) {
        $_SESSION['flash_cart'] = [
            'type' => 'warning',
            'text' => $cart['notices']
                ? implode(' ', $cart['notices'])
                : 'Sản phẩm này không còn trong giỏ hàng.',
        ];

        return ['reload' => true];
    }

    $message = null;
    if ($quantity < 1) {
        $message = "Số lượng ít nhất là 1. Muốn bỏ \"{$item['ProductName']}\", hãy bấm \"Xóa\".";
    } elseif ($quantity >= $stockQuantity) {
        $message = "\"{$item['ProductName']}\" đã đạt số lượng tối đa vì kho chỉ còn $stockQuantity sản phẩm.";
    }

    return [
        'quantity' => $newQuantity,
        'stock' => $stockQuantity,
        'subtotal' => format_price($subtotal),
        'total' => format_price($cart['total'] - $item['Subtotal'] + $subtotal),
        'count' => array_sum($_SESSION['cart']),
        'message' => $message,
    ];
}
