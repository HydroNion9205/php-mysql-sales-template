<?php
/*
 * Các hàm lưu ảnh sản phẩm, dùng cho trang thêm và trang sửa sản phẩm.
 * Mỗi sản phẩm có bao nhiêu ảnh cũng được, chỉ giới hạn số ảnh trong một lần gửi.
 * Khi đổi hai giới hạn dưới đây, đổi cả giới hạn của PHP trong docker/php/Dockerfile.
 */
const PRODUCT_IMAGE_DIR = '/var/www/html/uploads/products/';
const PRODUCT_IMAGE_MAX_SIZE = 2 * 1024 * 1024; // 2 MB
const PRODUCT_IMAGE_MAX_UPLOAD = 20;

/*
 * Kiểm tra các ảnh được gửi lên từ ô chọn nhiều file.
 * Trả về mảng rỗng nếu không chọn ảnh nào, ném RuntimeException nếu có ảnh không hợp lệ.
 */
function read_uploaded_images(?array $files): array
{
    if (!$files || !is_array($files['name'] ?? null)) {
        return [];
    }

    $extensionMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $images = [];

    foreach ($files['error'] as $i => $uploadError) {
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if (
            in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || $files['size'][$i] > PRODUCT_IMAGE_MAX_SIZE
        ) {
            throw new RuntimeException('Mỗi ảnh chỉ được có kích thước tối đa 2 MB.');
        }

        if ($uploadError !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Có lỗi xảy ra khi upload ảnh.');
        }

        $mimeType = $finfo->file($files['tmp_name'][$i]);

        if (!isset($extensionMap[$mimeType])) {
            throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.');
        }

        $images[] = [
            'tmp_name'  => $files['tmp_name'][$i],
            'file_name' => 'product-' . bin2hex(random_bytes(8)) . '.' . $extensionMap[$mimeType]
        ];
    }

    if (count($images) > PRODUCT_IMAGE_MAX_UPLOAD) {
        throw new RuntimeException('Mỗi lần chỉ được thêm tối đa ' . PRODUCT_IMAGE_MAX_UPLOAD . ' ảnh.');
    }

    return $images;
}

/*
 * Lưu các ảnh đã kiểm tra vào thư mục và bảng product_images.
 * Nơi gọi phải mở transaction trước và tự commit hoặc rollback.
 */
function add_product_images(mysqli $conn, int $productID, string $productName, array $images): void
{
    // Xác định số lượng ảnh hiện có và SortOrder tiếp theo
    $stmtImageState = $conn->prepare("
        SELECT
            COUNT(*) AS ImageCount,
            COALESCE(MAX(SortOrder), 0) AS MaxSortOrder
        FROM product_images
        WHERE ProductID = ?
    ");
    $stmtImageState->bind_param('i', $productID);
    $stmtImageState->execute();
    $imageState = $stmtImageState->get_result()->fetch_assoc();
    $stmtImageState->close();

    $imageCount = (int) $imageState['ImageCount'];
    $nextSortOrder = (int) $imageState['MaxSortOrder'] + 1;

    $movedFiles = [];

    try {
        $stmtInsertImage = $conn->prepare("
            INSERT INTO product_images
                (ProductID, ImageFile, AltText, IsPrimary, SortOrder)
            VALUES (?, ?, ?, ?, ?)
        ");

        foreach ($images as $index => $image) {
            $destination = PRODUCT_IMAGE_DIR . $image['file_name'];

            if (!move_uploaded_file($image['tmp_name'], $destination)) {
                throw new RuntimeException('Không thể lưu một trong các ảnh.');
            }

            $movedFiles[] = $destination;

            // Quy tắc: Nếu sản phẩm chưa có ảnh nào thì ảnh mới đầu tiên là ảnh chính
            $isPrimary = ($imageCount === 0 && $index === 0) ? 1 : 0;
            $sortOrder = $nextSortOrder + $index;
            $altText = $productName . ($isPrimary === 1 ? ' - ảnh chính' : ' - ảnh ' . $sortOrder);
            $altText = mb_substr($altText, 0, 255);

            $stmtInsertImage->bind_param(
                'issii',
                $productID,
                $image['file_name'],
                $altText,
                $isPrimary,
                $sortOrder
            );
            $stmtInsertImage->execute();
        }

        $stmtInsertImage->close();
    } catch (Throwable $e) {
        // Dọn dẹp file vật lý nếu không lưu được vào CSDL
        foreach ($movedFiles as $movedFile) {
            if (file_exists($movedFile)) {
                unlink($movedFile);
            }
        }

        throw $e;
    }
}
