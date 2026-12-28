/*
 * Nút "Thêm vào giỏ" ở thẻ sản phẩm: thêm ngay tại trang đang xem rồi hiện thông báo.
 * Khi tắt JavaScript, form vẫn gửi như thường và mở trang giỏ hàng.
 */
document.addEventListener('submit', async (event) => {
    const form = event.target;
    const button = event.submitter;

    if (form.getAttribute('action') !== '/cart.php' || button?.name !== 'add_to_cart') {
        return;
    }

    event.preventDefault();

    const data = new FormData(form);
    data.append('add_to_cart', '');
    button.disabled = true;

    try {
        const response = await fetch('/cart.php', {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: data
        });

        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }

        const result = await response.json();
        document.querySelector('.cart-badge').textContent = result.count;
        showCartToast(result.type, result.text, result.count);
    } catch (error) {
        showCartToast('warning', 'Chưa thêm được sản phẩm. Bạn hãy tải lại trang và thử lại.');
    } finally {
        button.disabled = false;
        button.focus({ preventScroll: true });
    }
});

// Khung thông báo nằm trong src/includes/frontend/footer.php
function showCartToast(type, text, count) {
    const toast = document.getElementById('cart-toast');
    const isWarning = type === 'warning';

    toast.querySelector('.cart-toast-icon').className = 'cart-toast-icon bi '
        + (isWarning ? 'bi-exclamation-triangle-fill text-warning' : 'bi-check-circle-fill text-success');
    toast.querySelector('.cart-toast-text').textContent = text;

    const link = toast.querySelector('.cart-toast-link');
    link.hidden = count === undefined;
    link.textContent = `Xem giỏ hàng (${count})`;

    bootstrap.Toast.getOrCreateInstance(toast, { delay: 6000 }).show();
}
