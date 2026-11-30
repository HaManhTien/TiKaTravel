# TiKaTravel – Hệ thống quản lý & đặt tour du lịch trực tuyến ứng dụng AI

Hệ thống **TiKaTravel** được xây dựng theo kiến trúc **MVC (PHP 8 + MySQL)** kết hợp module **Python AI Forecasting**, hỗ trợ đầy đủ **4 tác nhân** theo mô hình thực tế của doanh nghiệp lữ hành: **Khách hàng**, **Nhân viên**, **Quản trị viên** và **Hệ thống AI**.

## Phân quyền chức năng theo tác nhân

### 1. Khách vãng lai & Khách hàng (`customer`)
- Tự do xem trang chủ (banner trình chiếu địa danh), trang Về chúng tôi & gửi yêu cầu tư vấn liên hệ, tìm kiếm & lọc 16+ tour (theo danh mục, điểm đến, nơi khởi hành, thời lượng, khoảng giá, sắp xếp, phân trang), xem chi tiết tour & lịch trình ngày.
- Xem lịch các **đợt khởi hành sắp tới & số chỗ còn lại** ngay trên thẻ tour và chọn đợt khởi hành cụ thể (giá từng đợt, ngày đi → ngày về, kiểm tra chỗ trống & mã khuyến mãi trực tiếp bằng AJAX).
- Đăng ký, đăng nhập, quản lý tài khoản cá nhân & đổi mật khẩu.
- Lưu tour yêu thích (**Wishlist** `/wishlist`).
- **Đặt tour** theo số **Người lớn + Trẻ em (giảm 30%)**, thông tin người liên hệ, áp dụng mã khuyến mãi.
- **Thanh toán** trực tuyến (VNPay, MoMo, Chuyển khoản ngân hàng, Tiền mặt) & xem/in biên lai.
- **Quản lý lịch sử đặt tour** (lọc trạng thái, thanh toán bổ sung, hủy đơn & hoàn lượt mã KM).
- **Đánh giá xác thực** (chỉ khách hàng đã đặt & được xác nhận tham gia tour mới được gửi đánh giá).

### 2. Nhân viên (`staff`) – Vận hành hằng ngày
- Xem bảng công việc vận hành (`/admin`): đơn chờ xác nhận, đơn chờ duyệt chuyển khoản, yêu cầu tư vấn mới.
- **Quản lý đặt tour** (`/admin/bookings`): xác nhận đơn, đối soát chuyển khoản, cập nhật hoàn thành/hủy (ghi nhận nhân viên xử lý).
- **Chăm sóc yêu cầu tư vấn** (`/admin/inquiries`): tiếp nhận tin nhắn từ form Liên hệ, ghi chú nội dung tư vấn, cập nhật trạng thái xử lý.
- **Quản lý tour, đợt khởi hành & lịch trình** (`/admin/tours`, `/admin/tours/departures`, `/admin/tours/itinerary`): thêm/sửa/ẩn-mở bán tour, mở/đóng/chỉnh sửa các đợt khởi hành (ngày đi, ngày về, giá đợt, số chỗ) và soạn lịch trình từng ngày.
- **Quản lý danh mục & điểm đến** (`/admin/categories`): thêm/sửa danh mục và điểm đến.
- **Kiểm duyệt đánh giá** (`/admin/reviews`): lọc và xóa đánh giá vi phạm.
- **Tra cứu & hỗ trợ khách hàng** (`/admin/customers`): xem lịch sử & cập nhật thông tin liên hệ.

### 3. Quản trị viên (`admin`) – Toàn quyền & Quản trị cấp cao
- Toàn bộ quyền vận hành của Nhân viên + quyền xóa dữ liệu nhạy cảm & khóa/mở khóa tài khoản khách hàng.
- **Quản lý nhân viên** (`/admin/staff`): tạo tài khoản nhân viên, phân chức vụ/phòng ban, đặt lại mật khẩu, khóa/mở khóa, theo dõi hiệu suất xử lý.
- **Quản lý khuyến mãi** (`/admin/promotions`): CRUD mã giảm giá, giới hạn lượt dùng, thời hạn hiệu lực.
- **Thống kê & Báo cáo** (`/admin/reports`, `/admin/reports/export`): biểu đồ doanh thu/khách theo tháng, điểm đến, phương thức thanh toán và xuất Excel (CSV).
- **Báo cáo dự báo nhu cầu & Hệ thống AI** (`/admin/demand`): chạy pipeline 4 bước (Thu thập & tiền xử lý → Phân tích xu hướng → Dự báo nhu cầu → Đề xuất tối ưu).

## Cài đặt & Tài khoản mẫu

1. Import file `database/tikatravel.sql` vào MySQL (port `3307`, CSDL `tika_db`).
2. Truy cập `http://localhost:8080/TiKaTravel/`.

**Tài khoản mẫu (mật khẩu chung: `password`):**
- **Quản trị viên:** `admin@tekatravel.local`
- **Nhân viên:** `nhanvien@tikatravel.vn` hoặc `cskh@tikatravel.vn`
- **Khách hàng:** `minhanh@tikatravel.vn`, `quocbao@tikatravel.vn`, `huonggiang@tikatravel.vn`, `hoangnam@tikatravel.vn`
