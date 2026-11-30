<?php

date_default_timezone_set('Asia/Ho_Chi_Minh');

define('BASE_URL', 'http://localhost:8080/TiKaTravel');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_NAME', 'tika_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Khách vãng lai được tự do tìm kiếm, lọc và xem chi tiết tour như website đặt tour thực tế.
// Chỉ yêu cầu đăng nhập khi Đặt tour, Thanh toán, Lưu yêu thích, Đánh giá, Quản lý tài khoản & Lịch sử đặt tour.
define('REQUIRE_LOGIN_FOR_BROWSE', false);

// Cấu hình tài khoản nhận thanh toán & tạo mã VietQR động
define('PAYMENT_BANK_CODE', 'MB');
define('PAYMENT_BANK_NAME', 'MB Bank (Ngân hàng Quân đội)');
define('PAYMENT_ACCOUNT_NO', '01091131072004');
define('PAYMENT_ACCOUNT_NAME', 'HA MANH TIEN');
define('PAYMENT_QR_TEMPLATE', 'compact2');
// Tùy chọn: nếu muốn dùng ảnh QR riêng cho Ví MoMo, lưu file ảnh vào public/assets/images/qr-momo.png
define('PAYMENT_MOMO_QR_IMAGE', 'assets/images/qr-momo.png');

// Cấu hình cổng thanh toán trực tuyến payOS (VietQR tự động đối soát thời gian thực)
define('PAYOS_CLIENT_ID', '24e1cc51-3864-4d2d-b3e8-a0d4847f4465');
define('PAYOS_API_KEY', '1b0ee8a9-d54c-4e66-9e8d-806ae0f665f5');
define('PAYOS_CHECKSUM_KEY', '66edd6d0fcdc78020a2525eafb2255763f44c6d3b54db3ff7945145295c8ca32');
define('PAYOS_API_BASE', 'https://api-merchant.payos.vn');

// Lệnh thực thi Python cho phân hệ Hệ thống AI (tự động fallback sang PHP nếu không khả dụng).
define('PYTHON_BIN', 'python');
