# TiKaTravel – Hệ thống quản lý và đặt tour du lịch trực tuyến ứng dụng AI trong phân tích và dự báo nhu cầu khách hàng.

TiKaTravel là dự án xây dựng hệ thống quản lý và đặt tour du lịch trực tuyến, hướng đến việc số hóa các hoạt động kinh doanh tour và hỗ trợ nhà quản lý khai thác dữ liệu để phân tích xu hướng, dự báo nhu cầu khách hàng.

Dự án được phát triển theo mô hình **MVC (Model – View – Controller)**. Hệ thống hướng đến hai nhóm người dùng chính là **Khách hàng** và **Quản trị viên**, đồng thời định hướng tích hợp một dịch vụ AI riêng để phân tích dữ liệu và dự báo nhu cầu đặt tour.

> **Tên đề tài:** Xây dựng hệ thống quản lý và đặt tour du lịch trực tuyến ứng dụng AI trong phân tích và dự báo nhu cầu khách hàng.

## Mục tiêu dự án

- Xây dựng nền tảng tập trung để khách hàng tìm kiếm, xem thông tin và đặt tour trực tuyến.
- Hỗ trợ quản trị viên quản lý dữ liệu tour và theo dõi hoạt động đặt tour.
- Lưu trữ dữ liệu phát sinh trong quá trình sử dụng như lịch sử đặt tour, số lượng khách, thời gian đặt, điểm đến và doanh thu.
- Khai thác dữ liệu lịch sử để phân tích xu hướng và dự báo nhu cầu đặt tour trong các giai đoạn tiếp theo.
- Cung cấp thông tin và biểu đồ trực quan giúp nhà quản lý tham khảo khi lập kế hoạch kinh doanh, điều chỉnh lịch khởi hành và phân bổ nguồn lực.

## Chức năng hệ thống

### 1. Phân hệ khách hàng

- Đăng ký và đăng nhập tài khoản.
- Tìm kiếm tour theo tên tour hoặc điểm đến.
- Xem thông tin chi tiết tour, giá tour, điểm đến và thời lượng.
- Gửi yêu cầu đặt tour, chọn ngày khởi hành và số lượng khách.
- Chọn phương thức thanh toán.
- Theo dõi lịch sử và trạng thái đặt tour.
- Gửi đánh giá, nhận xét về tour.

### 2. Phân hệ quản trị

- Đăng nhập bằng tài khoản quản trị.
- Xem dashboard tổng quan.
- Theo dõi số lượng khách hàng, tour, đơn đặt tour và doanh thu.
- Thêm tour và xem danh sách tour.
- Theo dõi danh sách đơn đặt tour.
- Xem thống kê nhu cầu theo tour và điểm đến.

### 3. Phân hệ phân tích và dự báo AI – định hướng của đề tài

Dịch vụ AI được định hướng tách biệt với ứng dụng web PHP và giao tiếp thông qua API. Quy trình nghiệp vụ dự kiến:

1. Thu thập dữ liệu lịch sử từ cơ sở dữ liệu, gồm thời điểm đặt tour, số lượng khách, điểm đến, số đơn và doanh thu.
2. Tiền xử lý dữ liệu: làm sạch, chuẩn hóa và tổng hợp dữ liệu theo khoảng thời gian.
3. Phân tích xu hướng nhu cầu theo tour, điểm đến và thời gian.
4. Sử dụng mô hình Machine Learning xây dựng bằng Python để dự báo nhu cầu đặt tour.
5. Dịch vụ AI trả kết quả dưới dạng JSON cho ứng dụng web.
6. Giao diện quản trị hiển thị kết quả dự báo bằng biểu đồ và thông tin hỗ trợ ra quyết định.

**Trạng thái hiện tại:** source code khởi tạo đã có trang thống kê nhu cầu cơ bản dựa trên dữ liệu booking. Đây là thống kê mô tả/baseline, chưa phải mô hình Machine Learning đã huấn luyện và đánh giá. Dịch vụ Python, API dự báo và biểu đồ dự báo sẽ được phát triển ở giai đoạn tiếp theo.

## Công nghệ sử dụng

| Thành phần | Công nghệ |
|---|---|
| Backend | PHP 8 |
| Kiến trúc | MVC (Model – View – Controller) |
| Cơ sở dữ liệu | MySQL |
| Truy cập dữ liệu | PDO |
| Frontend | HTML5, CSS3, JavaScript |
| Môi trường phát triển | XAMPP, Apache |
| Định hướng AI | Python, Machine Learning, REST API |
| Mô hình hóa hệ thống | UML |

## Kiến trúc thư mục

