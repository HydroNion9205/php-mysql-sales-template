<?php
/*
 * Các ô nhập địa chỉ giao hàng, dùng cho trang đặt hàng và trang tài khoản.
 * Trang gọi cần có $addressFields (từ parse_address() hoặc address_from_post())
 * và $addressRequired (có bắt buộc nhập hay không).
 */
$selectedProvince = find_province($addressFields['province']);
$requiredAttribute = $addressRequired ? 'required' : '';
?>
<div class="row" data-address-fields data-address-url="<?= asset_url(ADDRESS_DATA_URL) ?>">
    <div class="col-sm-6 mb-3">
        <label for="province" class="form-label">Tỉnh, thành phố</label>
        <select id="province" name="province" class="form-select" <?= $requiredAttribute ?>>
            <option value="">Chọn tỉnh, thành phố</option>
            <?php foreach (address_provinces() as $province): ?>
                <option
                    value="<?= $province['code'] ?>"
                    <?= $province['code'] === $addressFields['province'] ? 'selected' : '' ?>
                ><?= htmlspecialchars($province['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript>
            <button type="submit" name="show_wards" class="btn btn-outline-secondary btn-sm mt-2" formnovalidate>
                Hiện danh sách xã, phường
            </button>
        </noscript>
    </div>
    <div class="col-sm-6 mb-3">
        <label for="ward" class="form-label">Xã, phường</label>
        <select
            id="ward"
            name="ward"
            class="form-select"
            data-province="<?= $selectedProvince['code'] ?? '' ?>"
            <?= $requiredAttribute ?>
        >
            <option value=""><?= $selectedProvince ? 'Chọn xã, phường' : 'Chọn tỉnh, thành phố trước' ?></option>
            <?php foreach ($selectedProvince['wards'] ?? [] as [$wardCode, $wardName]): ?>
                <option
                    value="<?= $wardCode ?>"
                    <?= $wardCode === $addressFields['ward'] ? 'selected' : '' ?>
                ><?= htmlspecialchars($wardName) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12 mb-3">
        <label for="hamlet" class="form-label">Ấp, khóm, khu phố (nếu có)</label>
        <input
            type="text"
            id="hamlet"
            name="hamlet"
            class="form-control"
            maxlength="<?= ADDRESS_HAMLET_MAX ?>"
            placeholder="Ví dụ: Ấp Phú Hòa"
            value="<?= htmlspecialchars($addressFields['hamlet']) ?>"
        >
    </div>
    <div class="col-12 mb-3">
        <label for="address" class="form-label">Địa chỉ chi tiết</label>
        <input
            type="text"
            id="address"
            name="address"
            class="form-control"
            maxlength="<?= ADDRESS_DETAIL_MAX ?>"
            autocomplete="address-line1"
            placeholder="Số nhà, tên đường hoặc mốc dễ tìm"
            value="<?= htmlspecialchars($addressFields['address']) ?>"
            <?= $requiredAttribute ?>
        >
        <?php if ($addressFields['province'] === '' && $addressFields['address'] !== ''): ?>
            <div class="form-text">
                Hãy chọn tỉnh và xã, phường, rồi bỏ phần đã chọn khỏi địa chỉ chi tiết.
            </div>
        <?php endif; ?>
    </div>
</div>
<script src="<?= asset_url('/assets/js/address-fields.js') ?>" defer></script>
