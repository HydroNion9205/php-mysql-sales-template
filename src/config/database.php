<?php

$host = 'db';
$database = getenv('MYSQL_DATABASE');
$username = getenv('MYSQL_USER');
$password = getenv('MYSQL_PASSWORD');

/*
 * Từ PHP 8.1, mysqli ném mysqli_sql_exception khi lỗi
 * nên phải bắt ngoại lệ thay vì kiểm tra $conn->connect_error.
 */
try {
    $conn = new mysqli(
        $host,
        $username,
        $password,
        $database
    );
} catch (mysqli_sql_exception $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Lỗi kết nối</title></head>'
        . '<body style="font-family:sans-serif;padding:2rem">'
        . '<p>Không kết nối được cơ sở dữ liệu. Nếu vừa chạy <code>docker compose up</code>, '
        . 'hãy đợi MySQL khởi động xong (khoảng 30 giây) rồi tải lại trang.</p></body></html>';
    exit;
}

$conn->set_charset('utf8mb4');
