-- ===================================================
-- Sản phẩm, nhà cung cấp chính hãng và đơn vị vận chuyển cho 9 danh mục
-- Thông tin, giá và hình ảnh sản phẩm: https://cellphones.com.vn/ (29/12/2026)
-- Số lượng tồn kho là số liệu mẫu.
-- Chạy lại nhiều lần vẫn an toàn: chỉ thêm dữ liệu còn thiếu, không ghi đè
-- sản phẩm, nhà cung cấp, đơn vị vận chuyển đã có.
-- ===================================================

SET NAMES utf8mb4;

DROP TEMPORARY TABLE IF EXISTS catalog_categories, catalog_suppliers, catalog_shippers,
    catalog_products, catalog_images;

-- 1. Danh mục
CREATE TEMPORARY TABLE catalog_categories (
    Position INT PRIMARY KEY,
    CategoryName VARCHAR(100) NOT NULL,
    Description TEXT NOT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO catalog_categories (Position, CategoryName, Description) VALUES
    (1, 'Điện thoại', 'Các sản phẩm điện thoại di động'),
    (2, 'Máy tính', 'Máy tính xách tay và máy tính để bàn'),
    (3, 'Chuột, Bàn phím', 'Chuột và bàn phím cho học tập, làm việc và chơi game'),
    (4, 'Máy ảnh', 'Máy ảnh và phụ kiện chụp ảnh, quay phim'),
    (5, 'Gaming Gear, Play Station', 'Thiết bị chơi game, máy PlayStation và phụ kiện'),
    (6, 'Pin Sạc dự phòng', 'Pin sạc dự phòng cho điện thoại và máy tính bảng'),
    (7, 'Thiết bị mạng', 'Bộ phát Wi-Fi, router và thiết bị kết nối mạng'),
    (8, 'Đồng hồ', 'Đồng hồ thông minh và đồng hồ đeo tay'),
    (9, 'Màn hình', 'Màn hình máy tính cho văn phòng, đồ họa và chơi game');

-- 2. Nhà cung cấp chính hãng. BrandPattern dùng để nhận ra thương hiệu trong tên sản phẩm.
-- Địa chỉ và số điện thoại để trống khi hãng không công bố.
CREATE TEMPORARY TABLE catalog_suppliers (
    Position INT PRIMARY KEY,
    SupplierName VARCHAR(200) NOT NULL,
    Address VARCHAR(200),
    City VARCHAR(100),
    PostalCode VARCHAR(20),
    Phone VARCHAR(20),
    BrandPattern VARCHAR(100) NOT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO catalog_suppliers
    (Position, SupplierName, Address, City, PostalCode, Phone, BrandPattern)
VALUES
    (1, 'Công ty TNHH Ugreen Group Việt Nam', '607 Nguyễn Kiệm, Phường Đức Nhuận', 'TP. Hồ Chí Minh', '700000', NULL, 'ugreen'),
    (2, 'Công ty TNHH Anker Innovations (Việt Nam)', 'Tầng 11, Zen Tower, 12 Khuất Duy Tiến, Thanh Xuân', 'Hà Nội', '100000', NULL, 'anker'),
    (3, 'Logitech Việt Nam', 'Tầng 4, Centec Tower, 72-74 Nguyễn Thị Minh Khai, Quận 3', 'TP. Hồ Chí Minh', '700000', NULL, 'logitech'),
    (4, 'Công ty TNHH TP-Link Technologies Việt Nam', 'Tầng 12A, Vincom Center, 45A Lý Tự Trọng, Quận 1', 'TP. Hồ Chí Minh', '700000', '02866894777', 'tp-link|tplink'),
    (5, 'ASUS Việt Nam', NULL, NULL, NULL, '18006588', 'asus|rog'),
    (6, 'Lenovo Việt Nam', 'Phòng 1701A, Tầng 17, Tòa nhà Empress, 138-142 Hai Bà Trưng, Quận 1', 'TP. Hồ Chí Minh', '700000', '02838243504', 'lenovo'),
    (7, 'Công ty TNHH Acer Việt Nam', '704-705, 37 Tôn Đức Thắng, Phường Bến Nghé, Quận 1', 'TP. Hồ Chí Minh', '700000', '02839106888', 'acer'),
    (8, 'Công ty TNHH Sony Electronics Việt Nam', 'Tầng 6 và 7, President Place, 93 Nguyễn Du, Phường Bến Nghé, Quận 1', 'TP. Hồ Chí Minh', '700000', '02838222227', 'sony|playstation|ps5'),
    (9, 'Công ty TNHH Canon Marketing Việt Nam', 'Phòng 203, Tầng 2, Zen Plaza, 54-56 Nguyễn Trãi, Phường Bến Thành', 'TP. Hồ Chí Minh', '700000', '02838200466', 'canon'),
    (10, 'FUJIFILM Việt Nam', 'Tầng 19, Tháp A, 15 Trần Bạch Đằng, Thủ Đức', 'TP. Hồ Chí Minh', '700000', '02839390847', 'fujifilm|instax'),
    (11, 'Công ty TNHH Garmin Việt Nam', 'Tầng 15, Cobi Tower I, 5 Hoàng Văn Thái, Phường Tân Mỹ', 'TP. Hồ Chí Minh', '700000', '02854143890', 'garmin'),
    (12, 'Công ty TNHH MTV 1 Digital Technology (Huawei)', 'Tầng 15, Etown Central, 11 Đoàn Văn Bơ, Phường Xóm Chiếu', 'TP. Hồ Chí Minh', '700000', '1800400588', 'huawei'),
    (13, 'Công ty Cổ phần Kỹ thuật và Khoa học Vĩnh Khang (OPPO)', '27 Nguyễn Trung Trực, Phường Bến Thành', 'TP. Hồ Chí Minh', '700000', '1800588841', 'oppo'),
    (14, 'Công ty TNHH Xiaomi Việt Nam', 'Tầng 16, Riverfront Financial Centre, 3A-3B Tôn Đức Thắng, Phường Sài Gòn', 'TP. Hồ Chí Minh', '700000', '1800400410', 'xiaomi|redmi|poco'),
    (15, 'Công ty TNHH LG Electronics Việt Nam Hải Phòng', 'Lô CN2, KCN Tràng Duệ, Phường An Phong', 'Hải Phòng', '180000', '18001503', 'lg'),
    (16, 'Công ty TNHH Điện tử Samsung Vina', 'Tầng 25, Tòa nhà Bitexco, 2 Hải Triều, Phường Sài Gòn', 'TP. Hồ Chí Minh', '700000', '1800588889', 'samsung'),
    (17, 'Công ty TNHH Apple Việt Nam', 'Phòng 901, Ngôi Nhà Đức, 33 Lê Duẩn, Phường Bến Nghé, Quận 1', 'TP. Hồ Chí Minh', '700000', '18001192', 'apple|iphone|ipad|macbook|airpods');

-- 3. Đơn vị vận chuyển
CREATE TEMPORARY TABLE catalog_shippers (
    Position INT PRIMARY KEY,
    ShipperName VARCHAR(100) NOT NULL,
    Phone VARCHAR(20)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO catalog_shippers (Position, ShipperName, Phone) VALUES
    (1, 'Viettel Post', '19008095'),
    (2, 'Vietnam Post', '1900545481'),
    (3, 'J&T Express', '19001088'),
    (4, 'Ninja Van', '1900886877'),
    (5, 'Ahamove', '1900545411');

-- 4. Sản phẩm, mỗi danh mục 6 sản phẩm
CREATE TEMPORARY TABLE catalog_products (
    Position INT AUTO_INCREMENT PRIMARY KEY,
    ProductCode VARCHAR(50) NOT NULL UNIQUE,
    ProductName VARCHAR(255) NOT NULL,
    Price DECIMAL(12, 2) NOT NULL,
    StockQuantity INT NOT NULL,
    CategoryName VARCHAR(100) NOT NULL,
    SupplierName VARCHAR(200) NOT NULL,
    Description TEXT NOT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO catalog_products
    (ProductCode, ProductName, Price, StockQuantity, CategoryName, SupplierName, Description)
VALUES
    ('MH-006', 'Màn hình Xiaomi A27QI 2026 27 inch', 3590000, 16,
     'Màn hình', 'Công ty TNHH Xiaomi Việt Nam',
     'Màn hình 2K 27 inch hiển thị nhiều nội dung hơn, hợp cho lập trình, thiết kế và làm việc nhiều cửa sổ.\n\nThông số nổi bật:\n- Kích thước: 27 inch, tỉ lệ 16:9\n- Tấm nền: IPS\n- Độ phân giải: 2560 x 1440\n- Tần số quét: 120 Hz\n- Thời gian phản hồi: 6 ms\n- Cổng kết nối: DisplayPort 1.4, HDMI 2.0, cổng âm thanh\n- Treo tường: 75 x 75 mm\n- Trọng lượng: 3.9 kg cả chân đế'),
    ('DH-006', 'Đồng hồ thông minh OPPO Watch 5 42mm', 3990000, 10,
     'Đồng hồ', 'Công ty Cổ phần Kỹ thuật và Khoa học Vĩnh Khang (OPPO)',
     'Đồng hồ mỏng nhẹ, màn hình sáng rõ dưới nắng và theo dõi sức khỏe cả ngày.\n\nThông số nổi bật:\n- Màn hình: AMOLED 1.85 inch, đến 3000 nits\n- Đường kính mặt: 42 mm\n- Pin: 7 ngày sử dụng thông thường, tối đa 10 ngày\n- Sức khỏe: nhịp tim, oxy trong máu, giấc ngủ, stress, nhiệt độ\n- Kết nối: GPS, nghe gọi qua Bluetooth\n- Tương thích: Android 10.0 trở lên, iOS 16.0 trở lên'),
    ('TB-006', 'Router Wi-Fi 7 Asus RT-BE50', 1690000, 10,
     'Thiết bị mạng', 'ASUS Việt Nam',
     'Bộ phát Wi-Fi 7 có cổng WAN 2.5G, tận dụng tốt các gói cáp quang tốc độ cao.\n\nThông số nổi bật:\n- Chuẩn Wi-Fi: Wi-Fi 7\n- Tốc độ: 688 Mbps (2.4 GHz), 2882 Mbps (5 GHz)\n- Cổng: 1 WAN 2.5G, 3 LAN Gigabit\n- Ăng-ten: 4 ăng-ten ngoài\n- Quản lý: ứng dụng ASUS Router hoặc trang web'),
    ('PS-006', 'Pin sạc dự phòng Samsung EB-P4520X 20000mAh 45W', 830000, 12,
     'Pin Sạc dự phòng', 'Công ty TNHH Điện tử Samsung Vina',
     'Pin chính hãng Samsung có 3 cổng USB-C, sạc cùng lúc 3 thiết bị, hợp với điện thoại và máy tính bảng Galaxy.\n\nThông số nổi bật:\n- Dung lượng: 20000 mAh\n- Công suất sạc: 45 W\n- Cổng ra: 3 USB-C\n- Cổng vào: 1 USB-C\n- Kích thước: 76 x 152 x 26 mm\n- Trọng lượng: 402 g'),
    ('GM-006', 'Chuột gaming có dây Logitech G502 X', 1210000, 20,
     'Gaming Gear, Play Station', 'Logitech Việt Nam',
     'Bản nâng cấp của dòng G502 quen thuộc, nhiều nút tùy chỉnh và cảm biến chính xác, dùng dây nên không lo hết pin.\n\nThông số nổi bật:\n- Độ phân giải: 100 đến 25.600 DPI\n- Kết nối: dây USB\n- Tương thích: Windows 10 trở lên, Mac 10.14 trở lên'),
    ('MA-006', 'Máy ảnh Fujifilm Instax Mini Evo', 5490000, 10,
     'Máy ảnh', 'FUJIFILM Việt Nam',
     'Máy ảnh chụp in liền kết hợp kỹ thuật số, xem ảnh trước rồi mới in, vui và tiện cho các buổi gặp mặt.\n\nThông số nổi bật:\n- Loại máy: chụp in liền\n- Cảm biến: CMOS 1/5 inch\n- Ống kính: 28 mm, f/2\n- Kích thước ảnh in: phim Instax Mini 62 x 46 mm\n- Màn trập: 1/4 đến 1/8000 giây'),
    ('CB-006', 'Bàn phím cơ Asus TUF Gaming K3 Gen II', 1260000, 14,
     'Chuột, Bàn phím', 'ASUS Việt Nam',
     'Bàn phím cơ kích thước 96% giữ đủ cụm phím số, có đèn RGB, phù hợp chơi game lẫn nhập liệu.\n\nThông số nổi bật:\n- Kiểu bàn phím: 96%, 97 phím\n- Kết nối: dây USB, dài 2 mét\n- Đèn: LED RGB 16.8 triệu màu\n- Tương thích: Windows 11, ChromeOS, macOS'),
    ('MT-006', 'Laptop Acer Gaming Nitro ProPanel ANV15-52-50RB', 32490000, 8,
     'Máy tính', 'Công ty TNHH Acer Việt Nam',
     'Laptop chơi game dùng card RTX 4050, RAM 16 GB và màn hình 100% sRGB, chạy tốt các tựa game phổ biến ở độ phân giải Full HD.\n\nThông số nổi bật:\n- Màn hình: 15.6 inch Full HD 1920 x 1080, 300 nits, 100% sRGB\n- CPU: Intel Core 5 210H, 8 lõi, 12 luồng\n- Card đồ họa: NVIDIA GeForce RTX 4050 6 GB GDDR6\n- RAM: 16 GB DDR5 5200 MHz, nâng cấp tối đa 96 GB\n- Ổ cứng: 512 GB PCIe NVMe SSD, nâng cấp tối đa 4 TB\n- Pin: 57 Wh, sạc 135 W\n- Hệ điều hành: Windows 11 Home'),
    ('DT-006', 'Điện thoại Xiaomi Redmi Note 17 4GB 128GB', 6690000, 30,
     'Điện thoại', 'Công ty TNHH Xiaomi Việt Nam',
     'Điện thoại phổ thông có pin 7700 mAh, màn hình AMOLED 120 Hz và kính Gorilla Glass 7i, hợp với học sinh, sinh viên cần máy bền và pin lâu.\n\nThông số nổi bật:\n- Màn hình: AMOLED Full HD+ 1080 x 2396, 120 Hz, 1800 nits\n- Chip: Snapdragon 6s Gen 2 4G\n- RAM: 4 GB\n- Bộ nhớ trong: 128 GB\n- Camera sau: 50 MP chính và ống kính phụ\n- Camera trước: 16 MP\n- Pin: 7700 mAh\n- Kết nối: 4G, NFC, 2 Nano-SIM\n- Hệ điều hành: Xiaomi HyperOS 3\n- Ra mắt: 08/2026'),
    ('MH-005', 'Màn hình gaming ASUS TUF VG27AQ5F 27 inch', 4990000, 11,
     'Màn hình', 'ASUS Việt Nam',
     'Màn hình 2K tần số quét 220 Hz và phản hồi 0.3 ms, dành cho người chơi game bắn súng, đua xe.\n\nThông số nổi bật:\n- Kích thước: 27 inch, tỉ lệ 16:9\n- Tấm nền: IPS\n- Độ phân giải: 2560 x 1440\n- Tần số quét: 220 Hz\n- Thời gian phản hồi: 0.3 ms\n- Cổng kết nối: 1 DisplayPort 1.4, 2 HDMI 2.1, tai nghe\n- Treo tường: 100 x 100 mm\n- Trọng lượng: 4.9 kg cả chân đế'),
    ('DH-005', 'Đồng hồ thông minh Xiaomi Redmi Watch 5 Active', 680000, 35,
     'Đồng hồ', 'Công ty TNHH Xiaomi Việt Nam',
     'Đồng hồ thông minh giá rẻ có màn hình lớn, nghe gọi được và pin lâu, hợp với người mới dùng.\n\nThông số nổi bật:\n- Màn hình: LCD 2.0 inch\n- Pin: đến 18 ngày\n- Sức khỏe: nhịp tim, oxy trong máu, giấc ngủ, stress\n- Kết nối: nghe gọi qua Bluetooth\n- Tương thích: Android 6.0 trở lên, iOS 11 trở lên'),
    ('TB-005', 'Router Wi-Fi 6 Asus RT-AX52 AX1800', 890000, 18,
     'Thiết bị mạng', 'ASUS Việt Nam',
     'Bộ phát Wi-Fi 6 băng tần kép cho gia đình, đủ cổng Gigabit cho TV, máy tính và đầu thu.\n\nThông số nổi bật:\n- Chuẩn Wi-Fi: Wi-Fi 6 (802.11ax)\n- Tốc độ: 574 Mbps (2.4 GHz), 1201 Mbps (5 GHz)\n- Cổng: 1 WAN Gigabit, 3 LAN Gigabit\n- Ăng-ten: 4 ăng-ten ngoài\n- Số người dùng: 30\n- Độ phủ sóng: 15 đến 20 m'),
    ('PS-005', 'Pin sạc dự phòng Xiaomi 20000mAh 22.5W kèm cáp Type-C', 790000, 30,
     'Pin Sạc dự phòng', 'Công ty TNHH Xiaomi Việt Nam',
     'Pin 20000 mAh gọn nhẹ có cáp USB-C liền thân, sạc nhiều thiết bị cùng lúc, hợp cho chuyến đi dài.\n\nThông số nổi bật:\n- Dung lượng: 20000 mAh\n- Công suất sạc: 22.5 W\n- Cổng ra: 1 USB-C, 1 USB-A, 1 cáp USB-C\n- Cổng vào: USB-C\n- Kích thước: 12.8 x 7.3 x 3.2 cm\n- Trọng lượng: 342 g'),
    ('GM-005', 'Tai nghe gaming chụp tai Sony Inzone H9', 3590000, 12,
     'Gaming Gear, Play Station', 'Công ty TNHH Sony Electronics Việt Nam',
     'Tai nghe chơi game không dây có chống ồn và âm thanh không gian, đeo êm khi chơi lâu.\n\nThông số nổi bật:\n- Âm thanh: 360 Spatial Sound, chống ồn bằng cảm biến kép\n- Micro: có\n- Pin: 32 giờ, vừa chơi vừa sạc được\n- Điều khiển: nút bấm vật lý\n- Trọng lượng: khoảng 330 g'),
    ('MA-005', 'Máy ảnh Fujifilm X-M5 (thân máy)', 20900000, 6,
     'Máy ảnh', 'FUJIFILM Việt Nam',
     'Máy ảnh dáng cổ điển, nhỏ gọn, dễ mang theo mỗi ngày. Giá bán cho thân máy, chưa gồm ống kính.\n\nThông số nổi bật:\n- Loại máy: Mirrorless, ngàm FUJIFILM X\n- Cảm biến: APS-C CMOS 23.5 x 15.6 mm\n- Kích thước ảnh: 6240 x 4160 (26MP)\n- Lấy nét: AF-S, AF-C, DMF, MF\n- Màn trập: 1/4000 giây (cơ), 1/32000 giây (điện tử)'),
    ('CB-005', 'Bàn phím Bluetooth Logitech Pebble Keys 2 K380S', 730000, 28,
     'Chuột, Bàn phím', 'Logitech Việt Nam',
     'Bàn phím mỏng nhẹ có phím tròn, chuyển nhanh giữa 3 thiết bị và pin dùng rất lâu.\n\nThông số nổi bật:\n- Kiểu bàn phím: mini, 79 phím\n- Kết nối: Bluetooth, tương thích đầu thu Logi Bolt (không đi kèm)\n- Khoảng cách kết nối: 10 mét\n- Pin: đến 36 tháng\n- Tương thích: Windows 10 trở lên, macOS 11 trở lên, iPadOS 14, iOS 14, Android 9.0, ChromeOS, Linux'),
    ('MT-005', 'Laptop Lenovo IdeaPad Slim 3 14AHP10 83K9004RVN', 20990000, 12,
     'Máy tính', 'Lenovo Việt Nam',
     'Laptop mỏng nhẹ cho học tập và văn phòng, dùng chip Ryzen 7 và cài sẵn Office Home 2024.\n\nThông số nổi bật:\n- Màn hình: 14 inch WUXGA 1920 x 1200, chống chói, 300 nits\n- CPU: AMD Ryzen 7 155, 6 lõi, 12 luồng\n- Đồ họa: AMD Radeon 740M\n- RAM: 8 GB DDR5-4800, nâng cấp tối đa 16 GB\n- Ổ cứng: 512 GB SSD M.2 PCIe 4.0\n- Pin: 50 Wh, sạc 65 W\n- Cổng kết nối: 2 USB-A, 1 USB-C, HDMI 1.4, khe thẻ SD, tai nghe 3.5 mm\n- Hệ điều hành: Windows 11 Home kèm Office Home 2024'),
    ('DT-005', 'Điện thoại OPPO Find X10 5G 12GB 256GB', 31990000, 10,
     'Điện thoại', 'Công ty Cổ phần Kỹ thuật và Khoa học Vĩnh Khang (OPPO)',
     'Điện thoại chuyên chụp ảnh với hai camera 200 MP và viên pin rất lớn, thân máy vẫn gọn trong tay nhờ màn hình 6.59 inch.\n\nThông số nổi bật:\n- Màn hình: 6.59 inch AMOLED, 1 đến 120 Hz, 462 PPI\n- Chip: MediaTek Dimensity 9600M 5G\n- RAM: 12 GB\n- Bộ nhớ trong: 256 GB\n- Camera sau: 200 MP chính, 200 MP tele, 50 MP góc siêu rộng\n- Camera trước: 50 MP\n- Pin: 8000 mAh\n- Kết nối: 5G, NFC, 2 SIM (Nano SIM hoặc eSIM)\n- Hệ điều hành: ColorOS 17.0, nền tảng Android 17\n- Ra mắt: 10/2026'),
    ('MH-004', 'Màn hình gaming LG UltraGear 27G411A-B 27 inch', 2790000, 15,
     'Màn hình', 'Công ty TNHH LG Electronics Việt Nam Hải Phòng',
     'Màn hình chơi game 27 inch thuộc dòng UltraGear, phản hồi nhanh 1 ms và góc nhìn rộng.\n\nThông số nổi bật:\n- Kích thước: 27 inch, tỉ lệ 16:9\n- Tấm nền: IPS\n- Độ phân giải: 1920 x 1080\n- Tần số quét: 144 Hz\n- Thời gian phản hồi: 1 ms\n- Cổng kết nối: DisplayPort 1.4, HDMI 2.0, tai nghe\n- Treo tường: 100 x 100 mm\n- Trọng lượng: 3.81 kg cả chân đế'),
    ('DH-004', 'Đồng hồ thông minh Garmin Forerunner 165', 3990000, 9,
     'Đồng hồ', 'Công ty TNHH Garmin Việt Nam',
     'Đồng hồ chạy bộ có GPS và bài tập gợi ý, dành cho người luyện chạy từ cơ bản đến marathon.\n\nThông số nổi bật:\n- Màn hình: AMOLED 1.2 inch\n- Đường kính mặt: 43 mm\n- Pin: đến 11 ngày, đến 19 giờ khi bật GPS\n- Sức khỏe: nhịp tim, oxy trong máu, giấc ngủ, stress\n- Nghe gọi: không\n- Tương thích: Android, iOS'),
    ('TB-004', 'Bộ mở rộng sóng Wi-Fi TP-Link RE315 AC1200', 560000, 26,
     'Thiết bị mạng', 'Công ty TNHH TP-Link Technologies Việt Nam',
     'Thiết bị cắm thẳng vào ổ điện để kéo dài sóng Wi-Fi tới những góc nhà bị yếu sóng.\n\nThông số nổi bật:\n- Chuẩn Wi-Fi: Wi-Fi 5 (802.11ac)\n- Tốc độ: 300 Mbps (2.4 GHz), 867 Mbps (5 GHz)\n- Cổng: 1 Ethernet 10/100 Mbps\n- Ăng-ten: 2 ăng-ten ngoài\n- Độ phủ sóng: đến 110 m²\n- Quản lý: ứng dụng Tether'),
    ('PS-004', 'Pin sạc dự phòng MagSafe Ugreen MagFlow 10000mAh 25W', 1250000, 18,
     'Pin Sạc dự phòng', 'Công ty TNHH Ugreen Group Việt Nam',
     'Pin hít nam châm vào lưng điện thoại để sạc không dây, có cáp USB-C liền thân và màn hình báo lượng pin.\n\nThông số nổi bật:\n- Dung lượng: 10000 mAh\n- Công suất sạc: có dây 30 W, không dây 25 W\n- Cổng ra: 1 USB-C, 1 cáp USB-C, 1 MagSafe\n- Cổng vào: 1 USB-C, 1 cáp USB-C\n- Kích thước: 110.8 x 70 x 21 mm\n- Trọng lượng: 254 g'),
    ('GM-004', 'Máy chơi game cầm tay Lenovo Legion Go 2', 37990000, 5,
     'Gaming Gear, Play Station', 'Lenovo Việt Nam',
     'Máy chơi game cầm tay màn hình lớn, tay cầm tháo rời được, vừa chơi game vừa dùng như máy tính bảng Windows.\n\nThông số nổi bật:\n- Màn hình: 8.8 inch 1920 x 1200, 144 Hz, 100% DCI-P3\n- CPU: AMD Ryzen Z2 Extreme, 8 nhân, 16 luồng\n- Đồ họa: AMD Radeon tích hợp\n- Ổ cứng: 1 TB\n- Pin: 74 Wh\n- Hệ điều hành: Windows 11'),
    ('MA-004', 'Máy ảnh Sony Alpha a6700 (thân máy)', 29990000, 5,
     'Máy ảnh', 'Công ty TNHH Sony Electronics Việt Nam',
     'Máy ảnh cao cấp trong dòng APS-C của Sony, nhận diện chủ thể thông minh và quay chậm 4K. Giá bán cho thân máy, chưa gồm ống kính.\n\nThông số nổi bật:\n- Loại máy: Mirrorless, ngàm E-mount\n- Cảm biến: Exmor R CMOS APS-C 23,3 x 15,5 mm\n- Kích thước ảnh: 6192 x 4128 (26M)\n- Lấy nét nhận diện: người, động vật, chim, côn trùng, xe, tàu hỏa, máy bay\n- Màn trập: 1/4000 giây (cơ), 1/8000 giây (điện tử)\n- Kính ngắm: OLED 0,39 inch, 2,36 triệu điểm ảnh\n- Quay phim: 4K 120fps'),
    ('CB-004', 'Bàn phím không dây Logitech MX Keys Mini', 2450000, 15,
     'Chuột, Bàn phím', 'Logitech Việt Nam',
     'Bàn phím nhỏ gọn, gõ êm và có đèn nền trắng, chuyển nhanh giữa máy tính, máy tính bảng và điện thoại.\n\nThông số nổi bật:\n- Kiểu bàn phím: mini, 79 phím\n- Kết nối: Bluetooth Low Energy, tương thích đầu thu Logi Bolt (không đi kèm)\n- Khoảng cách kết nối: 10 mét\n- Đèn: LED trắng\n- Pin: 10 ngày mỗi lần sạc đầy, đến 5 tháng khi tắt đèn nền\n- Tương thích: Windows, macOS, iOS, iPadOS, Linux, ChromeOS, Android'),
    ('MT-004', 'Laptop Lenovo LOQ 15IRH11E 83Y9003VVN', 24990000, 9,
     'Máy tính', 'Lenovo Việt Nam',
     'Laptop chơi game có card RTX 3050 và màn hình màu chuẩn, vừa chơi game vừa học thiết kế, dựng phim cơ bản.\n\nThông số nổi bật:\n- Màn hình: 15.3 inch WUXGA 1920 x 1200, 300 nits, 100% sRGB\n- CPU: Intel Core 5 205H, 8 lõi, 12 luồng\n- Card đồ họa: NVIDIA GeForce RTX 3050 6 GB GDDR6\n- RAM: 8 GB DDR5-5200, nâng cấp tối đa 32 GB\n- Ổ cứng: 512 GB SSD M.2 PCIe 4.0\n- Pin: 60 Wh, sạc 135 W\n- Hệ điều hành: Windows 11 Home'),
    ('DT-004', 'Điện thoại Samsung Galaxy A37 5G 8GB 128GB', 10290000, 25,
     'Điện thoại', 'Công ty TNHH Điện tử Samsung Vina',
     'Điện thoại tầm trung có màn hình Super AMOLED mượt, pin lớn và kết nối 5G, đáp ứng tốt nhu cầu hằng ngày với chi phí hợp lý.\n\nThông số nổi bật:\n- Màn hình: 6.7 inch Super AMOLED, 1080 x 2340, 120 Hz, 1900 nits\n- Chip: Exynos 1480\n- RAM: 8 GB\n- Bộ nhớ trong: 128 GB\n- Camera sau: 50 MP chính, 12 MP góc siêu rộng, 5 MP macro\n- Camera trước: 12 MP\n- Pin: 5000 mAh\n- Kết nối: 5G, NFC\n- Hệ điều hành: Android 16\n- Ra mắt: 03/2026'),
    ('MH-003', 'Màn hình LG 24U411A-B 24 inch', 2290000, 22,
     'Màn hình', 'Công ty TNHH LG Electronics Việt Nam Hải Phòng',
     'Màn hình văn phòng có hình ảnh mượt 120 Hz, phù hợp học tập, làm việc và xem phim.\n\nThông số nổi bật:\n- Kích thước: 24 inch, tỉ lệ 16:9\n- Tấm nền: IPS\n- Độ phân giải: 1920 x 1080\n- Tần số quét: 120 Hz\n- Thời gian phản hồi: 5 ms\n- Cổng kết nối: D-Sub, HDMI\n- Treo tường: 100 x 100 mm'),
    ('DH-003', 'Đồng hồ thông minh Huawei Watch GT7 46mm', 5090000, 10,
     'Đồng hồ', 'Công ty TNHH MTV 1 Digital Technology (Huawei)',
     'Đồng hồ mặt tròn thể thao, màn hình rất sáng và pin dùng nhiều tuần, đi được với cả Android và iPhone.\n\nThông số nổi bật:\n- Màn hình: AMOLED 1.47 inch, 3000 nits\n- Đường kính mặt: 46 mm\n- Cổ tay phù hợp: 14 đến 21 cm\n- Pin: tối đa 21 ngày, dùng thường xuyên 12 ngày\n- Sức khỏe: nhịp tim, oxy trong máu, giấc ngủ, stress\n- Kết nối: GPS, nghe gọi qua Bluetooth\n- Tương thích: Android 9.0 trở lên, iOS 13.0 trở lên'),
    ('TB-003', 'Router Wi-Fi 7 TP-Link Archer BE220 BE3600', 1630000, 14,
     'Thiết bị mạng', 'Công ty TNHH TP-Link Technologies Việt Nam',
     'Bộ phát chuẩn Wi-Fi 7 mới, tốc độ cao cho xem phim 4K và chơi game trực tuyến.\n\nThông số nổi bật:\n- Chuẩn Wi-Fi: Wi-Fi 7 (802.11be)\n- Tốc độ: 688 Mbps (2.4 GHz), 2882 Mbps (5 GHz)\n- Cổng: 1 WAN 1 Gbps, 4 LAN 1 Gbps\n- Ăng-ten: 4 ăng-ten cố định\n- Quản lý: ứng dụng Tether'),
    ('PS-003', 'Pin sạc dự phòng Ugreen PB507 10000mAh 20W', 450000, 40,
     'Pin Sạc dự phòng', 'Công ty TNHH Ugreen Group Việt Nam',
     'Pin mỏng nhẹ bỏ vừa túi, sạc nhanh 20 W và sạc nhiều thiết bị cùng lúc với giá tiết kiệm.\n\nThông số nổi bật:\n- Dung lượng: 10000 mAh\n- Công suất sạc: 20 W\n- Cổng ra: 1 USB-C, 1 USB-A\n- Cổng vào: 1 USB-C\n- Lõi pin: Lithium-Polymer\n- An toàn: 13 lớp bảo vệ'),
    ('GM-003', 'Máy chơi game cầm tay ROG Xbox Ally X', 27490000, 6,
     'Gaming Gear, Play Station', 'ASUS Việt Nam',
     'Máy chơi game cầm tay chạy Windows, tay cầm kiểu Xbox và cấu hình mạnh, chơi được kho game PC ở mọi nơi.\n\nThông số nổi bật:\n- Màn hình: 7.0 inch IPS Full HD 1920 x 1080, 120 Hz, 500 nits\n- CPU: AMD Ryzen AI Z2 Extreme, 8 nhân, 16 luồng\n- RAM: 24 GB\n- Ổ cứng: 1 TB\n- Pin: 80 WHrs\n- Hệ điều hành: Windows 11 Home'),
    ('MA-003', 'Máy ảnh Vlog Sony ZV-E10 (thân máy)', 13490000, 6,
     'Máy ảnh', 'Công ty TNHH Sony Electronics Việt Nam',
     'Máy ảnh thiết kế cho người làm video, lấy nét theo mắt nhanh và thay được ống kính. Giá bán cho thân máy, chưa gồm ống kính.\n\nThông số nổi bật:\n- Loại máy: Mirrorless\n- Cảm biến: Exmor CMOS APS-C 23.5 x 15.6 mm\n- Kích thước ảnh: đến 6000 x 4000\n- Lấy nét: tự động, liên tục, thủ công, bám mắt theo thời gian thực\n- Màn trập: 1/4000 đến 30 giây\n- Quay phim: 4K'),
    ('CB-003', 'Chuột gaming không dây Asus ROG Strix Impact III WL', 990000, 18,
     'Chuột, Bàn phím', 'ASUS Việt Nam',
     'Chuột chơi game nhẹ, đối xứng, có đèn RGB và hai kiểu kết nối không dây, hợp với cả game bắn súng lẫn công việc.\n\nThông số nổi bật:\n- Độ phân giải: 36000 DPI\n- Kết nối: Bluetooth 5.1, sóng vô tuyến 2,4 GHz\n- Khoảng cách kết nối: 10 m\n- Đèn: LED RGB\n- Pin: 450 giờ khi tắt đèn\n- Tương thích: Windows 10, Windows 11'),
    ('MT-003', 'Laptop ASUS Vivobook 14 X1404VA-EB2313W', 15590000, 16,
     'Máy tính', 'ASUS Việt Nam',
     'Laptop văn phòng gọn nhẹ, nhiều cổng kết nối và có thể nâng cấp RAM, phù hợp cho sinh viên và công việc hằng ngày.\n\nThông số nổi bật:\n- Màn hình: 14 inch Full HD 1920 x 1080, chống chói, 250 nit\n- CPU: Intel Core 3 100U, 6 lõi, 8 luồng\n- Đồ họa: Intel Graphics\n- RAM: 8 GB DDR4 3200 MHz, có thể nâng cấp\n- Ổ cứng: 256 GB M.2 NVMe SSD\n- Pin: 42 WHrs\n- Cổng kết nối: 1 USB 2.0, 2 USB 3.2 Type-A, 1 USB 3.2 Type-C, HDMI 1.4, tai nghe 3.5 mm\n- Hệ điều hành: Windows 11 Home'),
    ('DT-003', 'Điện thoại Samsung Galaxy S26 Ultra 5G 12GB 256GB', 32490000, 10,
     'Điện thoại', 'Công ty TNHH Điện tử Samsung Vina',
     'Điện thoại đầu bảng của Samsung có bút S Pen, màn hình lớn và camera chính 200 MP, phù hợp cho người làm việc nhiều trên điện thoại.\n\nThông số nổi bật:\n- Màn hình: 6.9 inch Dynamic AMOLED 2X, 3120 x 1440, sáng tối đa 2600 nits\n- Chip: Snapdragon 8 Elite Gen 5\n- RAM: 12 GB\n- Bộ nhớ trong: 256 GB\n- Camera sau: 200 MP, 50 MP góc siêu rộng, 50 MP và 10 MP tele\n- Camera trước: 12 MP\n- Pin: 5000 mAh\n- Kết nối: 5G, NFC, 2 SIM (Nano SIM hoặc eSIM)\n- Hệ điều hành: Android 16\n- Ra mắt: 02/2026'),
    ('MH-002', 'Màn hình gaming Samsung Odyssey G3 G30H 24 inch', 2390000, 20,
     'Màn hình', 'Công ty TNHH Điện tử Samsung Vina',
     'Màn hình chơi game 24 inch tần số quét 200 Hz, giá vừa túi tiền cho góc máy sinh viên.\n\nThông số nổi bật:\n- Kích thước: 24 inch, tỉ lệ 16:9\n- Tấm nền: IPS\n- Độ phân giải: 1920 x 1080\n- Tần số quét: 200 Hz\n- Thời gian phản hồi: 1 ms\n- Cổng kết nối: DisplayPort 1.4, HDMI 2.0, tai nghe\n- Treo tường: 75 x 75 mm\n- Trọng lượng: 2.8 kg cả chân đế'),
    ('DH-002', 'Đồng hồ Apple Watch SE 3 40mm GPS dây cao su', 6590000, 15,
     'Đồng hồ', 'Công ty TNHH Apple Việt Nam',
     'Mẫu Apple Watch giá mềm hơn, vẫn có màn hình luôn bật và các tính năng theo dõi sức khỏe thiết yếu.\n\nThông số nổi bật:\n- Màn hình: Retina luôn bật, sáng đến 1000 nit\n- Đường kính mặt: 40 mm\n- Cổ tay phù hợp: 13 đến 18 cm\n- Pin: đến 18 giờ, chế độ tiết kiệm đến 32 giờ\n- Sức khỏe: nhịp tim, giấc ngủ, nhiệt độ, chu kỳ\n- Kết nối: nghe gọi qua Bluetooth\n- Tương thích: iPhone 11 trở lên, iOS 26 trở lên'),
    ('TB-002', 'Router Wi-Fi 6 TP-Link Archer AX12 Gigabit', 899000, 22,
     'Thiết bị mạng', 'Công ty TNHH TP-Link Technologies Việt Nam',
     'Bộ phát Wi-Fi 6 có cổng Gigabit, chạy ổn định cho gia đình nhiều thiết bị.\n\nThông số nổi bật:\n- Chuẩn Wi-Fi: Wi-Fi 6 (802.11ax)\n- Tốc độ: 300 Mbps (2.4 GHz), 1201 Mbps (5 GHz)\n- Cổng: 1 WAN Gigabit, 3 LAN Gigabit\n- Ăng-ten: 4 ăng-ten cố định\n- Độ phủ sóng: nhà 2 đến 3 phòng ngủ\n- Quản lý: ứng dụng Tether hoặc trang web'),
    ('PS-002', 'Pin sạc dự phòng Anker Zolo A110M 20000mAh 45W', 950000, 25,
     'Pin Sạc dự phòng', 'Công ty TNHH Anker Innovations (Việt Nam)',
     'Pin 20.000 mAh có sẵn 2 cáp USB-C, sạc nhanh điện thoại và máy tính bảng, không cần mang thêm dây.\n\nThông số nổi bật:\n- Dung lượng: 20.000 mAh\n- Công suất sạc: 45 W\n- Cổng ra: 2 cáp USB-C tích hợp, 1 USB-C, 1 USB-A\n- Cổng vào: 1 cáp USB-C, 1 USB-C\n- Kích thước: 12 x 7.3 x 3.1 cm\n- Trọng lượng: 420 g'),
    ('GM-002', 'Tay cầm chơi game PS5 DualSense', 2090000, 25,
     'Gaming Gear, Play Station', 'Công ty TNHH Sony Electronics Việt Nam',
     'Tay cầm chính hãng của PS5, phản hồi rung chân thực và cò bấm thay đổi lực, giúp chơi game nhập vai hơn.\n\nThông số nổi bật:\n- Kết nối: máy chơi game PS5\n- Cổng: 1 USB Type-C, 1 giắc tai nghe\n- Pin: Lithium-ion 1.560 mAh, sạc lại được\n- Cảm biến: chuyển động ba trục\n- Tính năng: Haptic Feedback, Adaptive Trigger, nút tắt micro'),
    ('MA-002', 'Máy ảnh Canon EOS R100 Kit RF-S18-45mm', 13290000, 8,
     'Máy ảnh', 'Công ty TNHH Canon Marketing Việt Nam',
     'Máy ảnh ống kính rời giá dễ tiếp cận, nhỏ nhẹ, phù hợp cho người bắt đầu học chụp ảnh hoặc đi du lịch.\n\nThông số nổi bật:\n- Loại máy: Mirrorless\n- Cảm biến: APS-C CMOS\n- Ống kính kèm máy: RF-S18-45mm f/4.5-6.3\n- Lấy nét: tự động từng ảnh, tự động liên tục, thủ công\n- Màn trập: 1/4000 đến 30 giây'),
    ('CB-002', 'Chuột gaming không dây Logitech G304 Lightspeed', 725000, 35,
     'Chuột, Bàn phím', 'Logitech Việt Nam',
     'Chuột chơi game không dây gọn nhẹ, độ trễ thấp và pin rất lâu, là lựa chọn tiết kiệm cho người mới.\n\nThông số nổi bật:\n- Độ phân giải: 200 đến 12000 DPI\n- Kết nối: không dây LIGHTSPEED\n- Pin: đến 250 giờ\n- Tương thích: Windows 7 trở lên, macOS 10.13 trở lên, ChromeOS'),
    ('MT-002', 'Laptop MacBook Neo 13 inch A18 Pro 2026 8GB 256GB', 18790000, 14,
     'Máy tính', 'Công ty TNHH Apple Việt Nam',
     'Mẫu MacBook dễ tiếp cận nhất của Apple, có nhiều màu trẻ trung, đủ dùng cho học tập, lướt web, soạn thảo và xem phim.\n\nThông số nổi bật:\n- Màn hình: 13 inch Liquid Retina, 2408 x 1506, 500 nit\n- Chip: Apple A18 Pro, CPU 6 lõi, GPU 5 lõi\n- RAM: 8 GB\n- Ổ cứng: 256 GB\n- Pin: xem video trực tuyến đến 16 giờ\n- Cổng kết nối: 1 USB 3 (USB-C), 1 USB 2 (USB-C), tai nghe 3,5 mm\n- Hệ điều hành: macOS'),
    ('DT-002', 'Điện thoại iPhone 17 256GB', 28290000, 18,
     'Điện thoại', 'Công ty TNHH Apple Việt Nam',
     'iPhone nhỏ gọn, màn hình sáng rõ ngoài trời và pin dùng thoải mái cả ngày, hợp với đa số nhu cầu học tập, làm việc và giải trí.\n\nThông số nổi bật:\n- Màn hình: 6.3 inch Super Retina XDR OLED, 2622 x 1206\n- Chip: Apple A19, GPU 5 lõi\n- Bộ nhớ trong: 256 GB\n- Camera sau: 48 MP chính chống rung, 48 MP góc siêu rộng\n- Camera trước: 18 MP Center Stage\n- Pin: xem video đến 30 giờ\n- Kết nối: 5G, NFC, nano-SIM và eSIM\n- Hệ điều hành: iOS 26\n- Ra mắt: 09/2025'),
    ('MH-001', 'Màn hình gaming Samsung Odyssey G5 G50F 27 inch', 4290000, 12,
     'Màn hình', 'Công ty TNHH Điện tử Samsung Vina',
     'Màn hình chơi game 2K tần số quét 180 Hz, chân đế nâng và xoay được, hợp cho game nhanh lẫn làm việc.\n\nThông số nổi bật:\n- Kích thước: 27 inch, tỉ lệ 16:9\n- Tấm nền: IPS\n- Độ phân giải: 2560 x 1440\n- Tần số quét: 180 Hz\n- Thời gian phản hồi: 1 ms\n- Cổng kết nối: DisplayPort 1.2, HDMI 2.0, tai nghe 3.5 mm\n- Treo tường: 100 x 100 mm\n- Trọng lượng: 4.1 kg cả chân đế'),
    ('DH-001', 'Đồng hồ Apple Watch Series 12 42mm GPS dây cao su', 11290000, 12,
     'Đồng hồ', 'Công ty TNHH Apple Việt Nam',
     'Đồng hồ thông minh cho người dùng iPhone, theo dõi sức khỏe và luyện tập, màn hình luôn bật dễ xem ngoài trời.\n\nThông số nổi bật:\n- Màn hình: Retina OLED LTPO3 luôn bật, sáng tối đa 2000 nit\n- Đường kính mặt: 42 mm\n- Pin: đến 24 giờ, chế độ tiết kiệm đến 38 giờ\n- Sức khỏe: nhịp tim, oxy trong máu, giấc ngủ, nhiệt độ\n- Kết nối: GPS, nghe gọi qua Bluetooth\n- Tương thích: iPhone 11 trở lên, iOS 27 trở lên'),
    ('TB-001', 'Router Wi-Fi TP-Link Archer C54 AC1200', 460000, 30,
     'Thiết bị mạng', 'Công ty TNHH TP-Link Technologies Việt Nam',
     'Bộ phát Wi-Fi băng tần kép giá rẻ, dễ cài bằng điện thoại, phù hợp căn hộ hoặc phòng trọ.\n\nThông số nổi bật:\n- Chuẩn Wi-Fi: Wi-Fi 5 (802.11ac)\n- Tốc độ: 300 Mbps (2.4 GHz), 867 Mbps (5 GHz)\n- Cổng: 1 WAN, 4 LAN\n- Ăng-ten: 4 ăng-ten cố định\n- Số người dùng: 25 đến 30\n- Độ phủ sóng: đến 25 m\n- Quản lý: ứng dụng Tether'),
    ('PS-001', 'Pin sạc dự phòng Anker A1695 25000mAh 165W', 1500000, 15,
     'Pin Sạc dự phòng', 'Công ty TNHH Anker Innovations (Việt Nam)',
     'Pin dung lượng lớn, sạc được cả laptop, có cáp rút gọn sẵn và màn hình hiển thị thông số sạc.\n\nThông số nổi bật:\n- Dung lượng: 25000 mAh\n- Công suất sạc: 165 W\n- Cổng ra: 1 USB-C, 1 USB-A, 2 dây cáp USB-C\n- Cổng vào: 1 USB-C\n- Kích thước: 15.7 x 5.4 x 4.9 cm\n- Trọng lượng: 595 g'),
    ('GM-001', 'Máy chơi game Sony PlayStation 5 Slim (bản ổ đĩa)', 20990000, 10,
     'Gaming Gear, Play Station', 'Công ty TNHH Sony Electronics Việt Nam',
     'Máy PS5 bản gọn hơn, có ổ đĩa để chơi cả đĩa game lẫn game tải về, nạp game nhanh nhờ ổ SSD 1TB.\n\nThông số nổi bật:\n- CPU: AMD Ryzen Zen 2, 8 lõi, 16 luồng, 3,5 GHz\n- GPU: AMD Radeon RDNA 2, 10,3 TFLOPS\n- Bộ nhớ: 16 GB GDDR6\n- Ổ cứng: SSD 1 TB\n- Ổ đĩa: Ultra HD Blu-ray\n- Hình ảnh: hỗ trợ TV 4K 120 Hz, TV 8K, VRR\n- Kết nối: Ethernet, Wi-Fi 802.11 a/b/g/n/ac/ax'),
    ('MA-001', 'Máy ảnh Canon EOS R50 Kit RF-S18-45mm', 17490000, 7,
     'Máy ảnh', 'Công ty TNHH Canon Marketing Việt Nam',
     'Máy ảnh không gương lật nhỏ gọn, màn hình xoay lật và quay phim 4K, dễ dùng cho người mới và người làm vlog.\n\nThông số nổi bật:\n- Loại máy: Mirrorless\n- Cảm biến: APS-C CMOS\n- Ống kính kèm máy: RF-S18-45mm f/4.5-6.3 IS STM\n- Lấy nét: Dual Pixel CMOS AF II, tự động và thủ công\n- Màn trập điện tử: 1/8000 đến 30 giây\n- Quay phim: 4K/30p\n- Màn hình: xoay lật 3 inch'),
    ('CB-001', 'Chuột không dây Logitech MX Master 4', 2890000, 20,
     'Chuột, Bàn phím', 'Logitech Việt Nam',
     'Chuột cao cấp cho dân văn phòng và thiết kế, dáng ôm tay, có phản hồi rung và cuộn nhanh, dùng được với nhiều hệ điều hành.\n\nThông số nổi bật:\n- Độ phân giải: 200 đến 8000 DPI\n- Kết nối: Bluetooth, đầu thu USB\n- Khoảng cách kết nối: 10 m\n- Pin: đến 70 ngày mỗi lần sạc đầy, sạc 1 phút dùng 3 giờ\n- Tương thích: Windows 10 trở lên, macOS 13 trở lên, Linux, ChromeOS'),
    ('MT-001', 'Laptop MacBook Air M5 13 inch 2026 16GB 512GB', 34890000, 10,
     'Máy tính', 'Công ty TNHH Apple Việt Nam',
     'Laptop mỏng nhẹ của Apple dùng chip M5, chạy êm và pin lâu, phù hợp cho học tập, văn phòng và chỉnh sửa ảnh.\n\nThông số nổi bật:\n- Màn hình: 13.6 inch Liquid Retina, 2560 x 1664, 500 nit\n- Chip: Apple M5, CPU 10 lõi, GPU 8 lõi\n- RAM: 16 GB\n- Ổ cứng: 512 GB\n- Pin: xem video trực tuyến đến 18 giờ\n- Cổng kết nối: MagSafe 3, 2 cổng Thunderbolt 4, tai nghe 3,5 mm\n- Hệ điều hành: macOS'),
    ('DT-001', 'Điện thoại iPhone 18 Pro Max 256GB', 39990000, 12,
     'Điện thoại', 'Công ty TNHH Apple Việt Nam',
     'Mẫu iPhone cao cấp nhất năm 2026 với màn hình lớn, chip A20 Pro và cụm ba camera 48 MP, dành cho người thích quay phim, chụp ảnh và chơi game nặng.\n\nThông số nổi bật:\n- Màn hình: 6.9 inch Super Retina XDR, 2868 x 1320, 120 Hz\n- Chip: Apple A20 Pro, GPU 7 lõi\n- Bộ nhớ trong: 256 GB\n- Camera sau: 48 MP chính, 48 MP góc siêu rộng, 48 MP tele\n- Camera trước: 18 MP Center Stage\n- Kết nối: 5G, NFC, Nano-SIM và eSIM\n- Hệ điều hành: iOS 27\n- Ra mắt: 09/2026');

-- 5. Hình ảnh trong public/uploads/products/, ảnh số 1 là ảnh chính
CREATE TEMPORARY TABLE catalog_images (
    ProductCode VARCHAR(50) NOT NULL,
    SortOrder INT NOT NULL,
    ImageFile VARCHAR(255) NOT NULL,
    PRIMARY KEY (ProductCode, SortOrder)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO catalog_images (ProductCode, SortOrder, ImageFile) VALUES
    ('MH-006', 1, 'cps-xiaomi-a27qi-1.webp'),
    ('MH-006', 2, 'cps-xiaomi-a27qi-2.webp'),
    ('MH-006', 3, 'cps-xiaomi-a27qi-3.webp'),
    ('MH-006', 4, 'cps-xiaomi-a27qi-4.webp'),
    ('DH-006', 1, 'cps-oppo-watch-5-1.webp'),
    ('DH-006', 2, 'cps-oppo-watch-5-2.webp'),
    ('DH-006', 3, 'cps-oppo-watch-5-3.webp'),
    ('DH-006', 4, 'cps-oppo-watch-5-4.webp'),
    ('TB-006', 1, 'cps-asus-rt-be50-1.webp'),
    ('TB-006', 2, 'cps-asus-rt-be50-2.webp'),
    ('TB-006', 3, 'cps-asus-rt-be50-3.webp'),
    ('TB-006', 4, 'cps-asus-rt-be50-4.webp'),
    ('TB-006', 5, 'cps-asus-rt-be50-5.webp'),
    ('PS-006', 1, 'cps-samsung-eb-p4520x-1.webp'),
    ('PS-006', 2, 'cps-samsung-eb-p4520x-2.webp'),
    ('PS-006', 3, 'cps-samsung-eb-p4520x-3.webp'),
    ('PS-006', 4, 'cps-samsung-eb-p4520x-4.webp'),
    ('PS-006', 5, 'cps-samsung-eb-p4520x-5.webp'),
    ('GM-006', 1, 'cps-logitech-g502-x-1.webp'),
    ('GM-006', 2, 'cps-logitech-g502-x-2.webp'),
    ('GM-006', 3, 'cps-logitech-g502-x-3.webp'),
    ('GM-006', 4, 'cps-logitech-g502-x-4.webp'),
    ('GM-006', 5, 'cps-logitech-g502-x-5.webp'),
    ('MA-006', 1, 'cps-instax-mini-evo-1.webp'),
    ('MA-006', 2, 'cps-instax-mini-evo-2.webp'),
    ('MA-006', 3, 'cps-instax-mini-evo-3.webp'),
    ('MA-006', 4, 'cps-instax-mini-evo-4.webp'),
    ('MA-006', 5, 'cps-instax-mini-evo-5.webp'),
    ('CB-006', 1, 'cps-asus-tuf-k3-gen-ii-1.webp'),
    ('CB-006', 2, 'cps-asus-tuf-k3-gen-ii-2.webp'),
    ('CB-006', 3, 'cps-asus-tuf-k3-gen-ii-3.webp'),
    ('CB-006', 4, 'cps-asus-tuf-k3-gen-ii-4.webp'),
    ('CB-006', 5, 'cps-asus-tuf-k3-gen-ii-5.webp'),
    ('MT-006', 1, 'cps-acer-nitro-propanel-1.webp'),
    ('MT-006', 2, 'cps-acer-nitro-propanel-2.webp'),
    ('MT-006', 3, 'cps-acer-nitro-propanel-3.webp'),
    ('MT-006', 4, 'cps-acer-nitro-propanel-4.webp'),
    ('MT-006', 5, 'cps-acer-nitro-propanel-5.webp'),
    ('DT-006', 1, 'cps-redmi-note-17-1.webp'),
    ('DT-006', 2, 'cps-redmi-note-17-2.webp'),
    ('DT-006', 3, 'cps-redmi-note-17-3.webp'),
    ('DT-006', 4, 'cps-redmi-note-17-4.webp'),
    ('DT-006', 5, 'cps-redmi-note-17-5.webp'),
    ('MH-005', 1, 'cps-asus-tuf-vg27aq5f-1.webp'),
    ('MH-005', 2, 'cps-asus-tuf-vg27aq5f-2.webp'),
    ('MH-005', 3, 'cps-asus-tuf-vg27aq5f-3.webp'),
    ('MH-005', 4, 'cps-asus-tuf-vg27aq5f-4.webp'),
    ('MH-005', 5, 'cps-asus-tuf-vg27aq5f-5.webp'),
    ('DH-005', 1, 'cps-redmi-watch-5-active-1.webp'),
    ('DH-005', 2, 'cps-redmi-watch-5-active-2.webp'),
    ('DH-005', 3, 'cps-redmi-watch-5-active-3.webp'),
    ('DH-005', 4, 'cps-redmi-watch-5-active-4.webp'),
    ('DH-005', 5, 'cps-redmi-watch-5-active-5.webp'),
    ('TB-005', 1, 'cps-asus-rt-ax52-1.webp'),
    ('TB-005', 2, 'cps-asus-rt-ax52-2.webp'),
    ('TB-005', 3, 'cps-asus-rt-ax52-3.webp'),
    ('TB-005', 4, 'cps-asus-rt-ax52-4.webp'),
    ('TB-005', 5, 'cps-asus-rt-ax52-5.webp'),
    ('PS-005', 1, 'cps-xiaomi-20000mah-1.webp'),
    ('PS-005', 2, 'cps-xiaomi-20000mah-2.webp'),
    ('PS-005', 3, 'cps-xiaomi-20000mah-3.webp'),
    ('PS-005', 4, 'cps-xiaomi-20000mah-4.webp'),
    ('PS-005', 5, 'cps-xiaomi-20000mah-5.webp'),
    ('GM-005', 1, 'cps-sony-inzone-h9-1.webp'),
    ('GM-005', 2, 'cps-sony-inzone-h9-2.webp'),
    ('GM-005', 3, 'cps-sony-inzone-h9-3.webp'),
    ('GM-005', 4, 'cps-sony-inzone-h9-4.webp'),
    ('GM-005', 5, 'cps-sony-inzone-h9-5.webp'),
    ('MA-005', 1, 'cps-fujifilm-x-m5-1.webp'),
    ('MA-005', 2, 'cps-fujifilm-x-m5-2.webp'),
    ('MA-005', 3, 'cps-fujifilm-x-m5-3.webp'),
    ('MA-005', 4, 'cps-fujifilm-x-m5-4.webp'),
    ('MA-005', 5, 'cps-fujifilm-x-m5-5.webp'),
    ('CB-005', 1, 'cps-logitech-pebble-k380s-1.webp'),
    ('CB-005', 2, 'cps-logitech-pebble-k380s-2.webp'),
    ('CB-005', 3, 'cps-logitech-pebble-k380s-3.webp'),
    ('CB-005', 4, 'cps-logitech-pebble-k380s-4.webp'),
    ('CB-005', 5, 'cps-logitech-pebble-k380s-5.webp'),
    ('MT-005', 1, 'cps-lenovo-ideapad-slim-3-1.webp'),
    ('MT-005', 2, 'cps-lenovo-ideapad-slim-3-2.webp'),
    ('MT-005', 3, 'cps-lenovo-ideapad-slim-3-3.webp'),
    ('MT-005', 4, 'cps-lenovo-ideapad-slim-3-4.webp'),
    ('MT-005', 5, 'cps-lenovo-ideapad-slim-3-5.webp'),
    ('DT-005', 1, 'cps-oppo-find-x10-1.webp'),
    ('DT-005', 2, 'cps-oppo-find-x10-2.webp'),
    ('DT-005', 3, 'cps-oppo-find-x10-3.webp'),
    ('DT-005', 4, 'cps-oppo-find-x10-4.webp'),
    ('DT-005', 5, 'cps-oppo-find-x10-5.webp'),
    ('MH-004', 1, 'cps-lg-ultragear-27g411a-1.webp'),
    ('MH-004', 2, 'cps-lg-ultragear-27g411a-2.webp'),
    ('MH-004', 3, 'cps-lg-ultragear-27g411a-3.webp'),
    ('MH-004', 4, 'cps-lg-ultragear-27g411a-4.webp'),
    ('MH-004', 5, 'cps-lg-ultragear-27g411a-5.webp'),
    ('DH-004', 1, 'cps-garmin-forerunner-165-1.webp'),
    ('DH-004', 2, 'cps-garmin-forerunner-165-2.webp'),
    ('DH-004', 3, 'cps-garmin-forerunner-165-3.webp'),
    ('DH-004', 4, 'cps-garmin-forerunner-165-4.webp'),
    ('DH-004', 5, 'cps-garmin-forerunner-165-5.webp'),
    ('TB-004', 1, 'cps-tplink-re315-1.webp'),
    ('TB-004', 2, 'cps-tplink-re315-2.webp'),
    ('TB-004', 3, 'cps-tplink-re315-3.webp'),
    ('TB-004', 4, 'cps-tplink-re315-4.webp'),
    ('TB-004', 5, 'cps-tplink-re315-5.webp'),
    ('PS-004', 1, 'cps-ugreen-magflow-1.webp'),
    ('PS-004', 2, 'cps-ugreen-magflow-2.webp'),
    ('PS-004', 3, 'cps-ugreen-magflow-3.webp'),
    ('PS-004', 4, 'cps-ugreen-magflow-4.webp'),
    ('GM-004', 1, 'cps-lenovo-legion-go-2-1.webp'),
    ('GM-004', 2, 'cps-lenovo-legion-go-2-2.webp'),
    ('GM-004', 3, 'cps-lenovo-legion-go-2-3.webp'),
    ('GM-004', 4, 'cps-lenovo-legion-go-2-4.webp'),
    ('GM-004', 5, 'cps-lenovo-legion-go-2-5.webp'),
    ('MA-004', 1, 'cps-sony-a6700-1.webp'),
    ('MA-004', 2, 'cps-sony-a6700-2.webp'),
    ('MA-004', 3, 'cps-sony-a6700-3.webp'),
    ('MA-004', 4, 'cps-sony-a6700-4.webp'),
    ('MA-004', 5, 'cps-sony-a6700-5.webp'),
    ('CB-004', 1, 'cps-logitech-mx-keys-mini-1.webp'),
    ('CB-004', 2, 'cps-logitech-mx-keys-mini-2.webp'),
    ('CB-004', 3, 'cps-logitech-mx-keys-mini-3.webp'),
    ('CB-004', 4, 'cps-logitech-mx-keys-mini-4.webp'),
    ('CB-004', 5, 'cps-logitech-mx-keys-mini-5.webp'),
    ('MT-004', 1, 'cps-lenovo-loq-15-1.webp'),
    ('MT-004', 2, 'cps-lenovo-loq-15-2.webp'),
    ('MT-004', 3, 'cps-lenovo-loq-15-3.webp'),
    ('MT-004', 4, 'cps-lenovo-loq-15-4.webp'),
    ('MT-004', 5, 'cps-lenovo-loq-15-5.webp'),
    ('DT-004', 1, 'cps-galaxy-a37-1.webp'),
    ('DT-004', 2, 'cps-galaxy-a37-2.webp'),
    ('DT-004', 3, 'cps-galaxy-a37-3.webp'),
    ('DT-004', 4, 'cps-galaxy-a37-4.webp'),
    ('DT-004', 5, 'cps-galaxy-a37-5.webp'),
    ('MH-003', 1, 'cps-lg-24u411a-1.webp'),
    ('MH-003', 2, 'cps-lg-24u411a-2.webp'),
    ('MH-003', 3, 'cps-lg-24u411a-3.webp'),
    ('MH-003', 4, 'cps-lg-24u411a-4.webp'),
    ('MH-003', 5, 'cps-lg-24u411a-5.webp'),
    ('DH-003', 1, 'cps-huawei-watch-gt7-1.webp'),
    ('DH-003', 2, 'cps-huawei-watch-gt7-2.webp'),
    ('DH-003', 3, 'cps-huawei-watch-gt7-3.webp'),
    ('DH-003', 4, 'cps-huawei-watch-gt7-4.webp'),
    ('DH-003', 5, 'cps-huawei-watch-gt7-5.webp'),
    ('TB-003', 1, 'cps-tplink-archer-be220-1.webp'),
    ('TB-003', 2, 'cps-tplink-archer-be220-2.webp'),
    ('TB-003', 3, 'cps-tplink-archer-be220-3.webp'),
    ('TB-003', 4, 'cps-tplink-archer-be220-4.webp'),
    ('PS-003', 1, 'cps-ugreen-pb507-1.webp'),
    ('PS-003', 2, 'cps-ugreen-pb507-2.webp'),
    ('PS-003', 3, 'cps-ugreen-pb507-3.webp'),
    ('PS-003', 4, 'cps-ugreen-pb507-4.webp'),
    ('PS-003', 5, 'cps-ugreen-pb507-5.webp'),
    ('GM-003', 1, 'cps-rog-xbox-ally-x-1.webp'),
    ('GM-003', 2, 'cps-rog-xbox-ally-x-2.webp'),
    ('GM-003', 3, 'cps-rog-xbox-ally-x-3.webp'),
    ('GM-003', 4, 'cps-rog-xbox-ally-x-4.webp'),
    ('GM-003', 5, 'cps-rog-xbox-ally-x-5.webp'),
    ('MA-003', 1, 'cps-sony-zv-e10-1.webp'),
    ('MA-003', 2, 'cps-sony-zv-e10-2.webp'),
    ('MA-003', 3, 'cps-sony-zv-e10-3.webp'),
    ('MA-003', 4, 'cps-sony-zv-e10-4.webp'),
    ('MA-003', 5, 'cps-sony-zv-e10-5.webp'),
    ('CB-003', 1, 'cps-asus-strix-impact-iii-1.webp'),
    ('CB-003', 2, 'cps-asus-strix-impact-iii-2.webp'),
    ('CB-003', 3, 'cps-asus-strix-impact-iii-3.webp'),
    ('CB-003', 4, 'cps-asus-strix-impact-iii-4.webp'),
    ('CB-003', 5, 'cps-asus-strix-impact-iii-5.webp'),
    ('MT-003', 1, 'cps-asus-vivobook-14-1.webp'),
    ('MT-003', 2, 'cps-asus-vivobook-14-2.webp'),
    ('MT-003', 3, 'cps-asus-vivobook-14-3.webp'),
    ('MT-003', 4, 'cps-asus-vivobook-14-4.webp'),
    ('MT-003', 5, 'cps-asus-vivobook-14-5.webp'),
    ('DT-003', 1, 'cps-galaxy-s26-ultra-1.webp'),
    ('DT-003', 2, 'cps-galaxy-s26-ultra-2.webp'),
    ('DT-003', 3, 'cps-galaxy-s26-ultra-3.webp'),
    ('DT-003', 4, 'cps-galaxy-s26-ultra-4.webp'),
    ('DT-003', 5, 'cps-galaxy-s26-ultra-5.webp'),
    ('MH-002', 1, 'cps-samsung-odyssey-g3-1.webp'),
    ('MH-002', 2, 'cps-samsung-odyssey-g3-2.webp'),
    ('MH-002', 3, 'cps-samsung-odyssey-g3-3.webp'),
    ('MH-002', 4, 'cps-samsung-odyssey-g3-4.webp'),
    ('MH-002', 5, 'cps-samsung-odyssey-g3-5.webp'),
    ('DH-002', 1, 'cps-apple-watch-se-3-1.webp'),
    ('DH-002', 2, 'cps-apple-watch-se-3-2.webp'),
    ('DH-002', 3, 'cps-apple-watch-se-3-3.webp'),
    ('DH-002', 4, 'cps-apple-watch-se-3-4.webp'),
    ('TB-002', 1, 'cps-tplink-archer-ax12-1.webp'),
    ('TB-002', 2, 'cps-tplink-archer-ax12-2.webp'),
    ('TB-002', 3, 'cps-tplink-archer-ax12-3.webp'),
    ('TB-002', 4, 'cps-tplink-archer-ax12-4.webp'),
    ('PS-002', 1, 'cps-anker-zolo-a110m-1.webp'),
    ('PS-002', 2, 'cps-anker-zolo-a110m-2.webp'),
    ('PS-002', 3, 'cps-anker-zolo-a110m-3.webp'),
    ('PS-002', 4, 'cps-anker-zolo-a110m-4.webp'),
    ('PS-002', 5, 'cps-anker-zolo-a110m-5.webp'),
    ('GM-002', 1, 'cps-dualsense-1.webp'),
    ('GM-002', 2, 'cps-dualsense-2.webp'),
    ('GM-002', 3, 'cps-dualsense-3.webp'),
    ('GM-002', 4, 'cps-dualsense-4.webp'),
    ('GM-002', 5, 'cps-dualsense-5.webp'),
    ('MA-002', 1, 'cps-canon-eos-r100-1.webp'),
    ('MA-002', 2, 'cps-canon-eos-r100-2.webp'),
    ('MA-002', 3, 'cps-canon-eos-r100-3.webp'),
    ('MA-002', 4, 'cps-canon-eos-r100-4.webp'),
    ('CB-002', 1, 'cps-logitech-g304-1.webp'),
    ('CB-002', 2, 'cps-logitech-g304-2.webp'),
    ('CB-002', 3, 'cps-logitech-g304-3.webp'),
    ('CB-002', 4, 'cps-logitech-g304-4.webp'),
    ('CB-002', 5, 'cps-logitech-g304-5.webp'),
    ('MT-002', 1, 'cps-macbook-neo-1.webp'),
    ('MT-002', 2, 'cps-macbook-neo-2.webp'),
    ('MT-002', 3, 'cps-macbook-neo-3.webp'),
    ('MT-002', 4, 'cps-macbook-neo-4.webp'),
    ('MT-002', 5, 'cps-macbook-neo-5.webp'),
    ('DT-002', 1, 'cps-iphone-17-1.webp'),
    ('DT-002', 2, 'cps-iphone-17-2.webp'),
    ('DT-002', 3, 'cps-iphone-17-3.webp'),
    ('DT-002', 4, 'cps-iphone-17-4.webp'),
    ('DT-002', 5, 'cps-iphone-17-5.webp'),
    ('MH-001', 1, 'cps-samsung-odyssey-g5-1.webp'),
    ('MH-001', 2, 'cps-samsung-odyssey-g5-2.webp'),
    ('MH-001', 3, 'cps-samsung-odyssey-g5-3.webp'),
    ('MH-001', 4, 'cps-samsung-odyssey-g5-4.webp'),
    ('MH-001', 5, 'cps-samsung-odyssey-g5-5.webp'),
    ('DH-001', 1, 'cps-apple-watch-s12-1.webp'),
    ('DH-001', 2, 'cps-apple-watch-s12-2.webp'),
    ('DH-001', 3, 'cps-apple-watch-s12-3.webp'),
    ('DH-001', 4, 'cps-apple-watch-s12-4.webp'),
    ('DH-001', 5, 'cps-apple-watch-s12-5.webp'),
    ('TB-001', 1, 'cps-tplink-archer-c54-1.webp'),
    ('TB-001', 2, 'cps-tplink-archer-c54-2.webp'),
    ('TB-001', 3, 'cps-tplink-archer-c54-3.webp'),
    ('TB-001', 4, 'cps-tplink-archer-c54-4.webp'),
    ('TB-001', 5, 'cps-tplink-archer-c54-5.webp'),
    ('PS-001', 1, 'cps-anker-a1695-1.webp'),
    ('PS-001', 2, 'cps-anker-a1695-2.webp'),
    ('PS-001', 3, 'cps-anker-a1695-3.webp'),
    ('PS-001', 4, 'cps-anker-a1695-4.webp'),
    ('GM-001', 1, 'cps-ps5-slim-1.webp'),
    ('GM-001', 2, 'cps-ps5-slim-2.webp'),
    ('GM-001', 3, 'cps-ps5-slim-3.webp'),
    ('GM-001', 4, 'cps-ps5-slim-4.webp'),
    ('MA-001', 1, 'cps-canon-eos-r50-1.webp'),
    ('MA-001', 2, 'cps-canon-eos-r50-2.webp'),
    ('MA-001', 3, 'cps-canon-eos-r50-3.webp'),
    ('MA-001', 4, 'cps-canon-eos-r50-4.webp'),
    ('MA-001', 5, 'cps-canon-eos-r50-5.webp'),
    ('CB-001', 1, 'cps-logitech-mx-master-4-1.webp'),
    ('CB-001', 2, 'cps-logitech-mx-master-4-2.webp'),
    ('CB-001', 3, 'cps-logitech-mx-master-4-3.webp'),
    ('CB-001', 4, 'cps-logitech-mx-master-4-4.webp'),
    ('CB-001', 5, 'cps-logitech-mx-master-4-5.webp'),
    ('MT-001', 1, 'cps-macbook-air-m5-1.webp'),
    ('MT-001', 2, 'cps-macbook-air-m5-2.webp'),
    ('MT-001', 3, 'cps-macbook-air-m5-3.webp'),
    ('MT-001', 4, 'cps-macbook-air-m5-4.webp'),
    ('MT-001', 5, 'cps-macbook-air-m5-5.webp'),
    ('DT-001', 1, 'cps-iphone-18-pro-max-1.webp'),
    ('DT-001', 2, 'cps-iphone-18-pro-max-2.webp'),
    ('DT-001', 3, 'cps-iphone-18-pro-max-3.webp'),
    ('DT-001', 4, 'cps-iphone-18-pro-max-4.webp'),
    ('DT-001', 5, 'cps-iphone-18-pro-max-5.webp');

START TRANSACTION;

INSERT INTO categories (CategoryName, Description)
SELECT cc.CategoryName, cc.Description
FROM catalog_categories cc
WHERE NOT EXISTS (SELECT 1 FROM categories c WHERE c.CategoryName = cc.CategoryName)
ORDER BY cc.Position;

UPDATE categories c
INNER JOIN catalog_categories cc ON cc.CategoryName = c.CategoryName
SET c.Description = cc.Description
WHERE COALESCE(TRIM(c.Description), '') = '';

INSERT INTO suppliers (SupplierName, Address, City, PostalCode, Country, Phone)
SELECT cs.SupplierName, cs.Address, cs.City, cs.PostalCode, 'Việt Nam', cs.Phone
FROM catalog_suppliers cs
WHERE NOT EXISTS (SELECT 1 FROM suppliers s WHERE s.SupplierName = cs.SupplierName)
ORDER BY cs.Position;

-- Sản phẩm đang gắn với hai nhà cung cấp mẫu được chuyển sang nhà cung cấp của hãng
UPDATE products p
INNER JOIN suppliers sample ON sample.SupplierID = p.SupplierID
    AND sample.SupplierName IN ('Công ty Công nghệ ABC', 'Công ty Thiết bị XYZ')
INNER JOIN (
    SELECT branded.ProductID, s.SupplierID,
        ROW_NUMBER() OVER (
            PARTITION BY branded.ProductID ORDER BY cs.Position, s.SupplierID
        ) AS Priority
    FROM products branded
    INNER JOIN catalog_suppliers cs ON REGEXP_LIKE(
        branded.ProductName,
        CONCAT('(^|[^a-z0-9])(', cs.BrandPattern, ')([^a-z]|$)'), 'i'
    )
    INNER JOIN suppliers s ON s.SupplierName = cs.SupplierName
) AS official ON official.ProductID = p.ProductID AND official.Priority = 1
SET p.SupplierID = official.SupplierID;

INSERT INTO shippers (ShipperName, Phone)
SELECT cs.ShipperName, cs.Phone
FROM catalog_shippers cs
WHERE NOT EXISTS (SELECT 1 FROM shippers s WHERE s.ShipperName = cs.ShipperName)
ORDER BY cs.Position;

-- Thay số điện thoại mẫu bằng tổng đài thật
UPDATE shippers SET Phone = '1900636677'
WHERE ShipperName = 'Giao hàng nhanh' AND Phone = '19001001';
UPDATE shippers SET Phone = '19006092'
WHERE ShipperName = 'Giao hàng tiết kiệm' AND Phone = '19001002';

INSERT INTO products
    (ProductCode, ProductName, Description, Unit, Price,
     StockQuantity, IsActive, SupplierID, CategoryID)
SELECT
    cp.ProductCode, cp.ProductName, cp.Description, 'Chiếc', cp.Price,
    cp.StockQuantity, TRUE,
    (SELECT MIN(s.SupplierID) FROM suppliers s WHERE s.SupplierName = cp.SupplierName),
    (SELECT MIN(c.CategoryID) FROM categories c WHERE c.CategoryName = cp.CategoryName)
FROM catalog_products cp
WHERE NOT EXISTS (
    SELECT 1 FROM products p
    WHERE p.ProductCode = cp.ProductCode OR p.ProductName = cp.ProductName
)
ORDER BY cp.Position;

-- Chỉ thêm ảnh cho sản phẩm của tệp này chưa có ảnh nào
INSERT INTO product_images (ProductID, ImageFile, AltText, IsPrimary, SortOrder)
SELECT
    p.ProductID, ci.ImageFile,
    CONCAT(cp.ProductName, IF(ci.SortOrder = 1, ' - ảnh chính', CONCAT(' - ảnh ', ci.SortOrder))),
    ci.SortOrder = 1, ci.SortOrder
FROM catalog_images ci
INNER JOIN catalog_products cp ON cp.ProductCode = ci.ProductCode
INNER JOIN products p ON p.ProductCode = cp.ProductCode AND p.ProductName = cp.ProductName
LEFT JOIN product_images existing ON existing.ProductID = p.ProductID
WHERE existing.ProductID IS NULL
ORDER BY cp.Position, ci.SortOrder;

COMMIT;

DROP TEMPORARY TABLE catalog_categories, catalog_suppliers, catalog_shippers,
    catalog_products, catalog_images;
