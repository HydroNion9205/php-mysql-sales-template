<?php
const PHONE_ERROR_MESSAGE = 'Số điện thoại không hợp lệ. Ví dụ đúng: 0912345678.';

/*
 * Chuẩn hóa số điện thoại Việt Nam về dạng bắt đầu bằng 0.
 * Chấp nhận khoảng trắng, dấu chấm, gạch ngang, ngoặc và đầu số +84.
 * Trả về null nếu không phải số di động (10 số) hoặc số cố định (11 số).
 */
function normalize_phone(string $phone): ?string
{
    $phone = preg_replace('/[\s.\-()]+/', '', $phone);
    $phone = preg_replace('/^\+?84/', '0', $phone);

    return preg_match('/^0(?:[35789]\d{8}|2\d{9})$/D', $phone) ? $phone : null;
}

/*
 * Như normalize_phone() nhưng nhận thêm số tổng đài 1800 và 1900,
 * dùng cho đơn vị giao hàng và nhà cung cấp.
 */
function normalize_business_phone(string $phone): ?string
{
    $hotline = preg_replace('/[\s.\-()]+/', '', $phone);

    return preg_match('/^1[89]00\d{4,6}$/D', $hotline) ? $hotline : normalize_phone($phone);
}

/*
 * Kiểm tra mật khẩu mới, dùng cho đăng ký và đổi mật khẩu.
 * Trả về thông báo lỗi, hoặc chuỗi rỗng nếu hợp lệ.
 */
function new_password_error(string $password, string $confirmPassword): string
{
    if (preg_match('/^\s+$/u', $password)) {
        return 'Mật khẩu không được chỉ gồm khoảng trắng.';
    }
    if (mb_strlen($password) < 6) {
        return 'Mật khẩu phải có ít nhất 6 ký tự.';
    }
    if ($password !== $confirmPassword) {
        return 'Mật khẩu xác nhận không khớp.';
    }

    return '';
}

/*
 * Kiểm tra dữ liệu sản phẩm có vừa với các cột trong bảng products không.
 * Trả về thông báo lỗi, hoặc chuỗi rỗng nếu hợp lệ.
 */
function product_limit_error(
    string $productCode,
    string $productName,
    string $description,
    string $unit,
    float $price,
    int $stockQuantity
): string {
    if (mb_strlen($productCode) > 50) {
        return 'Mã sản phẩm tối đa 50 ký tự.';
    }
    if (mb_strlen($productName) > 255) {
        return 'Tên sản phẩm tối đa 255 ký tự.';
    }
    // Cột TEXT giới hạn theo byte, không theo số ký tự
    if (strlen($description) > 65535) {
        return 'Mô tả sản phẩm quá dài.';
    }
    if (mb_strlen($unit) > 20) {
        return 'Đơn vị tính tối đa 20 ký tự.';
    }
    if ($price > 9999999999.99) {
        return 'Giá sản phẩm phải nhỏ hơn 10 tỷ đồng.';
    }
    if ($stockQuantity > 2147483647) {
        return 'Số lượng tồn kho quá lớn.';
    }

    return '';
}
