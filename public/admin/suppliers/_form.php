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

        <?php foreach (SUPPLIER_FIELDS as $column => $field): ?>
            <?php $isRequired = $column === 'SupplierName'; ?>
            <div class="mb-3">
                <label for="<?= $column ?>" class="form-label">
                    <?= $field['label'] ?><?= $isRequired ? '' : ' (không bắt buộc)' ?>
                </label>
                <input
                    type="<?= $column === 'Phone' ? 'tel' : 'text' ?>"
                    class="form-control"
                    id="<?= $column ?>"
                    name="<?= $column ?>"
                    maxlength="<?= $field['max'] ?>"
                    value="<?= htmlspecialchars($supplier[$column] ?? '') ?>"
                    <?= $isRequired ? 'required' : '' ?>
                >
            </div>
        <?php endforeach; ?>

        <button type="submit" class="btn btn-primary">Lưu</button>
        <a href="/admin/suppliers/" class="btn btn-secondary">Hủy</a>

    </form>

</div>
