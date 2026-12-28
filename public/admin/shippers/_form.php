<?php
// Biểu mẫu dùng chung cho create.php và edit.php (không mở trực tiếp).
if (!isset($formTitle)) {
    http_response_code(404);
    exit;
}
?>
<div class="container mt-4">

    <h2 class="mb-4"><?= htmlspecialchars($formTitle) ?></h2>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label for="shipperName" class="form-label">Tên đơn vị giao hàng</label>
            <input
                type="text"
                class="form-control"
                id="shipperName"
                name="shipper_name"
                maxlength="100"
                value="<?= htmlspecialchars($shipperName) ?>"
                required
            >
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label">Số điện thoại (không bắt buộc)</label>
            <input
                type="tel"
                class="form-control"
                id="phone"
                name="phone"
                placeholder="Ví dụ: 0912345678 hoặc 19001234"
                value="<?= htmlspecialchars($phone) ?>"
            >
        </div>

        <button type="submit" class="btn btn-primary">Lưu</button>
        <a href="/admin/shippers/" class="btn btn-secondary">Hủy</a>

    </form>

</div>
