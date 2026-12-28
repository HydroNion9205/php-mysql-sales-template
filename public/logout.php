<?php
require_once '/var/www/src/config/session.php';

/*
 * Xóa toàn bộ dữ liệu phiên, kể cả giỏ hàng và các đơn vừa đặt,
 * để người dùng sau trên cùng máy không xem được.
 */
$_SESSION = [];
session_regenerate_id(true);

header('Location: /');
exit;
