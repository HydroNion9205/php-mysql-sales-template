<?php
// Tên hiển thị của các trạng thái đơn hàng lưu trong cột orders.Status
const ORDER_STATUS_LABELS = [
    'Pending'   => 'Chờ xử lý',
    'Confirmed' => 'Đã xác nhận',
    'Shipping'  => 'Đang giao',
    'Completed' => 'Hoàn thành',
    'Cancelled' => 'Đã hủy'
];

// Màu nhãn của từng trạng thái (lớp CSS của Bootstrap)
const ORDER_STATUS_BADGES = [
    'Pending'   => 'bg-warning text-dark',
    'Confirmed' => 'bg-primary',
    'Shipping'  => 'bg-info text-dark',
    'Completed' => 'bg-success',
    'Cancelled' => 'bg-secondary'
];

// Số ngày giao hàng dự kiến, tính từ ngày đặt
const DELIVERY_MIN_DAYS = 2;
const DELIVERY_MAX_DAYS = 4;

function order_status_label(string $status): string
{
    return ORDER_STATUS_LABELS[$status] ?? $status;
}

// Nhãn màu hiển thị trạng thái đơn hàng
function order_status_badge(string $status): string
{
    return '<span class="badge ' . (ORDER_STATUS_BADGES[$status] ?? 'bg-secondary') . '">'
        . htmlspecialchars(order_status_label($status)) . '</span>';
}

// Đổi ngày giờ từ CSDL sang dạng ngày/tháng/năm giờ:phút
function format_order_date(string $orderDate): string
{
    return date('d/m/Y H:i', strtotime($orderDate));
}

/*
 * Khoảng ngày giao hàng dự kiến của một đơn, hoặc của đơn đặt ngay bây giờ.
 * Ghi rõ múi giờ vì PHP mặc định dùng UTC, từ 0 đến 7 giờ sáng sẽ lệch một ngày.
 */
function delivery_estimate(string $orderDate = 'now'): string
{
    $orderedAt = new DateTimeImmutable($orderDate, new DateTimeZone('Asia/Ho_Chi_Minh'));

    return 'từ ' . $orderedAt->modify('+' . DELIVERY_MIN_DAYS . ' days')->format('d/m/Y')
        . ' đến ' . $orderedAt->modify('+' . DELIVERY_MAX_DAYS . ' days')->format('d/m/Y');
}

/*
 * Lấy thông tin một đơn hàng, trả về null nếu không có.
 * Hàm này không kiểm tra người xem, trang gọi hàm phải tự kiểm tra đơn thuộc về ai.
 */
function get_order(mysqli $conn, int $orderID): ?array
{
    $stmt = $conn->prepare("
        SELECT
            o.OrderID,
            o.OrderDate,
            o.TotalAmount,
            o.Status,
            o.CustomerID,
            c.CustomerName,
            COALESCE(o.ShippingPhone, c.Phone) AS Phone,
            COALESCE(o.ShippingAddress, c.Address) AS Address,
            s.ShipperName,
            s.Phone AS ShipperPhone
        FROM orders o
        JOIN customers c ON c.CustomerID = o.CustomerID
        LEFT JOIN shippers s ON s.ShipperID = o.ShipperID
        WHERE o.OrderID = ?
    ");
    $stmt->bind_param('i', $orderID);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $order ?: null;
}

// Lấy các sản phẩm trong một đơn hàng, kèm thành tiền của từng dòng
function get_order_items(mysqli $conn, int $orderID): array
{
    $stmt = $conn->prepare("
        SELECT
            od.Quantity,
            od.UnitPrice,
            od.Quantity * od.UnitPrice AS Subtotal,
            p.ProductCode,
            p.ProductName
        FROM orderdetail od
        JOIN products p ON p.ProductID = od.ProductID
        WHERE od.OrderID = ?
        ORDER BY od.OrderDetailID
    ");
    $stmt->bind_param('i', $orderID);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $items;
}
