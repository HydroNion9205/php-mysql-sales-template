<footer class="app-footer">
    <div class="container">
        <div class="row g-4">
            <!-- Cột 1: Thông tin thương hiệu -->
            <div class="col-lg-4 col-md-6">
                <a href="/" class="footer-brand text-decoration-none">
                    <i class="bi bi-shop text-warning fs-3 me-2"></i>
                    <span>Cửa Hàng Của Tôi</span>
                </a>
                <p class="footer-desc mt-2">
                    Hệ thống bán lẻ thiết bị công nghệ chính hãng hàng đầu. Cam kết 100% sản phẩm nguồn gốc rõ ràng, bảo hành uy tín và dịch vụ chăm sóc khách hàng tận tâm.
                </p>
            </div>

            <!-- Cột 2: Liên kết nhanh -->
            <div class="col-lg-2 col-md-6 col-6">
                <h5 class="footer-heading">Khám Phá</h5>
                <ul class="footer-links">
                    <li><a href="/"><i class="bi bi-chevron-right text-muted small"></i> Trang chủ</a></li>
                    <li><a href="/products.php"><i class="bi bi-chevron-right text-muted small"></i> Tất cả sản phẩm</a></li>
                    <li><a href="/cart.php"><i class="bi bi-chevron-right text-muted small"></i> Giỏ hàng</a></li>
                    <li><a href="/products-api.php"><i class="bi bi-chevron-right text-muted small"></i> Tra cứu qua API</a></li>
                    <li><a href="/products.php?category=1"><i class="bi bi-chevron-right text-muted small"></i> Điện thoại</a></li>
                    <li><a href="/products.php?category=2"><i class="bi bi-chevron-right text-muted small"></i> Laptop & Máy tính</a></li>
                </ul>
            </div>

            <!-- Cột 3: Chính sách & Hỗ trợ -->
            <div class="col-lg-3 col-md-6 col-6">
                <h5 class="footer-heading">Chính Sách & Hỗ Trợ</h5>
                <ul class="footer-links">
                    <li><a href="/policies.php#bao-hanh"><i class="bi bi-shield-check text-muted small"></i> Chính sách bảo hành</a></li>
                    <li><a href="/policies.php#doi-tra"><i class="bi bi-arrow-repeat text-muted small"></i> Chính sách đổi trả 1:1</a></li>
                    <li><a href="/policies.php#giao-hang"><i class="bi bi-truck text-muted small"></i> Vận chuyển & Giao nhận</a></li>
                    <li><a href="/policies.php#thanh-toan"><i class="bi bi-credit-card text-muted small"></i> Phương thức thanh toán</a></li>
                    <li><a href="/policies.php#bao-mat"><i class="bi bi-lock text-muted small"></i> Bảo mật thông tin</a></li>
                    <li><a href="/policies.php#cau-hoi"><i class="bi bi-question-circle text-muted small"></i> Câu hỏi thường gặp</a></li>
                </ul>
            </div>

            <!-- Cột 4: Thông tin liên hệ -->
            <div class="col-lg-3 col-md-6">
                <h5 class="footer-heading">Thông Tin Liên Hệ</h5>
                <ul class="footer-links">
                    <li class="d-flex align-items-start gap-2 text-muted small">
                        <i class="bi bi-geo-alt-fill text-warning mt-1 flex-shrink-0"></i>
                        <span>01 Võ Văn Ngân, Phường Linh Chiểu, TP. Thủ Đức, TP. Hồ Chí Minh</span>
                    </li>
                    <li class="d-flex align-items-center gap-2 text-muted small mt-2">
                        <i class="bi bi-telephone-fill text-warning flex-shrink-0"></i>
                        <span>Hotline: <strong class="text-white">1900 6868</strong> (8h00 - 21h30)</span>
                    </li>
                    <li class="d-flex align-items-center gap-2 text-muted small mt-2">
                        <i class="bi bi-envelope-fill text-warning flex-shrink-0"></i>
                        <span>Email: <strong class="text-white">support@cuahangcuatoi.vn</strong></span>
                    </li>
                    <li class="d-flex align-items-center gap-2 text-muted small mt-2">
                        <i class="bi bi-clock-fill text-warning flex-shrink-0"></i>
                        <span>Mở cửa: Thứ 2 - Chủ Nhật (8:00 - 22:00)</span>
                    </li>
                </ul>
                <div class="mt-3">
                    <span class="d-block text-white small fw-bold mb-2">THANH TOÁN</span>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="payment-badge"><i class="bi bi-cash-coin"></i> Tiền mặt khi nhận hàng (COD)</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dòng bản quyền dưới cùng -->
        <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-center text-md-start">
            <p class="mb-0">
                &copy; <?= date('Y') ?> <strong>Cửa Hàng Của Tôi</strong>. Tất cả các quyền được bảo lưu. Dự án mã nguồn mở phục vụ học tập & nghiên cứu.
            </p>
            <p class="mb-0 small">
                Thiết kế giao diện hiện đại với Bootstrap 5 & PHP MySQL.
            </p>
        </div>
    </div>
</footer>

<!-- Thông báo sau khi thêm vào giỏ hàng, assets/js/add-to-cart.js điền nội dung -->
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="cart-toast" class="toast bg-white" role="status" aria-live="polite" aria-atomic="true">
        <div class="toast-body d-flex align-items-start gap-2">
            <i class="cart-toast-icon" aria-hidden="true"></i>
            <div class="flex-grow-1">
                <div class="cart-toast-text"></div>
                <a href="/cart.php" class="cart-toast-link fw-semibold"></a>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Đóng thông báo"></button>
        </div>
    </div>
</div>
</body>
</html>
