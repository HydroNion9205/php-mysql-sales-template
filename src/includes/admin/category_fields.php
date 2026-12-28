<?php
/*
 * Kiểm tra dữ liệu danh mục cho trang thêm và sửa.
 * $categoryId là mã danh mục đang sửa, hoặc 0 khi thêm mới.
 * Trả về thông báo lỗi, hoặc chuỗi rỗng nếu hợp lệ.
 */
function category_input_error(
    mysqli $conn,
    string $categoryName,
    string $description,
    int $categoryId = 0
): string {
    if ($categoryName === '') {
        return 'Vui lòng nhập tên danh mục.';
    }
    if (mb_strlen($categoryName) > 200) {
        return 'Tên danh mục tối đa 200 ký tự.';
    }
    // Cột TEXT giới hạn theo byte, không theo số ký tự
    if (strlen($description) > 65535) {
        return 'Mô tả danh mục quá dài.';
    }

    // So sánh không phân biệt hoa thường nhưng có phân biệt dấu tiếng Việt
    $stmt = $conn->prepare('
        SELECT 1
        FROM categories
        WHERE CategoryName = ? COLLATE utf8mb4_0900_as_ci
          AND CategoryID <> ?
        LIMIT 1
    ');
    $stmt->bind_param('si', $categoryName, $categoryId);
    $stmt->execute();
    $nameExists = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    return $nameExists ? 'Danh mục "' . $categoryName . '" đã tồn tại. Vui lòng chọn tên khác.' : '';
}
