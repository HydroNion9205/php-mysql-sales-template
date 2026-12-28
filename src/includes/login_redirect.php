<?php
/*
 * Quay lại trang đang xem sau khi đăng nhập, truyền qua ?next= trên URL.
 */

/*
 * Trang cần quay lại, hoặc chuỗi rỗng nếu không có.
 * Chỉ nhận đường dẫn trong web này, để không ai gửi được liên kết đăng nhập
 * chuyển khách sang trang giả mạo. Trình duyệt coi "//" và "/\" là địa chỉ web khác.
 */
function next_path(): string
{
    $next = $_GET['next'] ?? '';

    if (!is_string($next)
        || !preg_match('~^/(?!/)[^\\\\\x00-\x1F]*$~D', $next)
        || str_starts_with($next, '/logout.php')) {
        return '';
    }

    return $next;
}

// Thêm ?next= vào đường dẫn trang đăng nhập hoặc đăng ký
function with_next(string $path, string $next): string
{
    if ($next === '') {
        return $path;
    }

    return $path . (str_contains($path, '?') ? '&' : '?') . 'next=' . rawurlencode($next);
}
