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
