/*
 * Trang giỏ hàng: đổi số lượng thì lưu ngay và tính lại giá, không cần tải lại trang.
 * showCartToast nằm trong add-to-cart.js. Khi tắt JavaScript, trang có nút "Cập nhật giỏ hàng".
 */
(function () {
    const form = document.getElementById('cart-form');
    // Gửi lần lượt từng thay đổi để tổng tiền hiện ra luôn là của lần đổi sau cùng
    let queue = Promise.resolve();

    form.querySelectorAll('tr[data-product-id]').forEach(setupRow);

    function setupRow(row) {
        const input = row.querySelector('input[type="number"]');
        let savedQuantity = input.value;
        let latestChange = 0;
        let timer;

        function cancelPending() {
            clearTimeout(timer);
            latestChange++;
        }

        function save(quantity, delay) {
            cancelPending();
            const change = latestChange;
            timer = setTimeout(() => {
                queue = queue.then(() => change === latestChange && send(quantity, change));
            }, delay);
        }

        async function send(quantity, change) {
            const data = new FormData();
            data.append('csrf_token', form.elements.csrf_token.value);
            data.append('update_quantity', row.dataset.productId);
            data.append('quantity', quantity);

            try {
                const response = await fetch('/cart.php', { method: 'POST', body: data, keepalive: true });
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const result = await response.json();
                if (result.reload) {
                    location.assign('/cart.php');
                    return;
                }

                savedQuantity = String(result.quantity);
                row.querySelector('.cart-subtotal').textContent = result.subtotal;
                document.getElementById('cart-total').textContent = result.total;
                document.querySelector('.cart-badge').textContent = result.count;

                // Khách đã đổi tiếp trong lúc chờ: để lần gửi sau cập nhật ô số lượng
                if (change !== latestChange) {
                    return;
                }
                input.max = result.stock;
                if (input.value !== savedQuantity) {
                    input.value = savedQuantity;
                }
                if (result.message) {
                    showCartToast('warning', result.message);
                }
            } catch (error) {
                if (change === latestChange) {
                    input.value = savedQuantity;
                }
                showCartToast('warning', 'Chưa cập nhật được số lượng. Bạn hãy tải lại trang và thử lại.');
            }
        }

        function step(amount) {
            const quantity = Number(input.value || savedQuantity) + amount;
            if (quantity >= 1 && quantity <= Number(input.max)) {
                input.value = quantity;
            }
            // Vượt giới hạn thì vẫn gửi để nhận thông báo theo tồn kho mới nhất
            save(quantity, 250);
        }

        // Khách gõ xong (rời ô hoặc nhấn Enter)
        function commit() {
            if (input.value === '') {
                cancelPending();
                input.value = savedQuantity;
                showCartToast('warning', 'Số lượng phải là số từ 1 trở lên nên số lượng cũ được giữ nguyên.');
            } else if (input.value !== savedQuantity) {
                save(input.value, 0);
            }
        }

        row.querySelectorAll('.cart-step').forEach((button) => {
            button.addEventListener('click', () => step(Number(button.dataset.step)));
        });

        input.addEventListener('input', () => {
            cancelPending();
            if (Number(input.value) >= 1) {
                save(input.value, 500);
            }
        });
        input.addEventListener('change', commit);
        input.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                event.preventDefault();
                step(event.key === 'ArrowUp' ? 1 : -1);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                commit();
            }
        });
    }
})();
