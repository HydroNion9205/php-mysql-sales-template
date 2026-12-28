<?php
// Tên hiển thị của các trạng thái đơn hàng lưu trong cột orders.Status
const ORDER_STATUS_LABELS = [
    'Pending'   => 'Chờ xử lý',
    'Confirmed' => 'Đã xác nhận',
    'Shipping'  => 'Đang giao',
    'Completed' => 'Hoàn thành',
    'Cancelled' => 'Đã hủy'
];

function order_status_label(string $status): string
{
    return ORDER_STATUS_LABELS[$status] ?? $status;
}

// Đổi ngày giờ từ CSDL sang dạng ngày/tháng/năm giờ:phút
function format_order_date(string $orderDate): string
{
    return date('d/m/Y H:i', strtotime($orderDate));
}
