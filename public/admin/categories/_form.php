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
            <label for="categoryName" class="form-label">Tên danh mục</label>
            <input
                type="text"
                class="form-control"
                id="categoryName"
                name="category_name"
                maxlength="200"
                value="<?= htmlspecialchars($categoryName) ?>"
                required
            >
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Mô tả</label>
            <textarea
                class="form-control"
                id="description"
                name="description"
                rows="3"
            ><?= htmlspecialchars($description) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Lưu</button>
        <a href="/admin/categories/" class="btn btn-secondary">Hủy</a>

    </form>

</div>
