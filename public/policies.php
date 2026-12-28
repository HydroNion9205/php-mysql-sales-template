<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/order.php';

$pageTitle = 'Chính sách và hỗ trợ';

// Mã của từng mục cũng là phần sau dấu # trong các liên kết ở chân trang
$sections = [
    'bao-hanh'   => 'Chính sách bảo hành',
    'doi-tra'    => 'Chính sách đổi trả 1:1',
    'giao-hang'  => 'Vận chuyển và giao nhận',
    'thanh-toan' => 'Phương thức thanh toán',
    'bao-mat'    => 'Bảo mật thông tin',
    'cau-hoi'    => 'Câu hỏi thường gặp'
];

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container py-4">
    <h1 class="h3 mb-4">Chính sách và hỗ trợ</h1>

    <div class="row g-4">
        <nav class="col-lg-3" aria-label="Các mục chính sách">
            <div class="list-group">
                <?php foreach ($sections as $sectionId => $sectionTitle): ?>
                    <a href="#<?= $sectionId ?>" class="list-group-item list-group-item-action"><?= $sectionTitle ?></a>
                <?php endforeach; ?>
            </div>
        </nav>

        <div class="col-lg-9">
            <section id="bao-hanh" class="policy-section">
                <h2 class="h5"><?= $sections['bao-hanh'] ?></h2>
                <p>
                    Sản phẩm bán tại cửa hàng là hàng chính hãng, được bảo hành theo thời hạn
                    và điều kiện của nhà sản xuất.
                </p>
                <p>
                    Khi cần bảo hành, bạn gọi hotline <a href="tel:19006868">1900 6868</a>
                    và cho biết mã đơn hàng, tên sản phẩm và lỗi gặp phải.
                </p>
            </section>

            <section id="doi-tra" class="policy-section">
                <h2 class="h5"><?= $sections['doi-tra'] ?></h2>
                <p>
                    Trong 30 ngày kể từ khi nhận hàng, sản phẩm có lỗi từ nhà sản xuất
                    được đổi 1 lấy 1 và bạn không phải trả thêm phí.
                </p>
                <p>
                    Để đổi hàng, bạn gọi hotline <a href="tel:19006868">1900 6868</a>
                    và cho biết mã đơn hàng.
                </p>
            </section>

            <section id="giao-hang" class="policy-section">
                <h2 class="h5"><?= $sections['giao-hang'] ?></h2>
                <ul>
                    <li>Cửa hàng giao hàng toàn quốc và miễn phí giao hàng.</li>
                    <li>
                        Thời gian giao dự kiến là <?= DELIVERY_MIN_DAYS ?> đến <?= DELIVERY_MAX_DAYS ?> ngày
                        sau khi đặt. Ngày cụ thể được ghi ở trang đặt hàng và trong đơn hàng.
                    </li>
                    <li>
                        Nếu đặt hàng khi đã đăng nhập, bạn xem được trạng thái đơn trong mục
                        <a href="/orders.php">Đơn hàng của tôi</a>.
                    </li>
                </ul>
            </section>

            <section id="thanh-toan" class="policy-section">
                <h2 class="h5"><?= $sections['thanh-toan'] ?></h2>
                <p>
                    Bạn trả tiền mặt cho người giao khi nhận hàng (COD). Số tiền phải trả là
                    số tổng cộng ghi trong đơn hàng.
                </p>
                <p>
                    Cửa hàng chưa nhận thanh toán bằng thẻ hoặc ví điện tử, và không yêu cầu bạn
                    nhập thông tin thẻ trên web.
                </p>
            </section>

            <section id="bao-mat" class="policy-section">
                <h2 class="h5"><?= $sections['bao-mat'] ?></h2>
                <ul>
                    <li>
                        Cửa hàng lưu họ tên, số điện thoại và địa chỉ để giao hàng, cùng với email
                        nếu bạn đăng ký tài khoản.
                    </li>
                    <li>Đơn vị giao hàng nhận những thông tin cần thiết để giao đơn của bạn.</li>
                    <li>Mật khẩu được mã hóa một chiều nên nhân viên không xem được mật khẩu bạn đặt.</li>
                    <li>
                        Web dùng cookie để ghi nhớ giỏ hàng và trạng thái đăng nhập. Khi có người
                        đăng nhập sai, web tạm lưu email và địa chỉ IP để chặn việc dò mật khẩu.
                    </li>
                    <li>
                        Bạn xem và sửa thông tin của mình trong mục
                        <a href="/account.php">Tài khoản của tôi</a>.
                    </li>
                </ul>
            </section>

            <section id="cau-hoi" class="policy-section">
                <h2 class="h5"><?= $sections['cau-hoi'] ?></h2>

                <h3 class="h6">Tôi có cần tài khoản để đặt hàng không?</h3>
                <p>
                    Không. Bạn chỉ cần nhập họ tên, số điện thoại và địa chỉ. Có tài khoản thì bạn
                    xem lại được đơn hàng và không phải nhập lại thông tin.
                </p>

                <h3 class="h6">Tôi đặt hàng không có tài khoản thì xem đơn ở đâu?</h3>
                <p>
                    Bạn ghi lại mã đơn hàng hiện ra sau khi đặt, rồi gọi hotline
                    <a href="tel:19006868">1900 6868</a> khi cần hỏi về đơn.
                </p>

                <h3 class="h6">Tôi muốn hủy hoặc sửa đơn thì làm thế nào?</h3>
                <p>
                    Bạn gọi hotline <a href="tel:19006868">1900 6868</a> càng sớm càng tốt và cho biết
                    mã đơn hàng.
                </p>

                <h3 class="h6">Tôi quên mật khẩu thì làm thế nào?</h3>
                <p>
                    Bạn gọi hotline <a href="tel:19006868">1900 6868</a> để được cấp mật khẩu mới,
                    sau đó đổi lại trong mục Tài khoản của tôi.
                </p>
            </section>
        </div>
    </div>
</main>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