```text
TiKaTravel/
├── app/
│   ├── config/          # Cấu hình ứng dụng và kết nối CSDL
│   ├── controllers/     # Tiếp nhận request, điều phối nghiệp vụ
│   ├── core/            # Controller, Router, Database
│   ├── helpers/         # Hàm hỗ trợ dùng chung
│   ├── models/          # Truy vấn và thao tác dữ liệu
│   └── views/           # Giao diện người dùng
│       ├── layouts/
│       ├── home/
│       ├── auth/
│       ├── tours/
│       ├── bookings/
│       └── admin/
├── database/
│   └── tekatravel.sql   # Cấu trúc và dữ liệu mẫu
├── public/
│   ├── assets/
│   │   ├── css/
│   │   └── js/
│   └── index.php        # Front Controller
├── .gitignore
└── README.md
```

## Cài đặt và chạy dự án

### Yêu cầu

- Windows, macOS hoặc Linux.
- PHP 8.0 trở lên.
- MySQL 5.7+/MariaDB.
- Apache và extension `pdo_mysql`.
- XAMPP có thể dùng để thiết lập môi trường local trên Windows.

### Bước 1: Clone source code

```bash
git clone https://github.com/HaManhTien/TiKaTravel.git
cd TiKaTravel
```

### Bước 2: Tạo cơ sở dữ liệu

1. Khởi động Apache và MySQL trong XAMPP.
2. Truy cập `http://localhost/phpmyadmin`.
3. Chọn **Import**.
4. Chọn file `database/tekatravel.sql`.
5. Thực hiện import. File SQL sẽ tạo database `tekatravel` và dữ liệu mẫu.

### Bước 3: Cấu hình kết nối

Mở file:

```text
app/config/config.php
```

Kiểm tra và điều chỉnh thông tin kết nối MySQL phù hợp với máy của bạn:

```php
define('BASE_URL', '/TiKaTravel/public');
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'tekatravel');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Nếu MySQL của bạn sử dụng mật khẩu hoặc cổng khác, hãy cập nhật cấu hình kết nối tương ứng.

### Bước 4: Truy cập website

```text
http://localhost/TiKaTravel/public/
```

### Tài khoản quản trị mẫu

| Trường | Giá trị |
|---|---|
| Email | `admin@tekatravel.local` |
| Mật khẩu | `password` |

Đây là tài khoản phục vụ chạy thử local. Hãy đổi mật khẩu và không sử dụng thông tin mẫu khi triển khai thực tế.

## Các URL chính

| Chức năng | URL |
|---|---|
| Trang chủ | `/` |
| Danh sách tour | `/tours` |
| Chi tiết tour | `/tour?id=1` |
| Đăng nhập | `/auth/login` |
| Đăng ký | `/auth/register` |
| Lịch sử đặt tour | `/bookings` |
| Trang quản trị | `/admin` |
| Quản lý tour | `/admin/tours` |
| Phân tích nhu cầu | `/admin/demand` |

Các URL trên được truy cập thông qua tiền tố `http://localhost/TiKaTravel/public`.

## Cơ sở dữ liệu

Phiên bản khởi tạo sử dụng các bảng chính:

- `users`: tài khoản khách hàng và quản trị viên.
- `categories`: danh mục tour.
- `tours`: thông tin tour và điểm đến.
- `bookings`: đơn đặt tour, số lượng khách, ngày khởi hành, tổng tiền và trạng thái.
- `reviews`: đánh giá của khách hàng.

Dữ liệu booking là nguồn đầu vào quan trọng cho chức năng thống kê và định hướng xây dựng mô hình dự báo nhu cầu.

## Định hướng phát triển

- Hoàn thiện CRUD cho danh mục, điểm đến, tour, lịch trình, khuyến mãi và khách hàng.
- Hoàn thiện quy trình quản lý đơn đặt tour, xác nhận đơn và cập nhật trạng thái thanh toán.
- Tích hợp cổng thanh toán trực tuyến phù hợp.
- Xây dựng dịch vụ AI bằng Python và API để trao đổi dữ liệu với ứng dụng PHP.
- Thử nghiệm, lựa chọn và đánh giá mô hình dự báo dựa trên dữ liệu lịch sử thực tế.
- Bổ sung biểu đồ phân tích xu hướng, dự báo nhu cầu theo thời gian và điểm đến.
- Tăng cường kiểm tra dữ liệu đầu vào, phân quyền, bảo mật và kiểm thử hệ thống.

## Lưu ý về phạm vi source hiện tại

Repository hiện là phiên bản khởi tạo để phát triển tiếp. Một số chức năng trong phạm vi đề tài và Use Case tổng quát chưa được hiện thực đầy đủ, đặc biệt là CRUD quản trị toàn diện, thanh toán qua cổng thực tế và dịch vụ Machine Learning độc lập. Không nên xem phần thống kê booking hiện có là kết quả dự báo AI đã được huấn luyện.

## Tác giả

- Hà Mạnh Tiến
- Phạm Thành Khang

**Đề tài khóa luận tốt nghiệp – Ngành Hệ thống Thông tin**  
**Khoa Công nghệ Thông tin – Trường Đại học Công nghiệp TP. Hồ Chí Minh**
