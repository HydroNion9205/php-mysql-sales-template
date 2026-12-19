<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/*
 * Chống CSRF: mỗi phiên có một token ngẫu nhiên.
 * Mọi form POST phải gửi kèm token này qua csrf_field().
 */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_token(): string
{
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token()) . '">';
}

/*
 * Kiểm tra token cho mọi request POST.
 * Tệp này được nạp ở đầu mọi trang nên kiểm tra tập trung tại đây.
 */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($postedToken) || !hash_equals(csrf_token(), $postedToken)) {
        http_response_code(400);
        header('Content-Type: text/html; charset=utf-8');

        // POST rỗng thường do tổng dung lượng file vượt post_max_size
        $message = empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])
            ? 'Dữ liệu gửi lên quá lớn (tổng dung lượng file vượt giới hạn máy chủ).'
            : 'Phiên làm việc đã hết hạn hoặc yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.';

        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Yêu cầu không hợp lệ</title></head>'
            . '<body style="font-family:sans-serif;padding:2rem"><p>' . htmlspecialchars($message) . '</p>'
            . '<p><a href="javascript:history.back()">Quay lại</a></p></body></html>';
        exit;
    }
}
