/*
 * Thông báo tiếng Việt khi một ô nhập chưa hợp lệ.
 * Nếu không có đoạn này, trình duyệt hiện thông báo theo ngôn ngữ cài đặt của nó.
 */
(function () {
    function formatNumber(value) {
        return Number(value).toLocaleString('vi-VN');
    }

    function getMessage(field) {
        const validity = field.validity;

        if (validity.badInput) {
            return 'Vui lòng nhập một số hợp lệ.';
        }
        if (validity.valueMissing) {
            if (field.type === 'file') {
                return 'Vui lòng chọn tệp.';
            }
            return field.tagName === 'SELECT'
                ? 'Vui lòng chọn một mục trong danh sách.'
                : 'Vui lòng điền thông tin vào ô này.';
        }
        if (validity.typeMismatch && field.type === 'email') {
            return 'Vui lòng nhập email đúng dạng, ví dụ ten@example.com.';
        }
        if (validity.rangeUnderflow) {
            return 'Vui lòng nhập số từ ' + formatNumber(field.min) + ' trở lên.';
        }
        if (validity.rangeOverflow) {
            return 'Vui lòng nhập số không quá ' + formatNumber(field.max) + '.';
        }
        if (validity.stepMismatch) {
            return field.step === '0.01'
                ? 'Vui lòng nhập tối đa 2 chữ số sau dấu thập phân.'
                : 'Vui lòng nhập số nguyên.';
        }
        if (validity.tooLong) {
            return 'Vui lòng nhập tối đa ' + field.maxLength + ' ký tự.';
        }

        // Trường hợp khác thì giữ thông báo của trình duyệt
        return '';
    }

    function clearMessage(event) {
        if (event.target.setCustomValidity) {
            event.target.setCustomValidity('');
        }
    }

    // Sự kiện invalid không nổi bọt nên phải bắt ở pha capture
    document.addEventListener('invalid', function (event) {
        const field = event.target;
        field.setCustomValidity('');
        field.setCustomValidity(getMessage(field));
    }, true);

    // Xóa thông báo khi người dùng sửa ô, nếu không ô sẽ bị coi là sai mãi
    document.addEventListener('input', clearMessage, true);
    document.addEventListener('change', clearMessage, true);
    document.addEventListener('reset', function (event) {
        Array.from(event.target.elements).forEach(function (field) {
            field.setCustomValidity('');
        });
    }, true);
})();
