<?php
require_once '/var/www/src/includes/validation.php';

// Bảng so sánh bỏ qua dấu và chữ hoa, coi "đ" giống "d": "dien thoai" khớp "Điện thoại"
const SEARCH_COLLATION = 'utf8mb4_0900_ai_ci';

/*
 * Tạo mẫu tìm kiếm "có chứa" cho LIKE.
 * Các ký tự %, _ và \ do người dùng nhập được tìm đúng nghĩa đen.
 */
function like_pattern(string $keyword): string
{
    return '%' . addcslashes($keyword, '%_\\') . '%';
}

/*
 * Mẫu tìm số điện thoại. Số được lưu liền nhau và bắt đầu bằng 0,
 * nên bỏ dấu cách, dấu chấm và đổi +84 thành 0 trước khi tìm.
 */
function phone_like_pattern(string $keyword): string
{
    $digits = preg_replace('/[\s.\-()]+/', '', $keyword);

    return like_pattern(normalize_phone($keyword) ?? ($digits !== '' ? $digits : $keyword));
}
