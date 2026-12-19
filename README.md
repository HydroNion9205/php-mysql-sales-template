# php-mysql-sales-template

Website bán hàng viết bằng PHP 8.3 + MySQL 8.4, chạy bằng Docker Compose.
Dự án thực hành học phần Phát triển ứng dụng web mã nguồn mở.

## Chức năng

**Khách hàng**
- Trang chủ, danh sách sản phẩm có tìm kiếm, lọc theo danh mục, phân trang
- Trang chi tiết sản phẩm, giỏ hàng lưu trong session
- Đặt hàng (khách vãng lai hoặc đã đăng nhập), kiểm tra tồn kho trong transaction
- Đăng ký, đăng nhập, đăng xuất (mật khẩu băm bằng `password_hash`)
- Trang sản phẩm dùng REST API JSON (`/products-api.php`, `/api/products.php`, `/api/categories.php`)

**Quản trị** (chỉ tài khoản có `Role = 'admin'`)
- Tổng quan: số sản phẩm, đơn hàng, đơn chờ xử lý, doanh thu
- Danh mục: thêm, sửa, xóa (chặn xóa khi còn sản phẩm)
- Sản phẩm: thêm, sửa, xóa, tải nhiều ảnh (kiểm tra MIME, tối đa 2 MB)
- Đơn hàng: xem chi tiết, đổi trạng thái theo quy tắc, hủy đơn hoàn lại tồn kho
- Người giao hàng: xem danh sách

## Cài đặt và chạy

Yêu cầu: Docker Desktop (hoặc Docker Engine + Compose).

```bash
cp .env.example .env
docker compose up -d --build
```

Mở http://localhost:8080 (cửa hàng) và http://localhost:8080/admin/ (quản trị).

Khi khởi động lần đầu, MySQL tự chạy lần lượt `database/schema.sql`, `database/seed.sql`
và `database/sample_data.sql`. Muốn tạo lại cơ sở dữ liệu từ đầu:

```bash
docker compose down -v
docker compose up -d --build
```

## Tài khoản dùng thử

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị | `admin@admin.com` (có thể gõ `admin`) | `admin` |

Khách hàng có thể tự đăng ký tại `/register.php` hoặc đặt hàng không cần đăng nhập.
Đây là mật khẩu mẫu cho môi trường học tập, cần đổi trước khi chạy ở nơi khác.

## Cấu trúc thư mục

```
public/          Trang web (document root): cửa hàng, api/, admin/, uploads/
src/config/      Kết nối CSDL (database.php), session (session.php)
src/includes/    Header, navbar, footer cho cửa hàng và trang quản trị; admin/auth.php kiểm tra quyền
database/        schema.sql, seed.sql, sample_data.sql
docker/php/      Dockerfile cho PHP 8.3 + Apache
Baocao/          Báo cáo đồ án
```
