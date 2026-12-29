/*
 * Khi khách chọn tỉnh, thành phố thì hiện các xã, phường của tỉnh đó.
 * Danh sách chỉ được tải một lần, ở lần chọn đầu tiên.
 */
(function () {
    const container = document.querySelector('[data-address-fields]');
    const provinceSelect = document.getElementById('province');
    const wardSelect = document.getElementById('ward');
    let provincesRequest = null;

    function loadProvinces() {
        if (!provincesRequest) {
            provincesRequest = fetch(container.dataset.addressUrl).then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            });
            // Tải lỗi thì lần chọn sau thử lại
            provincesRequest.catch(function () {
                provincesRequest = null;
            });
        }
        return provincesRequest;
    }

    function showWards(message, wards) {
        wardSelect.replaceChildren(new Option(message, ''));
        wards.forEach(function (ward) {
            wardSelect.add(new Option(ward[1], ward[0]));
        });
        wardSelect.setCustomValidity('');
    }

    function updateWards() {
        const provinceCode = provinceSelect.value;
        if (wardSelect.dataset.province === provinceCode) {
            return;
        }

        wardSelect.dataset.province = provinceCode;
        if (provinceCode === '') {
            showWards('Chọn tỉnh, thành phố trước', []);
            return;
        }

        showWards('Đang tải danh sách...', []);
        loadProvinces().then(function (provinces) {
            // Khách đã đổi sang tỉnh khác trong lúc chờ
            if (provinceSelect.value !== provinceCode) {
                return;
            }
            const province = provinces.find(function (item) {
                return item.code === provinceCode;
            });
            showWards('Chọn xã, phường', province.wards);
        }).catch(function () {
            if (provinceSelect.value === provinceCode) {
                wardSelect.dataset.province = '';
                showWards('Không tải được danh sách, vui lòng chọn lại tỉnh', []);
            }
        });
    }

    provinceSelect.addEventListener('change', updateWards);
    // Trình duyệt có thể tự điền lại tỉnh khi khách quay lại trang
    window.addEventListener('pageshow', updateWards);
})();
