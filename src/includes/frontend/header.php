<?php require_once '/var/www/src/includes/asset.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle ?? 'Cửa Hàng Của Tôi - Thiết Bị Công Nghệ Chính Hãng') ?></title>

    <!-- Các thư viện nằm trong assets/vendor để trang vẫn chạy khi không có mạng -->
    <!-- Phông chữ Be Vietnam Pro (hỗ trợ tiếng Việt đầy đủ) -->
    <link href="/assets/vendor/be-vietnam-pro/be-vietnam-pro.css" rel="stylesheet">

    <!-- Bootstrap 5.3.8 CSS -->
    <link
        href="/assets/vendor/bootstrap/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons 1.11.3 -->
    <link
        rel="stylesheet"
        href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css"
    >

    <!-- Custom CSS (CSS Variables, Typography, Theme) -->
    <link rel="stylesheet" href="<?= asset_url('/assets/css/custom.css') ?>">

    <!-- Bootstrap 5.3.8 JS Bundle -->
    <script
        src="/assets/vendor/bootstrap/bootstrap.bundle.min.js">
    </script>

    <!-- Thông báo tiếng Việt cho các ô nhập chưa hợp lệ -->
    <script src="<?= asset_url('/assets/js/form-messages.js') ?>" defer></script>

    <!-- Thêm vào giỏ hàng mà không rời trang đang xem -->
    <script src="<?= asset_url('/assets/js/add-to-cart.js') ?>" defer></script>
</head>
<body>
