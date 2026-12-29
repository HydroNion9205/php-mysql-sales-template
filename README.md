# php-mysql-sales-template

Website bán hàng viết bằng PHP 8.3 + MySQL 8.4, chạy bằng Docker Compose.
Dự án thực hành học phần Phát triển ứng dụng web mã nguồn mở.

## Chức năng

**Khách hàng**
- Trang chủ, danh sách sản phẩm có tìm kiếm, lọc theo danh mục và khoảng giá, sắp xếp, phân trang
- Trang chi tiết sản phẩm có nhiều ảnh, giỏ hàng lưu trong session, thêm vào giỏ mà không rời trang đang xem,
  đổi số lượng trong giỏ thì giá tự cập nhật
- Đặt hàng (khách vãng lai hoặc đã đăng nhập), kiểm tra tồn kho trong transaction
- Địa chỉ giao hàng: chọn tỉnh, thành phố và xã, phường trong danh sách, nhập ấp và địa chỉ chi tiết
- Thanh toán khi nhận hàng (COD), miễn phí giao, hiện ngày giao dự kiến
- Đăng ký, đăng nhập, đăng xuất (mật khẩu băm bằng `password_hash`)
- Tài khoản: sửa thông tin, đổi mật khẩu, xem lại đơn hàng của mình
- Trang chính sách và hỗ trợ (`/policies.php`)
- Trang sản phẩm dùng REST API JSON (`/products-api.php`, `/api/products.php`, `/api/categories.php`)

**Quản trị** (chỉ tài khoản có `Role = 'admin'`)
- Tổng quan: số sản phẩm, đơn hàng, đơn chờ xử lý, doanh thu
- Thống kê: doanh thu theo khoảng ngày, đơn theo trạng thái, sản phẩm bán chạy, hàng sắp hết, in báo cáo
- Danh mục: thêm, sửa, xóa (chặn xóa khi còn sản phẩm)
- Sản phẩm: thêm, sửa, xóa, nhiều ảnh mỗi sản phẩm (mỗi lần thêm tối đa 20 ảnh, kiểm tra MIME, mỗi ảnh tối đa 2 MB)
- Nhà cung cấp: thêm, sửa, xóa (chặn xóa khi còn sản phẩm)
- Người giao hàng: thêm, sửa, xóa (chặn xóa khi đã được gán cho đơn hàng)
- Khách hàng: xem danh sách, đặt lại mật khẩu
- Đơn hàng: xem chi tiết, gán người giao hàng, đổi trạng thái theo quy tắc, hủy đơn hoàn lại tồn kho
- Tìm kiếm, phân trang danh sách sản phẩm, khách hàng, đơn hàng; lọc sản phẩm và đơn hàng theo trạng thái

**Bảo mật**
- Mọi form POST đều kiểm tra token CSRF
- Đăng nhập sai 5 lần trong 15 phút thì tạm khóa đăng nhập

## Cài đặt và chạy

Yêu cầu: Docker Desktop (hoặc Docker Engine + Compose).

```bash
cp .env.example .env
docker compose up -d --build
```

Mở http://localhost:8080 (cửa hàng) và http://localhost:8080/admin/ (quản trị).

Khi khởi động lần đầu, MySQL tự chạy lần lượt `database/schema.sql`, `database/seed.sql`,
`database/sample_data.sql` và `database/catalog_data.sql`. Muốn tạo lại cơ sở dữ liệu từ đầu:

```bash
docker compose down -v
docker compose up -d --build
```

### Cập nhật cơ sở dữ liệu đã có

Nếu cơ sở dữ liệu được tạo từ phiên bản cũ, chạy các tệp trong `database/migrations/`
để bổ sung cột và bảng còn thiếu. Dữ liệu được giữ nguyên, chạy lại nhiều lần vẫn an toàn.
Khi các container đang chạy:

```bash
docker compose cp database/migrations db:/tmp
docker compose exec db sh -c 'cat /tmp/migrations/*.sql | mysql -u root -p$MYSQL_ROOT_PASSWORD $MYSQL_DATABASE'
```

## Tài khoản dùng thử

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị | `admin@admin.com` (có thể gõ `admin`) | `admin` |

Khách hàng có thể tự đăng ký tại `/register.php` hoặc đặt hàng không cần đăng nhập.
Đây là mật khẩu mẫu cho môi trường học tập, cần đổi trước khi chạy ở nơi khác.

## Danh sách tỉnh, xã, phường

`public/assets/vendor/vietnam-address/vietnam-address.json` gồm 34 tỉnh, thành phố và
3.321 xã, phường, đặc khu theo địa giới từ ngày 20/9/2026, lấy từ
[vietnamese-provinces-database](https://github.com/thanglequoc/vietnamese-provinces-database)
bản v5.2.0 (giấy phép MIT).

## Cấu trúc thư mục

```
public/          Trang web (document root): cửa hàng, api/, admin/, assets/, uploads/
                 assets/vendor/ chứa Bootstrap, Bootstrap Icons, phông chữ và danh sách tỉnh,
                 xã, phường, không cần CDN
src/config/      Kết nối CSDL (database.php), session (session.php)
src/includes/    Header, navbar, footer và hàm dùng chung cho cửa hàng và trang quản trị;
                 admin/auth.php kiểm tra quyền
database/        schema.sql, seed.sql, sample_data.sql, catalog_data.sql (54 sản phẩm
                 cho 9 danh mục, nhà cung cấp, đơn vị vận chuyển), migrations/
docker/php/      Dockerfile cho PHP 8.3 + Apache
Baocao/          Báo cáo đồ án
```
