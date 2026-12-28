<?php
/*
 * Tạo mẫu tìm kiếm "có chứa" cho LIKE.
 * Các ký tự %, _ và \ do người dùng nhập được tìm đúng nghĩa đen.
 */
function like_pattern(string $keyword): string
{
    return '%' . addcslashes($keyword, '%_\\') . '%';
}
