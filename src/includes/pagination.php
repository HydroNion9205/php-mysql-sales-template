<?php
/*
 * Phân trang dùng chung cho trang sản phẩm và các danh sách ở trang quản trị.
 */
const ADMIN_ITEMS_PER_PAGE = 20;

// Tính trang đang xem, tổng số trang và vị trí bắt đầu (OFFSET) từ ?page= trên URL
function paginate(int $totalItems, int $itemsPerPage): array
{
    $totalPages = max(1, (int) ceil($totalItems / $itemsPerPage));
    $page = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

    return [$page, $totalPages, ($page - 1) * $itemsPerPage];
}

// Đường dẫn tới một trang kết quả, giữ các điều kiện đang chọn và bỏ những ô để trống
function page_url(string $path, array $filters, int $page): string
{
    $filters = array_filter($filters, fn ($value) => $value !== '' && $value !== 0);

    return $path . '?' . http_build_query($filters + ['page' => $page]);
}

/*
 * Hiện các nút chuyển trang. Khi có nhiều trang, chỉ hiện trang đầu, trang cuối
 * và các trang gần trang đang xem.
 */
function render_pagination(string $path, array $filters, int $page, int $totalPages): void
{
    if ($totalPages <= 1) {
        return;
    }

    $previousNumber = 0;
    ?>
    <nav class="mt-4" aria-label="Phân trang">
        <ul class="pagination justify-content-center flex-wrap">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars(page_url($path, $filters, max(1, $page - 1))) ?>">
                    &laquo; Trước
                </a>
            </li>
            <?php for ($number = 1; $number <= $totalPages; $number++): ?>
                <?php
                if ($number !== 1 && $number !== $totalPages && abs($number - $page) > 2) {
                    continue;
                }
                ?>
                <?php if ($number > $previousNumber + 1): ?>
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                <?php endif; ?>
                <li class="page-item <?= $number === $page ? 'active' : '' ?>">
                    <a
                        class="page-link"
                        href="<?= htmlspecialchars(page_url($path, $filters, $number)) ?>"
                        <?= $number === $page ? 'aria-current="page"' : '' ?>
                    ><?= $number ?></a>
                </li>
                <?php $previousNumber = $number; ?>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars(page_url($path, $filters, min($totalPages, $page + 1))) ?>">
                    Sau &raquo;
                </a>
            </li>
        </ul>
    </nav>
    <?php
}

// Ghi nhớ danh sách đang xem để quay lại đúng trang và bộ lọc sau khi sửa hoặc xóa
function remember_list(string $path, array $filters, int $page): void
{
    $_SESSION['list_urls'][$path] = page_url($path, $filters, $page);
}

function list_url(string $path): string
{
    return $_SESSION['list_urls'][$path] ?? $path;
}
