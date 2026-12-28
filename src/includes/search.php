<?php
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
