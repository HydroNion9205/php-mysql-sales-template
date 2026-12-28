<?php
require_once '/var/www/src/includes/validation.php';

/*
 * Các ô trong form nhà cung cấp, theo đúng tên và độ dài cột của bảng suppliers.
 */
const SUPPLIER_FIELDS = [
    'SupplierName' => ['label' => 'Tên nhà cung cấp', 'max' => 200],
    'ContactName'  => ['label' => 'Người liên hệ', 'max' => 100],
    'Phone'        => ['label' => 'Số điện thoại', 'max' => 20],
    'Address'      => ['label' => 'Địa chỉ', 'max' => 200],
    'City'         => ['label' => 'Thành phố', 'max' => 100],
    'PostalCode'   => ['label' => 'Mã bưu chính', 'max' => 20],
    'Country'      => ['label' => 'Quốc gia', 'max' => 100]
];

/*
 * Đọc dữ liệu form vừa gửi, bỏ khoảng trắng thừa ở hai đầu.
 */
function read_supplier_input(): array
{
    $supplier = [];

    foreach (SUPPLIER_FIELDS as $column => $field) {
        $supplier[$column] = trim($_POST[$column] ?? '');
    }

    return $supplier;
}

/*
 * Trả về thông báo lỗi, hoặc chuỗi rỗng nếu hợp lệ.
 */
function supplier_input_error(array $supplier): string
{
    if ($supplier['SupplierName'] === '') {
        return 'Vui lòng nhập tên nhà cung cấp.';
    }

    foreach (SUPPLIER_FIELDS as $column => $field) {
        if (mb_strlen($supplier[$column]) > $field['max']) {
            return $field['label'] . ' tối đa ' . $field['max'] . ' ký tự.';
        }
    }

    if ($supplier['Phone'] !== '' && normalize_business_phone($supplier['Phone']) === null) {
        return 'Số điện thoại không hợp lệ. Ví dụ đúng: 0912345678 hoặc 19001234.';
    }

    return '';
}

/*
 * Chuyển dữ liệu form thành giá trị lưu vào CSDL, theo thứ tự của SUPPLIER_FIELDS.
 */
function supplier_db_values(array $supplier): array
{
    if ($supplier['Phone'] !== '') {
        $supplier['Phone'] = normalize_business_phone($supplier['Phone']);
    }

    return array_map(
        fn (string $value): ?string => $value === '' ? null : $value,
        array_values($supplier)
    );
}
