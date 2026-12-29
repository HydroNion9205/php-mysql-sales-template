<?php
/*
 * Địa chỉ giao hàng gồm: tỉnh/thành phố, xã/phường (chọn trong danh sách),
 * ấp/khóm/khu phố và địa chỉ chi tiết (khách tự nhập).
 * Bốn phần được ghép thành một dòng tối đa 200 ký tự để lưu vào cột Address, ví dụ:
 * "12 Lê Lợi, Khóm 1, Phường Long Châu, Tỉnh Vĩnh Long".
 */
const ADDRESS_DATA_URL = '/assets/vendor/vietnam-address/vietnam-address.json';
const ADDRESS_HAMLET_MAX = 45;
const ADDRESS_DETAIL_MAX = 100;

// Danh sách tỉnh, mỗi tỉnh gồm code, type, name và wards ([mã, tên])
function address_provinces(): array
{
    static $provinces = null;

    return $provinces ??= json_decode(
        file_get_contents('/var/www/html' . ADDRESS_DATA_URL),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
}

function find_province(string $code): ?array
{
    foreach (address_provinces() as $province) {
        if ($province['code'] === $code) {
            return $province;
        }
    }

    return null;
}

// Tên xã, phường theo mã, hoặc null nếu không thuộc tỉnh đã chọn
function find_ward_name(?array $province, string $code): ?string
{
    foreach ($province['wards'] ?? [] as [$wardCode, $wardName]) {
        if ($wardCode === $code) {
            return $wardName;
        }
    }

    return null;
}

// Gộp khoảng trắng và xuống dòng, bỏ dấu phẩy thừa ở hai đầu
function clean_address(string $value): string
{
    return trim(preg_replace('/\s+/u', ' ', $value) ?? '', ' ,');
}

// Đọc các ô địa chỉ khách vừa gửi, bỏ qua dữ liệu gửi sai kiểu
function address_from_post(): array
{
    $fields = [];
    foreach (['province', 'ward', 'hamlet', 'address'] as $name) {
        $fields[$name] = clean_address(is_string($_POST[$name] ?? null) ? $_POST[$name] : '');
    }
    // Dấu phẩy dùng để ngăn cách các phần của địa chỉ
    $fields['hamlet'] = trim(preg_replace('/[\s,]+/u', ' ', $fields['hamlet']));

    return $fields;
}

// Trả về thông báo lỗi, hoặc chuỗi rỗng nếu địa chỉ hợp lệ
function address_error(array $fields): string
{
    $province = find_province($fields['province']);

    if ($province === null) {
        return 'Vui lòng chọn tỉnh, thành phố.';
    }
    if (find_ward_name($province, $fields['ward']) === null) {
        return 'Vui lòng chọn xã, phường thuộc ' . $province['type'] . ' ' . $province['name'] . '.';
    }
    if (mb_strlen($fields['hamlet']) > ADDRESS_HAMLET_MAX) {
        return 'Tên ấp, khóm, khu phố tối đa ' . ADDRESS_HAMLET_MAX . ' ký tự.';
    }
    if ($fields['address'] === '') {
        return 'Vui lòng nhập địa chỉ chi tiết.';
    }
    if (mb_strlen($fields['address']) > ADDRESS_DETAIL_MAX) {
        return 'Địa chỉ chi tiết tối đa ' . ADDRESS_DETAIL_MAX . ' ký tự.';
    }

    return '';
}

// Ghép các phần đã kiểm tra bằng address_error() thành một dòng
function format_address(array $fields): string
{
    $province = find_province($fields['province']);

    return implode(', ', array_filter([
        $fields['address'],
        $fields['hamlet'],
        find_ward_name($province, $fields['ward']),
        $province['type'] . ' ' . $province['name'],
    ], fn ($part) => $part !== ''));
}

/*
 * Tách địa chỉ đã lưu để điền sẵn vào form.
 * Địa chỉ cũ không có tỉnh và xã theo danh sách thì giữ nguyên ở ô địa chỉ chi tiết.
 */
function parse_address(string $address): array
{
    $address = clean_address($address);
    $fields = ['province' => '', 'ward' => '', 'hamlet' => '', 'address' => $address];

    foreach (address_provinces() as $province) {
        $provinceSuffix = ', ' . $province['type'] . ' ' . $province['name'];
        if (!str_ends_with($address, $provinceSuffix)) {
            continue;
        }

        $rest = substr($address, 0, -strlen($provinceSuffix));
        foreach ($province['wards'] as [$wardCode, $wardName]) {
            if (!str_ends_with($rest, ', ' . $wardName)) {
                continue;
            }

            $fields['province'] = $province['code'];
            $fields['ward'] = $wardCode;
            $fields['address'] = substr($rest, 0, -strlen(', ' . $wardName));

            // Phần cuối là ấp nếu có chữ ấp, khóm..., hoặc khi cả dòng dài hơn ô chi tiết
            $comma = strrpos($fields['address'], ', ');
            $last = $comma === false ? '' : substr($fields['address'], $comma + 2);
            $isHamlet = preg_match(
                '/^(ấp|khóm|khu phố|khu vực|khu|kp|thôn|tổ|tdp|xóm|bản|buôn|bon|làng|khối|plei|sóc)[\s.\d]/iu',
                $last
            );
            if ($last !== '' && ($isHamlet || mb_strlen($fields['address']) > ADDRESS_DETAIL_MAX)) {
                $fields['hamlet'] = $last;
                $fields['address'] = substr($fields['address'], 0, $comma);
            }

            return $fields;
        }
    }

    return $fields;
}
