<?php
/*
 * Hiển thị giá tiền thống nhất ở mọi trang, ví dụ 8.500.000 đ.
 * Khoảng trắng không ngắt dòng giữ ký hiệu đ nằm cùng dòng với số tiền.
 */
function format_price(float $amount): string
{
    return number_format($amount, 0, ',', '.') . "\u{00A0}đ";
}
