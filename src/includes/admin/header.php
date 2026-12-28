<?php require_once '/var/www/src/includes/asset.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= htmlspecialchars($pageTitle ?? 'Quản lý bán hàng') ?></title>

    <link
        href="/assets/vendor/bootstrap/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css"
    >

    <script
        src="/assets/vendor/bootstrap/bootstrap.bundle.min.js">
    </script>

    <script src="<?= asset_url('/assets/js/form-messages.js') ?>" defer></script>
</head>

<body class="d-flex flex-column min-vh-100">

<div class="px-3 py-2 py-md-3 bg-primary text-white text-center">
    <h1 class="h4 mb-0">Hệ thống quản lý bán hàng</h1>
    <p class="small mb-0">Phát triển ứng dụng Web mã nguồn mở</p>
</div>
