-- ============================================================================
-- TiKaTravel - Cơ sở dữ liệu hoàn chỉnh (4 Tác nhân: Khách hàng, Nhân viên, Quản trị viên, Hệ thống AI)
-- 16 bảng · 24 tour du lịch · 20 điểm đến · 6 danh mục · 120 hình ảnh mô tả · 96 đợt khởi hành · Dữ liệu lịch sử 6 tháng
-- ============================================================================

CREATE DATABASE IF NOT EXISTS tika_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tika_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS wishlists;
DROP TABLE IF EXISTS ai_recommendations;
DROP TABLE IF EXISTS ai_forecasts;
DROP TABLE IF EXISTS ai_forecast_runs;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS tour_departures;
DROP TABLE IF EXISTS tour_images;
DROP TABLE IF EXISTS promotions;
DROP TABLE IF EXISTS tour_itineraries;
DROP TABLE IF EXISTS tours;
DROP TABLE IF EXISTS destinations;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Người dùng (Khách hàng, Nhân viên, Quản trị viên)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    address VARCHAR(255) NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'staff', 'admin') NOT NULL DEFAULT 'customer',
    staff_title VARCHAR(100) NULL,
    department VARCHAR(100) NULL,
    status ENUM('active', 'locked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Danh mục tour
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Điểm đến du lịch
CREATE TABLE destinations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    region VARCHAR(100) NOT NULL DEFAULT 'Việt Nam',
    country VARCHAR(100) NOT NULL DEFAULT 'Việt Nam',
    description TEXT NULL,
    image VARCHAR(500) NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Tour du lịch
CREATE TABLE tours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    destination_id INT NULL,
    name VARCHAR(220) NOT NULL,
    destination VARCHAR(200) NOT NULL,
    departure_location VARCHAR(120) NOT NULL DEFAULT 'TP. Hồ Chí Minh',
    transport VARCHAR(120) NOT NULL DEFAULT 'Máy bay & Xe du lịch',
    days INT NOT NULL DEFAULT 1,
    price DECIMAL(14,2) NOT NULL DEFAULT 0,
    capacity INT NOT NULL DEFAULT 20,
    description TEXT,
    image VARCHAR(500),
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Lịch trình chi tiết tour theo từng ngày
CREATE TABLE tour_itineraries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tour_id INT NOT NULL,
    day_number INT NOT NULL,
    title VARCHAR(220) NOT NULL,
    description TEXT NOT NULL,
    meals VARCHAR(150) NULL,
    accommodation VARCHAR(200) NULL,
    UNIQUE KEY uq_tour_day (tour_id, day_number),
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5A. Bộ hình ảnh mô tả chi tiết cho từng tour (5 ảnh/tour kiểu Vietravel)
CREATE TABLE tour_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tour_id INT NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    caption VARCHAR(220) NULL,
    sort_order TINYINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tour_img_order (tour_id, sort_order),
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5B. Các đợt khởi hành theo lịch cố định của từng tour (ngày đi, ngày về, giá đợt, sức chứa)
CREATE TABLE tour_departures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tour_id INT NOT NULL,
    departure_date DATE NOT NULL,
    return_date DATE NOT NULL,
    price DECIMAL(14,2) NOT NULL,
    capacity INT NOT NULL DEFAULT 20,
    note VARCHAR(180) NULL,
    status ENUM('open', 'full', 'closed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tour_dep_date (tour_id, departure_date),
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Khuyến mãi / Mã giảm giá
CREATE TABLE promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    description TEXT NULL,
    discount_type ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
    discount_value DECIMAL(14,2) NOT NULL DEFAULT 0,
    min_order_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
    max_discount DECIMAL(14,2) NULL,
    usage_limit INT NOT NULL DEFAULT 100,
    used_count INT NOT NULL DEFAULT 0,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    tour_id INT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 7. Đơn đặt tour (hỗ trợ Người lớn + Trẻ em, người liên hệ, nhân viên xử lý)
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tour_id INT NOT NULL,
    departure_id INT NULL,
    promotion_id INT NULL,
    adults INT NOT NULL DEFAULT 1,
    children INT NOT NULL DEFAULT 0,
    quantity INT NOT NULL,
    unit_price DECIMAL(14,2) NOT NULL DEFAULT 0,
    subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(14,2) NOT NULL,
    departure_date DATE NOT NULL,
    contact_name VARCHAR(150) NULL,
    contact_phone VARCHAR(30) NULL,
    payment_method VARCHAR(40) NOT NULL DEFAULT 'vnpay',
    payment_status ENUM('unpaid', 'pending_verification', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid',
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    processed_by INT NULL,
    note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (tour_id) REFERENCES tours(id),
    FOREIGN KEY (departure_id) REFERENCES tour_departures(id) ON DELETE SET NULL,
    FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE SET NULL,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. Giao dịch thanh toán
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(14,2) NOT NULL,
    method VARCHAR(40) NOT NULL,
    transaction_code VARCHAR(80) NOT NULL,
    status ENUM('pending', 'processing', 'pending_verification', 'paid', 'failed', 'refunded', 'cancelled') NOT NULL DEFAULT 'pending',
    gateway_ref VARCHAR(120) NULL,
    proof_image VARCHAR(255) NULL,
    verified_by INT NULL,
    paid_at DATETIME NULL,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. Đánh giá tour (xác thực người đã đặt tour)
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tour_id INT NOT NULL,
    rating TINYINT NOT NULL,
    content TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review (user_id, tour_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Danh sách tour yêu thích (Wishlist)
CREATE TABLE wishlists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tour_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wishlist (user_id, tour_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. Yêu cầu liên hệ & tư vấn từ trang Về chúng tôi (Nhân viên CSKH & Admin xử lý)
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    topic VARCHAR(40) NOT NULL DEFAULT 'tour',
    message TEXT NOT NULL,
    status ENUM('new', 'processing', 'resolved') NOT NULL DEFAULT 'new',
    handled_by INT NULL,
    staff_note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 12. Lịch sử chạy Hệ thống AI
CREATE TABLE ai_forecast_runs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    run_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    horizon_months INT NOT NULL DEFAULT 3,
    engine VARCHAR(50) NOT NULL DEFAULT 'python_ml',
    total_records_collected INT NOT NULL DEFAULT 0,
    valid_records INT NOT NULL DEFAULT 0,
    cleaned_records INT NOT NULL DEFAULT 0,
    avg_growth_rate DECIMAL(8,2) NOT NULL DEFAULT 0,
    summary_json LONGTEXT NULL
) ENGINE=InnoDB;

-- 13. Kết quả dự báo nhu cầu đặt tour
CREATE TABLE ai_forecasts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    run_id INT NOT NULL,
    tour_id INT NOT NULL,
    destination_id INT NULL,
    target_month VARCHAR(7) NOT NULL,
    historical_avg_bookings DECIMAL(10,2) NOT NULL DEFAULT 0,
    historical_avg_guests DECIMAL(10,2) NOT NULL DEFAULT 0,
    predicted_bookings DECIMAL(10,2) NOT NULL DEFAULT 0,
    predicted_guests DECIMAL(10,2) NOT NULL DEFAULT 0,
    predicted_revenue DECIMAL(16,2) NOT NULL DEFAULT 0,
    trend_direction ENUM('up', 'stable', 'down') NOT NULL DEFAULT 'stable',
    growth_rate DECIMAL(8,2) NOT NULL DEFAULT 0,
    confidence_score DECIMAL(5,2) NOT NULL DEFAULT 75.00,
    occupancy_forecast DECIMAL(6,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (run_id) REFERENCES ai_forecast_runs(id) ON DELETE CASCADE,
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE,
    FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 14. Đề xuất tối ưu AI
CREATE TABLE ai_recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    run_id INT NOT NULL,
    tour_id INT NULL,
    destination_id INT NULL,
    category ENUM('capacity', 'promotion', 'pricing', 'marketing') NOT NULL DEFAULT 'capacity',
    priority ENUM('high', 'medium', 'low') NOT NULL DEFAULT 'medium',
    title VARCHAR(220) NOT NULL,
    rationale TEXT NOT NULL,
    suggested_action VARCHAR(255) NOT NULL,
    suggested_discount INT NULL,
    status ENUM('new', 'applied', 'dismissed') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (run_id) REFERENCES ai_forecast_runs(id) ON DELETE CASCADE,
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE SET NULL,
    FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- DỮ LIỆU MẪU (Mật khẩu chung tất cả tài khoản: password)
-- ============================================================================

INSERT INTO users (name, email, phone, address, password, role, staff_title, department, status) VALUES
('Quản trị viên', 'admin@tekatravel.local', '0901000001', '12 Nguyễn Văn Bảo, Gò Vấp, TP.HCM', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Giám đốc Điều hành', 'Ban Quản trị', 'active'),
('Nguyễn Minh Anh', 'minhanh@tikatravel.vn', '0912345678', 'Quận 1, TP. Hồ Chí Minh', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', NULL, NULL, 'active'),
('Trần Quốc Bảo', 'quocbao@tikatravel.vn', '0987654321', 'Quận Hải Châu, Đà Nẵng', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', NULL, NULL, 'active'),
('Lê Thị Hương Giang', 'huonggiang@tikatravel.vn', '0938112233', 'Quận Cầu Giấy, Hà Nội', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', NULL, NULL, 'active'),
('Phạm Hoàng Nam', 'hoangnam@tikatravel.vn', '0977445566', 'TP. Thủ Đức, TP. Hồ Chí Minh', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', NULL, NULL, 'active'),
('Võ Thanh Trúc', 'nhanvien@tikatravel.vn', '0909223344', 'Quận Bình Thạnh, TP. Hồ Chí Minh', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'Chuyên viên Điều hành Tour', 'Phòng Điều hành & CSKH', 'active'),
('Đặng Gia Huy', 'cskh@tikatravel.vn', '0909556677', 'Quận 3, TP. Hồ Chí Minh', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'Nhân viên Tư vấn & Xác nhận đơn', 'Phòng Kinh doanh Tour', 'active'),
('Hà Mạnh Tiến', 'tienkaito14123107@gmail.com', '0901000001', 'TP. Hồ Chí Minh', '$2y$10$CJGCcoDm.VlbOcEJPpzvOuAwmiCyZ1gI6LYhqg60zXTSH5P7v8AgS', 'admin', 'Quản trị viên Hệ thống', 'Ban Quản trị', 'active');

INSERT INTO categories (name, description, status) VALUES
('Biển đảo', 'Khám phá biển xanh, cát trắng và những hòn đảo nhiệt đới tuyệt đẹp', 'active'),
('Nghỉ dưỡng cao cấp', 'Tận hưởng kỳ nghỉ thư giãn tại resort, du thuyền và cao nguyên mát lành', 'active'),
('Văn hóa & Di sản', 'Khám phá di sản UNESCO, cố đô, phố cổ và nét văn hóa bản địa đặc sắc', 'active'),
('Khám phá Thiên nhiên', 'Chinh phục núi rừng Tây Bắc, hang động kỳ vĩ và ruộng bậc thang', 'active'),
('Miền Tây & Ẩm thực', 'Trải nghiệm sông nước miệt vườn, chợ nổi và ẩm thực đặc sản địa phương', 'active'),
('Tour Quốc tế', 'Hành trình khám phá các điểm đến sôi động hàng đầu Đông Nam Á & Châu Á', 'active');

INSERT INTO destinations (name, region, country, description, image, status) VALUES
('Phú Quốc, Kiên Giang', 'Miền Nam', 'Việt Nam', 'Đảo ngọc nổi tiếng với bãi Sao, cáp treo Hòn Thơm và hoàng hôn Sunset Town tuyệt đẹp.', 'https://images.unsplash.com/photo-1510414842594-a61c69b5ae57?w=1200', 'active'),
('Đà Lạt, Lâm Đồng', 'Tây Nguyên', 'Việt Nam', 'Thành phố ngàn hoa với khí hậu se lạnh quanh năm, đồi thông và đồi chè săn mây.', 'https://images.unsplash.com/photo-1589308078059-be1415eab4c3?w=1200', 'active'),
('Hạ Long, Quảng Ninh', 'Miền Bắc', 'Việt Nam', 'Di sản thiên nhiên thế giới với hàng nghìn đảo đá vôi kỳ vĩ giữa vịnh ngọc bích.', 'https://images.unsplash.com/photo-1528127269322-539801943592?w=1200', 'active'),
('Hội An – Đà Nẵng', 'Miền Trung', 'Việt Nam', 'Phố cổ đèn lồng thơ mộng bên sông Hoài kết hợp biển Mỹ Khê và Bà Nà Hills.', 'https://images.unsplash.com/photo-1559592413-7cec4d0cae2b?w=1200', 'active'),
('Sa Pa, Lào Cai', 'Miền Bắc', 'Việt Nam', 'Thị trấn trong sương với đỉnh Fansipan 3.143m và ruộng bậc thang Mường Hoa.', 'https://images.unsplash.com/photo-1570366583862-f91883984fde?w=1200', 'active'),
('Nha Trang, Khánh Hòa', 'Miền Trung', 'Việt Nam', 'Vịnh biển năng động với đảo Hòn Mun, tắm bùn khoáng nóng và VinWonders.', 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1200', 'active'),
('Quy Nhơn – Phú Yên', 'Miền Trung', 'Việt Nam', 'Thiên đường biển hoang sơ Kỳ Co – Eo Gió cùng Gành Đá Đĩa độc đáo.', 'https://images.unsplash.com/photo-1506929562872-bb421503ef21?w=1200', 'active'),
('Ninh Bình – Tràng An', 'Miền Bắc', 'Việt Nam', 'Quần thể danh thắng Tràng An, Hang Múa và chùa Bái Đính giữa non nước hữu tình.', 'https://images.unsplash.com/photo-1583417319070-4a69db38a482?w=1200', 'active'),
('Huế – Cố đô', 'Miền Trung', 'Việt Nam', 'Kinh thành Huế cổ kính, sông Hương thơ mộng và tinh hoa ẩm thực cung đình.', 'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=1200', 'active'),
('Cần Thơ – Miền Tây', 'Miền Nam', 'Việt Nam', 'Chợ nổi Cái Răng nhộn nhịp buổi sớm, vườn trái cây trĩu quả và đờn ca tài tử.', 'https://images.unsplash.com/photo-1552465011-b4e21bf6e79a?w=1200', 'active'),
('Bangkok – Pattaya', 'Quốc tế', 'Thái Lan', 'Xứ sở Chùa Vàng rực rỡ sắc màu với cung điện, đảo san hô Coral và thiên đường mua sắm.', 'https://images.unsplash.com/photo-1508009603885-50cf7c579365?w=1200', 'active'),
('Singapore – Sentosa', 'Quốc tế', 'Singapore', 'Đảo quốc Sư Tử hiện đại với Gardens by the Bay, Jewel Changi và Universal Studios.', 'https://images.unsplash.com/photo-1525625293386-3f8f99389edd?w=1200', 'active'),
('Hà Giang – Đồng Văn', 'Miền Bắc', 'Việt Nam', 'Cao nguyên đá Đồng Văn hùng vĩ, đèo Mã Pí Lèng huyền thoại và hẻm Tu Sản sông Nho Quế.', 'https://images.unsplash.com/photo-1557750255-c76072a7aad1?w=1200', 'active'),
('Mộc Châu, Sơn La', 'Miền Bắc', 'Việt Nam', 'Cao nguyên xanh mát với đồi chè trái tim, thác Dải Yếm và cầu kính Bạch Long ngoạn mục.', 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1200', 'active'),
('Phong Nha – Quảng Bình', 'Miền Trung', 'Việt Nam', 'Vương quốc hang động di sản thế giới với động Phong Nha, động Thiên Đường và suối nước Moọc.', 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?w=1200', 'active'),
('Mũi Né – Phan Thiết', 'Miền Nam', 'Việt Nam', 'Thủ phủ resort biển xanh với đồi cát trắng Bàu Trắng, suối Tiên và làng chài rực rỡ bình minh.', 'https://images.unsplash.com/photo-1509316975850-ff9c5deb0cd9?w=1200', 'active'),
('Côn Đảo, Bà Rịa – Vũng Tàu', 'Miền Nam', 'Việt Nam', 'Hòn đảo hoang sơ thanh bình với bãi Đầm Trầu, rạn san hô rực rỡ và hành trình tâm linh lịch sử.', 'https://images.unsplash.com/photo-1519046904884-53103b34b206?w=1200', 'active'),
('Seoul – Đảo Nami', 'Quốc tế', 'Hàn Quốc', 'Xứ sở Kim Chi năng động kết hợp cung điện Gyeongbokgung cổ kính, đảo Nami lãng mạn và ẩm thực Myeongdong.', 'https://images.unsplash.com/photo-1517154421773-0529f29ea451?w=1200', 'active'),
('Tokyo – Núi Phú Sĩ – Kyoto', 'Quốc tế', 'Nhật Bản', 'Cung đường vàng Nhật Bản qua thủ đô Tokyo hiện đại, núi Phú Sĩ tuyết phủ và cố đô Kyoto nghìn năm.', 'https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?w=1200', 'active'),
('Bali – Đảo Thiên Đường', 'Quốc tế', 'Indonesia', 'Hòn đảo nghỉ dưỡng danh tiếng với ruộng bậc thang Ubud, đền Tanah Lot và vách biển Nusa Penida.', 'https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=1200', 'active');

-- 24 Tour du lịch phong phú khắp 3 miền & quốc tế
INSERT INTO tours (category_id, destination_id, name, destination, departure_location, transport, days, price, capacity, description, image, is_featured, status) VALUES
(1, 1, 'Thiên đường biển đảo Phú Quốc 4N3Đ', 'Phú Quốc, Kiên Giang', 'TP. Hồ Chí Minh', 'Máy bay & Cano cao tốc', 4, 4590000, 25, 'Khám phá biển xanh, cáp treo Hòn Thơm vượt biển dài nhất thế giới, lặn ngắm san hô 4 đảo, chợ đêm Dương Đông và hoàng hôn Sunset Town.', 'https://images.unsplash.com/photo-1510414842594-a61c69b5ae57?w=1000', 1, 'active'),
(2, 2, 'Đà Lạt – Thành phố ngàn hoa & Săn mây 3N2Đ', 'Đà Lạt, Lâm Đồng', 'TP. Hồ Chí Minh', 'Xe giường nằm Limousine', 3, 2890000, 30, 'Trải nghiệm khí hậu se lạnh, săn mây đồi chè Cầu Đất, hồ Tuyền Lâm, vườn hoa và thưởng thức ẩm thực đặc sản phố núi.', 'https://images.unsplash.com/photo-1589308078059-be1415eab4c3?w=1000', 1, 'active'),
(2, 3, 'Du thuyền 5 sao Vịnh Hạ Long – Hang Sửng Sốt 3N2Đ', 'Hạ Long, Quảng Ninh', 'Hà Nội', 'Xe Limousine & Du thuyền 5*', 3, 4990000, 20, 'Nghỉ dưỡng cabin ban công hướng vịnh trên du thuyền 5 sao, chèo kayak hang Luồn, tham quan hang Sửng Sốt và tiệc hoàng hôn trên boong tàu.', 'https://images.unsplash.com/photo-1528127269322-539801943592?w=1000', 1, 'active'),
(3, 4, 'Hội An – Đà Nẵng – Bà Nà Hills Cầu Vàng 3N2Đ', 'Hội An – Đà Nẵng', 'TP. Hồ Chí Minh', 'Máy bay & Xe du lịch', 3, 3290000, 24, 'Dạo bước phố cổ Hội An, thả hoa đăng sông Hoài, khám phá rừng dừa Bảy Mẫu và check-in Cầu Vàng tại Bà Nà Hills.', 'https://images.unsplash.com/photo-1559592413-7cec4d0cae2b?w=1000', 1, 'active'),
(4, 5, 'Chinh phục Fansipan – Sa Pa mùa mây 3N2Đ', 'Sa Pa, Lào Cai', 'Hà Nội', 'Xe Cabin VIP', 3, 3490000, 22, 'Khám phá bản Cát Cát, đi tàu hỏa Mường Hoa và cáp treo chinh phục đỉnh Fansipan 3.143m, thưởng thức lẩu cá hồi Sa Pa.', 'https://images.unsplash.com/photo-1570366583862-f91883984fde?w=1000', 1, 'active'),
(1, 6, 'Nha Trang – Kỳ nghỉ vịnh ngọc & VinWonders 3N2Đ', 'Nha Trang, Khánh Hòa', 'TP. Hồ Chí Minh', 'Máy bay / Tàu 5*', 3, 3190000, 28, 'Du ngoạn 3 đảo vịnh Nha Trang, tắm bùn khoáng nóng I-Resort, tham quan Tháp Bà Ponagar và vui chơi trọn ngày tại VinWonders.', 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1000', 1, 'active'),
(1, 7, 'Quy Nhơn – Kỳ Co – Eo Gió – Phú Yên Hoa Vàng Cỏ Xanh 4N3Đ', 'Quy Nhơn – Phú Yên', 'TP. Hồ Chí Minh', 'Máy bay & Xe du lịch', 4, 4190000, 26, 'Chiêm ngưỡng bãi biển Kỳ Co xanh ngọc bích, Eo Gió hùng vĩ, Gành Đá Đĩa Phú Yên và thưởng thức hải sản tươi sống đầm Ô Loan.', 'https://images.unsplash.com/photo-1506929562872-bb421503ef21?w=1000', 1, 'active'),
(4, 8, 'Ninh Bình – Tràng An – Hang Múa – Bái Đính 2N1Đ', 'Ninh Bình – Tràng An', 'Hà Nội', 'Xe du lịch cao cấp', 2, 1890000, 30, 'Ngồi thuyền nan xuyên hang động Tràng An di sản UNESCO, leo 500 bậc đá Hang Múa ngắm toàn cảnh Tam Cốc và viếng chùa Bái Đính.', 'https://images.unsplash.com/photo-1583417319070-4a69db38a482?w=1000', 0, 'active'),
(3, 9, 'Hành trình Di sản Cố đô Huế – Phá Tam Giang 3N2Đ', 'Huế – Cố đô', 'Đà Nẵng', 'Xe du lịch cao cấp', 3, 2790000, 24, 'Khám phá Đại Nội Kinh thành Huế, lăng Khải Định, chùa Thiên Mụ, nghe ca Huế trên sông Hương và ngắm hoàng hôn Phá Tam Giang.', 'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=1000', 0, 'active'),
(5, 10, 'Miền Tây Sông Nước – Chợ Nổi Cái Răng – Cồn Sơn 2N1Đ', 'Cần Thơ – Miền Tây', 'TP. Hồ Chí Minh', 'Xe du lịch & Tàu sông', 2, 1690000, 32, 'Hòa mình vào không khí chợ nổi Cái Răng lúc bình minh, trải nghiệm làm bánh dân gian Cồn Sơn, hái trái cây tại vườn và thưởng thức cá lóc nướng trui.', 'https://images.unsplash.com/photo-1552465011-b4e21bf6e79a?w=1000', 0, 'active'),
(6, 11, 'Thái Lan rực rỡ: Bangkok – Pattaya – Đảo San Hô 5N4Đ', 'Bangkok – Pattaya', 'TP. Hồ Chí Minh', 'Máy bay khứ hồi', 5, 7990000, 30, 'Tham quan Chùa Vàng, Chùa Thuyền Wat Yannawa, dạo thuyền sông Chao Phraya, vui chơi đảo Coral Pattaya và buffet 5 sao tòa nhà Baiyoke Sky 86 tầng.', 'https://images.unsplash.com/photo-1508009603885-50cf7c579365?w=1000', 1, 'active'),
(6, 12, 'Singapore – Gardens by the Bay – Đảo Sentosa 4N3Đ', 'Singapore – Sentosa', 'TP. Hồ Chí Minh', 'Máy bay khứ hồi', 4, 11990000, 24, 'Check-in thác nước Jewel Changi, công viên Merlion, khu vườn siêu cây Gardens by the Bay, vui chơi đảo Sentosa và mua sắm Orchard Road.', 'https://images.unsplash.com/photo-1525625293386-3f8f99389edd?w=1000', 1, 'active'),
(2, 1, 'Nghỉ dưỡng Resort 5* Phú Quốc – VinWonders & Safari 3N2Đ', 'Phú Quốc, Kiên Giang', 'Hà Nội', 'Máy bay khứ hồi', 3, 5690000, 20, 'Kỳ nghỉ trọn gói tại resort 5 sao bãi Dài, vui chơi không giới hạn VinWonders, khám phá công viên chăm sóc động vật bán hoang dã Vinpearl Safari.', 'https://images.unsplash.com/photo-1540541338287-41700207dee6?w=1000', 0, 'active'),
(5, 4, 'Đà Nẵng – Hội An – Cù Lao Chàm & Ẩm thực Xứ Quảng 4N3Đ', 'Hội An – Đà Nẵng', 'Hà Nội', 'Máy bay & Cano', 4, 3890000, 25, 'Lặn ngắm san hô khu dự trữ sinh quyển Cù Lao Chàm, thưởng thức cao lầu, mì Quảng, bánh tráng cuốn thịt heo và khám phá bán đảo Sơn Trà.', 'https://images.unsplash.com/photo-1555921015-5532091f6026?w=1000', 0, 'active'),
(4, 2, 'Đà Lạt Camping & Trekking Langbiang – Thác Datanla 2N1Đ', 'Đà Lạt, Lâm Đồng', 'TP. Hồ Chí Minh', 'Xe Limousine', 2, 2190000, 18, 'Dành cho tín đồ yêu thiên nhiên: trekking đỉnh Langbiang, chèo SUP hồ Tuyền Lâm sáng sớm, tiệc BBQ đêm giữa rừng thông và trải nghiệm máng trượt Datanla.', 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=1000', 0, 'active'),
(3, 3, 'Hạ Long – Yên Tử – Khám phá Di sản Đất Mỏ 2N1Đ', 'Hạ Long, Quảng Ninh', 'Hà Nội', 'Xe du lịch & Tàu vịnh', 2, 2290000, 28, 'Hành hương danh thắng Yên Tử đi cáp treo lên chùa Đồng, kết hợp du ngoạn vịnh Hạ Long tuyến 6 tiếng thăm động Thiên Cung và hòn Trống Mái.', 'https://images.unsplash.com/photo-1573270689103-d7a4e42b609a?w=1000', 0, 'active'),
(4, 13, 'Hà Giang – Cao Nguyên Đá Đồng Văn – Sông Nho Quế 3N2Đ', 'Hà Giang – Đồng Văn', 'Hà Nội', 'Xe Cabin VIP & Xe bản địa', 3, 3690000, 20, 'Chinh phục tứ đại đỉnh đèo Mã Pí Lèng, đi thuyền trên dòng Nho Quế xanh ngọc qua hẻm Tu Sản, thăm cột cờ Lũng Cú và phố cổ Đồng Văn.', 'https://images.unsplash.com/photo-1557750255-c76072a7aad1?w=1000', 1, 'active'),
(4, 14, 'Mộc Châu Mùa Hoa – Đồi Chè Trái Tim – Cầu Kính Bạch Long 2N1Đ', 'Mộc Châu, Sơn La', 'Hà Nội', 'Xe du lịch cao cấp', 2, 1990000, 28, 'Hít thở không khí cao nguyên trong lành, check-in đồi chè trái tim, thác Dải Yếm, rừng thông Bản Áng và thử thách cầu kính Bạch Long kỷ lục thế giới.', 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1000', 0, 'active'),
(3, 15, 'Quảng Bình – Động Phong Nha – Động Thiên Đường – Suối Moọc 3N2Đ', 'Phong Nha – Quảng Bình', 'Đà Nẵng', 'Xe du lịch cao cấp', 3, 3390000, 24, 'Khám phá kỳ quan hang động đệ nhất Đông Nam Á: đi thuyền vào động Phong Nha, chiêm ngưỡng thạch nhũ động Thiên Đường và tắm suối nước Moọc xanh biếc.', 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?w=1000', 0, 'active'),
(1, 16, 'Phan Thiết – Mũi Né – Đồi Cát Bàu Trắng – Resort 4* 2N1Đ', 'Mũi Né – Phan Thiết', 'TP. Hồ Chí Minh', 'Xe Limousine cao tốc', 2, 2290000, 30, 'Nghỉ dưỡng resort 4 sao sát biển Mũi Né, đi xe Jeep đón bình minh trên tiểu sa mạc Bàu Trắng, lội suối Tiên và thưởng thức hải sản làng chài.', 'https://images.unsplash.com/photo-1509316975850-ff9c5deb0cd9?w=1000', 0, 'active'),
(1, 17, 'Côn Đảo Huyền Thoại – Bãi Đầm Trầu & Hành Trình Tâm Linh 3N2Đ', 'Côn Đảo, Bà Rịa – Vũng Tàu', 'TP. Hồ Chí Minh', 'Máy bay khứ hồi', 3, 5890000, 20, 'Viếng nghĩa trang Hàng Dương, mộ cô Sáu linh thiêng, tham quan di tích lịch sử Côn Đảo và thư giãn tại bãi Đầm Trầu hoang sơ top đẹp nhất thế giới.', 'https://images.unsplash.com/photo-1519046904884-53103b34b206?w=1000', 1, 'active'),
(6, 18, 'Hàn Quốc Mùa Đẹp Nhất: Seoul – Đảo Nami – Everland 5N4Đ', 'Seoul – Đảo Nami', 'TP. Hồ Chí Minh', 'Máy bay khứ hồi', 5, 14990000, 26, 'Trải nghiệm mặc Hanbok tại cung điện Gyeongbokgung, dạo bước đảo Nami lãng mạn, vui chơi công viên Everland và thưởng thức thịt nướng Hàn Quốc tại Myeongdong.', 'https://images.unsplash.com/photo-1517154421773-0529f29ea451?w=1000', 1, 'active'),
(6, 19, 'Nhật Bản Cung Đường Vàng: Tokyo – Núi Phú Sĩ – Kyoto – Osaka 6N5Đ', 'Tokyo – Núi Phú Sĩ – Kyoto', 'Hà Nội', 'Máy bay & Tàu Shinkansen', 6, 27990000, 22, 'Hành trình tinh hoa xứ Phù Tang: ngắm núi Phú Sĩ, tắm khoáng nóng Onsen, trải nghiệm tàu siêu tốc Shinkansen, chùa Vàng Kinkakuji Kyoto và lâu đài Osaka.', 'https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?w=1000', 1, 'active'),
(6, 20, 'Bali Thiên Đường Nghỉ Dưỡng: Ubud – Nusa Penida – Tanah Lot 4N3Đ', 'Bali – Đảo Thiên Đường', 'TP. Hồ Chí Minh', 'Máy bay khứ hồi', 4, 12490000, 24, 'Khám phá sống lưng khủng long Kelingking tại đảo Nusa Penida, ruộng bậc thang Tegalalang Ubud, Bali Swing, đền Tanah Lot và nghỉ dưỡng villa hồ bơi riêng.', 'https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=1000', 1, 'active');

-- Lịch trình chi tiết cho toàn bộ 24 tour
INSERT INTO tour_itineraries (tour_id, day_number, title, description, meals, accommodation) VALUES
(1, 1, 'Đón sân bay Phú Quốc – Grand World Thành phố không ngủ', 'Xe và HDV đón khách tại sân bay, nhận phòng resort, tham quan suối Tranh, làng chài Hàm Ninh và khám phá Grand World về đêm.', 'Trưa, Tối', 'Resort 4* trung tâm Dương Đông'),
(1, 2, 'Tour Cano 4 đảo – Cáp treo Hòn Thơm – Cầu Hôn', 'Khởi hành xuống cảng An Thới, cano tham quan Hòn Móng Tay, Hòn Gầm Ghì lặn ngắm san hô, đi cáp treo vượt biển Hòn Thơm.', 'Sáng, Trưa, Tối', 'Resort 4* trung tâm Dương Đông'),
(1, 3, 'VinWonders & Safari Phú Quốc', 'Tham quan vườn thú bán hoang dã Vinpearl Safari và vui chơi tại công viên chủ đề VinWonders, thưởng thức show nhạc nước Once.', 'Sáng, Trưa, Tối', 'Resort 4* trung tâm Dương Đông'),
(1, 4, 'Mua sắm đặc sản – Tiễn sân bay', 'Tham quan nhà thùng nước mắm truyền thống, cơ sở ngọc trai, mua sắm đặc sản và tiễn khách ra sân bay.', 'Sáng, Trưa', '—'),

(2, 1, 'TP.HCM – Đà Lạt – Hồ Tuyền Lâm – Thiền Viện Trúc Lâm', 'Đón khách, di chuyển lên Đà Lạt, tham quan Thiền Viện Trúc Lâm, hồ Tuyền Lâm và tự do dạo chợ đêm Đà Lạt.', 'Trưa, Tối', 'Khách sạn 3* trung tâm Đà Lạt'),
(2, 2, 'Săn mây Đồi chè Cầu Đất – Vườn dâu – Quảng trường Lâm Viên', 'Săn mây sáng sớm tại Cầu Đất Farm, tham quan vườn dâu công nghệ cao, đồi hoa cẩm tú cầu và thưởng thức lẩu gà lá é.', 'Sáng, Trưa, Tối', 'Khách sạn 3* trung tâm Đà Lạt'),
(2, 3, 'Nhà thờ Domaine de Marie – Chợ Đà Lạt – Trở về', 'Check-in nhà thờ màu hồng Domaine de Marie, mua đặc sản mứt hoa quả tại chợ Đà Lạt và khởi hành về TP.HCM.', 'Sáng, Trưa', '—'),

(3, 1, 'Hà Nội – Cảng Tuần Châu – Du thuyền 5* – Hang Sửng Sốt', 'Xe Limousine đón tại Hà Nội, lên du thuyền 5 sao, dùng trưa hải sản, thăm hang Sửng Sốt và tiệc Sunset Party.', 'Trưa, Tối', 'Cabin ban công Du thuyền 5*'),
(3, 2, 'Chèo Kayak Hang Luồn – Đảo Ti Tốp', 'Tập Thái Cực Quyền đón bình minh, chèo kayak khám phá hang Luồn, tắm biển và leo đỉnh Ti Tốp ngắm toàn cảnh vịnh.', 'Sáng, Trưa, Tối', 'Cabin ban công Du thuyền 5*'),
(3, 3, 'Làng chài trên vịnh – Lớp học nấu ăn – Trở về Hà Nội', 'Thưởng thức bữa sáng nhẹ, tham gia lớp học cuốn nem trên tàu, trả cabin và xe đưa đoàn về Hà Nội.', 'Sáng, Trưa', '—'),

(4, 1, 'Đà Nẵng – Ngũ Hành Sơn – Phố cổ Hội An', 'Đón đoàn tại sân bay Đà Nẵng, tham quan Ngũ Hành Sơn, di chuyển vào phố cổ Hội An dạo đèn lồng và thả hoa đăng sông Hoài.', 'Trưa, Tối', 'Khách sạn 4* Hội An'),
(4, 2, 'Rừng dừa Bảy Mẫu – Bà Nà Hills Cầu Vàng', 'Trải nghiệm thuyền thúng rừng dừa Bảy Mẫu, chiều đi cáp treo Bà Nà Hills check-in Cầu Vàng và Làng Pháp.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Đà Nẵng'),
(4, 3, 'Biển Mỹ Khê – Chợ Hàn – Tiễn sân bay', 'Tự do tắm biển Mỹ Khê, mua đặc sản tại chợ Hàn và tiễn đoàn ra sân bay Đà Nẵng.', 'Sáng, Trưa', '—'),

(5, 1, 'Hà Nội – Sa Pa – Bản Cát Cát', 'Di chuyển theo cao tốc Nội Bài – Lào Cai đến Sa Pa, tham quan bản Cát Cát của người H''Mông và thác Tiên Sa.', 'Trưa, Tối', 'Khách sạn 4* trung tâm Sa Pa'),
(5, 2, 'Chinh phục Fansipan – Thung lũng Mường Hoa', 'Đi tàu hỏa leo núi Mường Hoa và cáp treo lên đỉnh Fansipan 3.143m, tối thưởng thức lẩu cá hồi và đồ nướng Sa Pa.', 'Sáng, Trưa, Tối', 'Khách sạn 4* trung tâm Sa Pa'),
(5, 3, 'Nhà thờ Đá – Chợ Sa Pa – Trở về Hà Nội', 'Check-in Nhà thờ Đá Sa Pa, mua đặc sản Tây Bắc và lên xe Cabin VIP trở về Hà Nội.', 'Sáng, Trưa', '—'),

(6, 1, 'Nha Trang – Tháp Bà Ponagar – Tắm bùn khoáng nóng', 'Đón khách, tham quan Tháp Bà Ponagar, Hòn Chồng và thư giãn tắm bùn khoáng nóng I-Resort.', 'Trưa, Tối', 'Khách sạn 4* đường Trần Phú'),
(6, 2, 'Tour 3 đảo Vịnh Nha Trang – Hòn Mun – VinWonders', 'Cano tham quan Hòn Mun lặn ngắm san hô, chiều qua đảo Hòn Tre vui chơi tại công viên giải trí VinWonders.', 'Sáng, Trưa, Tối', 'Khách sạn 4* đường Trần Phú'),
(6, 3, 'Chợ Đầm – Tiễn sân bay Cam Ranh', 'Tự do tắm biển, mua đặc sản yến sào – hải sản khô tại Chợ Đầm và tiễn khách ra sân bay.', 'Sáng, Trưa', '—'),

(7, 1, 'Đón sân bay Phù Cát – Tháp Đôi – Ghềnh Ráng Tiên Sa', 'Đón khách tại Quy Nhơn, tham quan Tháp Đôi Chăm Pa, bãi tắm Hoàng Hậu và mộ thi sĩ Hàn Mặc Tử.', 'Trưa, Tối', 'Khách sạn 4* biển Quy Nhơn'),
(7, 2, 'Kỳ Co – Eo Gió – Tịnh Xá Ngọc Hòa', 'Đi cano ra bãi Kỳ Co nước trong vắt, lặn san hô Bãi Dứa, chiều ngắm hoàng hôn trên cung đường đi bộ Eo Gió.', 'Sáng, Trưa, Tối', 'Khách sạn 4* biển Quy Nhơn'),
(7, 3, 'Phú Yên: Nhà thờ Mằng Lăng – Gành Đá Đĩa – Bãi Xép', 'Khám phá kỳ quan địa chất Gành Đá Đĩa, ăn trưa hải sản đầm Ô Loan và check-in Bãi Xép Hoa Vàng Cỏ Xanh.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Tuy Hòa'),
(7, 4, 'Tháp Nghinh Phong – Tiễn sân bay', 'Check-in Quảng trường Tháp Nghinh Phong, mua đặc sản cá ngừ đại dương và tiễn sân bay.', 'Sáng, Trưa', '—'),

(8, 1, 'Hà Nội – Chùa Bái Đính – Danh thắng Tràng An', 'Khởi hành đi Ninh Bình, lễ Phật chùa Bái Đính, chiều ngồi thuyền nan tham quan quần thể hang động Tràng An.', 'Trưa, Tối', 'Bungalow 4* Tam Cốc'),
(8, 2, 'Chinh phục Hang Múa – Cố đô Hoa Lư – Về Hà Nội', 'Leo đỉnh Ngọa Long Hang Múa ngắm cánh đồng lúa Tam Cốc, thăm đền Vua Đinh – Vua Lê và trở về Hà Nội.', 'Sáng, Trưa', '—'),

(9, 1, 'Đà Nẵng – Đèo Hải Vân – Đại Nội Kinh Thành Huế', 'Vượt đèo Hải Vân đến Huế, tham quan Đại Nội Hoàng Cung và thưởng thức bún bò, bánh bèo nậm lọc.', 'Trưa, Tối', 'Khách sạn 4* trung tâm Huế'),
(9, 2, 'Chùa Thiên Mụ – Lăng Khải Định – Phá Tam Giang', 'Viếng chùa Thiên Mụ bên sông Hương, thăm lăng Khải Định, chiều đi thuyền ngắm hoàng hôn Phá Tam Giang và nghe ca Huế.', 'Sáng, Trưa, Tối', 'Khách sạn 4* trung tâm Huế'),
(9, 3, 'Chợ Đông Ba – Làng hương Thủy Xuân – Kết thúc tour', 'Check-in làng hương Thủy Xuân rực rỡ sắc màu, mua đặc sản mè xửng, tôm chua chợ Đông Ba và tiễn đoàn.', 'Sáng, Trưa', '—'),

(10, 1, 'TP.HCM – Mỹ Tho – Bến Tre – Cồn Sơn Cần Thơ', 'Đi thuyền trên sông Tiền nghe đờn ca tài tử, chiều đến Cần Thơ tham quan Cồn Sơn xem cá lóc bay và thưởng thức trái cây miệt vườn.', 'Trưa, Tối', 'Khách sạn 4* Bến Ninh Kiều'),
(10, 2, 'Chợ nổi Cái Răng – Nhà cổ Bình Thủy – Trở về TP.HCM', '5h30 sáng đi tàu tham quan Chợ nổi Cái Răng, ăn hủ tiếu trên sông, thăm nhà cổ Bình Thủy và về lại TP.HCM.', 'Sáng, Trưa', '—'),

(11, 1, 'TP.HCM – Bangkok – Thành phố biển Pattaya', 'Bay thẳng sang Bangkok, di chuyển đến Pattaya, tham quan núi Phật Vàng Khao Chee Chan và thưởng thức show Alcazar.', 'Trưa, Tối', 'Khách sạn 4* Pattaya'),
(11, 2, 'Đảo San Hô Coral – Làng văn hóa Nong Nooch', 'Cano ra đảo Coral tắm biển và tham gia các trò chơi biển, chiều tham quan vườn nhiệt đới Nong Nooch.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Pattaya'),
(11, 3, 'Pattaya – Bangkok – Dạo thuyền sông Chao Phraya', 'Trở về Bangkok, viếng Chùa Thuyền Wat Yannawa, đi thuyền trên sông Chao Phraya và tự do khám phá chợ đêm Jodd Fairs.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Bangkok'),
(11, 4, 'Chùa Phật Vàng – Buffet 86 tầng Baiyoke Sky – Shopping', 'Viếng Chùa Phật Vàng Wat Traimit, dùng buffet trưa 5 sao tại Baiyoke Sky và tự do mua sắm Big C / Central World.', 'Sáng, Trưa', 'Khách sạn 4* Bangkok'),
(11, 5, 'Bangkok – Tiễn sân bay về TP.HCM', 'Tự do nghỉ ngơi, xe đưa đoàn ra sân bay Suvarnabhumi làm thủ tục bay về TP.HCM.', 'Sáng', '—'),

(12, 1, 'TP.HCM – Thác nước Jewel Changi – Công viên Merlion', 'Bay đến Singapore, check-in thác nước trong nhà lớn nhất thế giới Jewel Changi, công viên Sư Tử Biển và nhà hát Esplanade.', 'Trưa, Tối', 'Khách sạn 4* trung tâm Singapore'),
(12, 2, 'Gardens by the Bay – Đảo giải trí Sentosa', 'Khám phá vườn siêu cây Gardens by the Bay, Cloud Forest, chiều vui chơi trên đảo Sentosa và xem nhạc nước Wings of Time.', 'Sáng, Trưa, Tối', 'Khách sạn 4* trung tâm Singapore'),
(12, 3, 'Universal Studios / Shopping Orchard – Marina Bay', 'Tự do vui chơi công viên Universal Studios hoặc mua sắm đại lộ Orchard, tối dạo Marina Bay Sands.', 'Sáng, Tối', 'Khách sạn 4* trung tâm Singapore'),
(12, 4, 'Chùa Răng Phật Chinatown – Bay về TP.HCM', 'Tham quan khu Chinatown, mua quà lưu niệm và ra sân bay Changi bay về Việt Nam.', 'Sáng', '—'),

(13, 1, 'Hà Nội – Phú Quốc – Nhận phòng Resort 5* Bãi Dài', 'Bay thẳng từ Hà Nội, xe đón về resort 5 sao nghỉ dưỡng, tắm biển và ăn tối buffet hải sản.', 'Trưa, Tối', 'Resort 5* Bãi Dài Phú Quốc'),
(13, 2, 'Trọn ngày Vinpearl Safari & Công viên VinWonders', 'Tham quan công viên động vật bán hoang dã buổi sáng và vui chơi không giới hạn các trò chơi cảm giác mạnh buổi chiều.', 'Sáng, Trưa, Tối', 'Resort 5* Bãi Dài Phú Quốc'),
(13, 3, 'Thư giãn Spa Resort – Bay về Hà Nội', 'Tự do tắm hồ bơi vô cực, trả phòng và xe tiễn ra sân bay Phú Quốc.', 'Sáng, Trưa', '—'),

(14, 1, 'Hà Nội – Đà Nẵng – Bán đảo Sơn Trà – Chùa Linh Ứng', 'Bay vào Đà Nẵng, tham quan bán đảo Sơn Trà, viếng chùa Linh Ứng và thưởng thức đặc sản bánh tráng cuốn thịt heo.', 'Trưa, Tối', 'Khách sạn 4* biển Mỹ Khê'),
(14, 2, 'Cano cao tốc Cù Lao Chàm – Lặn ngắm san hô', 'Ra cảng Cửa Đại đi cano sang đảo Cù Lao Chàm, thăm giếng cổ Chăm, lặn ngắm san hô và ăn trưa hải sản trên đảo.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Hội An'),
(14, 3, 'Phố cổ Hội An – Food Tour ẩm thực Xứ Quảng', 'Dạo phố cổ, học làm đèn lồng và thưởng thức cao lầu, cơm gà Hội An, mì Quảng, nước Mót.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Đà Nẵng'),
(14, 4, 'Cầu Rồng – Chợ Hàn – Bay về Hà Nội', 'Chụp ảnh lưu niệm cầu Rồng, mua quà đặc sản và bay về Hà Nội.', 'Sáng, Trưa', '—'),

(15, 1, 'TP.HCM – Đà Lạt – Trekking Langbiang – Camping BBQ', 'Chinh phục cung trekking nhẹ đỉnh Langbiang, chiều dựng lều glamping giữa rừng thông và thưởng thức tiệc nướng BBQ.', 'Trưa, Tối', 'Khu Glamping rừng thông cao cấp'),
(15, 2, 'Chèo SUP Hồ Tuyền Lâm – Máng trượt Datanla – Về TP.HCM', 'Chèo SUP đón bình minh trên hồ Tuyền Lâm, trải nghiệm máng trượt xuyên rừng Datanla và về lại TP.HCM.', 'Sáng, Trưa', '—'),

(16, 1, 'Hà Nội – Danh thắng Yên Tử – Bãi Cháy Hạ Long', 'Khởi hành đi Quảng Ninh, đi cáp treo hành hương chùa Hoa Yên – chùa Đồng Yên Tử, chiều về Hạ Long nghỉ ngơi.', 'Trưa, Tối', 'Khách sạn 4* Bãi Cháy'),
(16, 2, 'Du ngoạn Vịnh Hạ Long 6 tiếng – Động Thiên Cung – Về Hà Nội', 'Lên tàu tham quan vịnh Hạ Long, thăm động Thiên Cung, hòn Gà Chọi, dùng trưa hải sản trên tàu và trở về Hà Nội.', 'Sáng, Trưa', '—'),

(17, 1, 'Hà Nội – Quản Bạ – Yên Minh – Phố Cổ Đồng Văn', 'Khởi hành đi Hà Giang, check-in Cột mốc Km0, Cổng trời Quản Bạ, Núi Đôi Cô Tiên, Dốc Thẩm Mã và Dinh thự Vua Mèo.', 'Trưa, Tối', 'Khách sạn 3* phố cổ Đồng Văn'),
(17, 2, 'Cột Cờ Lũng Cú – Đèo Mã Pí Lèng – Du Thuyền Sông Nho Quế', 'Chinh phục cực Bắc Cột cờ Lũng Cú, vượt đèo Mã Pí Lèng và đi thuyền trên dòng Nho Quế xuyên hẻm Tu Sản kỳ vĩ.', 'Sáng, Trưa, Tối', 'Khách sạn 3* trung tâm Hà Giang'),
(17, 3, 'Chợ Phiên Vùng Cao – Mua Đặc Sản – Về Hà Nội', 'Tham quan chợ phiên vùng cao, thưởng thức bánh cuốn trứng nóng, mua đặc sản mật ong bạc hà và trở về Hà Nội.', 'Sáng, Trưa', '—'),

(18, 1, 'Hà Nội – Đèo Đá Trắng – Cầu Kính Bạch Long – Rừng Thông Bản Áng', 'Di chuyển theo quốc lộ 6 qua đèo Thung Khe, trải nghiệm Cầu Kính Bạch Long dài nhất thế giới và dạo chơi rừng thông Bản Áng.', 'Trưa, Tối', 'Resort Bungalow Mộc Châu'),
(18, 2, 'Đồi Chè Trái Tim – Thác Dải Yếm – Trở Về Hà Nội', 'Check-in đồi chè trái tim xanh mướt, tham quan thác Dải Yếm, vườn dâu Chimi Farm và mua sữa tươi Mộc Châu về làm quà.', 'Sáng, Trưa', '—'),

(19, 1, 'Đà Nẵng – Biển Nhật Lệ – Cồn Cát Quang Phú', 'Đón đoàn di chuyển ra Đồng Hới, tắm biển Nhật Lệ, trượt cát tại cồn cát Quang Phú và thưởng thức hải sản Quảng Bình.', 'Trưa, Tối', 'Khách sạn 4* biển Nhật Lệ'),
(19, 2, 'Động Thiên Đường – Suối Nước Moọc Xanh Ngọc', 'Khám phá hệ thống thạch nhũ tráng lệ của Động Thiên Đường, chiều chèo kayak và tắm mát tại Suối Nước Moọc.', 'Sáng, Trưa, Tối', 'Khách sạn 4* biển Nhật Lệ'),
(19, 3, 'Du Thuyền Sông Son – Động Phong Nha – Trở Về', 'Ngồi thuyền ngược dòng sông Son khám phá hang nước Động Phong Nha di sản UNESCO, dùng trưa đặc sản và tiễn đoàn.', 'Sáng, Trưa', '—'),

(20, 1, 'TP.HCM – Cao Tốc Dầu Giây – Mũi Né – Suối Tiên – Resort 4*', 'Di chuyển êm ái theo cao tốc chỉ 2,5 giờ tới Mũi Né, lội bộ Suối Tiên cát đỏ, nhận phòng resort 4 sao sát biển và tắm hồ bơi.', 'Trưa, Tối', 'Resort 4* biển Mũi Né'),
(20, 2, 'Xe Jeep Đón Bình Minh Bàu Trắng – Làng Chài – Về TP.HCM', '5h00 đi xe Jeep ngắm bình minh tại tiểu sa mạc Bàu Trắng, tham quan làng chài Mũi Né, mua nước mắm Phan Thiết và về TP.HCM.', 'Sáng, Trưa', '—'),

(21, 1, 'TP.HCM – Côn Đảo – Bảo Tàng & Di Tích Lịch Sử – Nghĩa Trang Hàng Dương', 'Bay thẳng ra Côn Đảo, tham quan Dinh Chúa Đảo, Trại Phú Hải, Chuồng Cọp và buổi tối viếng Nghĩa trang Hàng Dương – mộ cô Sáu.', 'Trưa, Tối', 'Resort 4* trung tâm Côn Đảo'),
(21, 2, 'Miếu Bà Phi Yến – Bãi Đầm Trầu – Ngắm Máy Bay Hạ Cánh', 'Viếng An Sơn Miếu, chùa Núi Một ngắm toàn cảnh vịnh Côn Sơn, chiều tắm biển tại bãi Đầm Trầu tuyệt đẹp.', 'Sáng, Trưa, Tối', 'Resort 4* trung tâm Côn Đảo'),
(21, 3, 'Chợ Côn Đảo – Mua Đặc Sản Hạt Bàng – Bay Về TP.HCM', 'Tự do nghỉ dưỡng, mua đặc sản mứt hạt bàng, hải sản khô tại chợ Côn Đảo và ra sân bay Cỏ Ống bay về TP.HCM.', 'Sáng, Trưa', '—'),

(22, 1, 'TP.HCM – Sân Bay Incheon – Thủ Đô Seoul', 'Bay thẳng tới sân bay quốc tế Incheon, làm thủ tục nhập cảnh và về khách sạn 4 sao tại trung tâm Seoul nghỉ ngơi.', 'Tối', 'Khách sạn 4* Seoul'),
(22, 2, 'Đảo Nami Lãng Mạn – Tháp Truyền Hình Namsan', 'Đi phà sang Đảo Nami nổi tiếng với hàng cây thủy sam, chiều lên tháp N Seoul Tower ngắm toàn cảnh thành phố.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Seoul'),
(22, 3, 'Công Viên Giải Trí Everland – Lớp Học Làm Kim Chi', 'Trọn ngày vui chơi tại công viên chủ đề Everland lớn nhất Hàn Quốc và trải nghiệm tự tay làm kim chi truyền thống.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Seoul'),
(22, 4, 'Cung Điện Gyeongbokgung – Làng Cổ Bukchon – Chợ Đêm Myeongdong', 'Mặc Hanbok truyền thống tham quan cung điện hoàng gia, làng cổ Bukchon Hanok và tự do mua sắm mỹ phẩm tại Myeongdong.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Seoul'),
(22, 5, 'Mua Sắm Nhân Sâm – Sân Bay Incheon Về Việt Nam', 'Tham quan trung tâm nhân sâm chính phủ, siêu thị miễn thuế và ra sân bay Incheon bay về TP.HCM.', 'Sáng, Trưa', '—'),

(23, 1, 'Hà Nội – Sân Bay Narita – Thủ Đô Tokyo', 'Bay thẳng sang Tokyo, xe đón đoàn về khách sạn nghỉ ngơi và tự do khám phá phố đêm Shinjuku rực rỡ.', 'Tối', 'Khách sạn 4* Tokyo'),
(23, 2, 'Chùa Cổ Asakusa – Tháp Tokyo Skytree – Ngã Tư Shibuya', 'Tham quan chùa Sensoji Asakusa, mua sắm phố Nakamise, check-in Tokyo Skytree và ngã tư Shibuya nhộn nhịp nhất thế giới.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Tokyo'),
(23, 3, 'Núi Phú Sĩ – Làng Cổ Oshino Hakkai – Tắm Khoáng Nóng Onsen', 'Lên trạm 5 Núi Phú Sĩ, thăm làng cổ Oshino Hakkai tuyết tan, tối thưởng thức cua tuyết và tắm Onsen chuẩn Nhật.', 'Sáng, Trưa, Tối', 'Khách sạn Onsen khu vực Phú Sĩ'),
(23, 4, 'Tàu Siêu Tốc Shinkansen – Cố Đô Kyoto – Chùa Vàng Kinkakuji', 'Trải nghiệm tàu cao tốc Shinkansen 300km/h tới Kyoto, tham quan Chùa Vàng Kinkakuji và rừng tre Arashiyama.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Kyoto'),
(23, 5, 'Đền Nghìn Cổng Fushimi Inari – Lâu Đài Osaka – Phố Dotonbori', 'Check-in cổng đỏ Fushimi Inari, di chuyển về Osaka thăm lâu đài Osaka và thưởng thức ẩm thực đường phố Dotonbori.', 'Sáng, Trưa, Tối', 'Khách sạn 4* Osaka'),
(23, 6, 'Osaka – Sân Bay Kansai Bay Về Hà Nội', 'Tự do mua sắm quà lưu niệm Nhật Bản, xe đưa đoàn ra sân bay Kansai làm thủ tục bay về Hà Nội.', 'Sáng', '—'),

(24, 1, 'TP.HCM – Sân Bay Ngurah Rai Bali – Hoàng Hôn Đền Tanah Lot', 'Bay thẳng tới Bali, xe đón đoàn thưởng ngoạn hoàng hôn tuyệt mỹ tại ngôi đền trên biển Tanah Lot và dùng bữa tối hải sản bãi biển Jimbaran.', 'Trưa, Tối', 'Resort 4* khu vực Kuta / Seminyak'),
(24, 2, 'Khám Phá Đảo Thiên Đường Nusa Penida – Sống Lưng Khủng Long', 'Đi tàu cao tốc sang Nusa Penida check-in vách đá Kelingking Beach, Angel''s Billabong và bãi biển Crystal Bay trong xanh.', 'Sáng, Trưa, Tối', 'Resort 4* khu vực Kuta / Seminyak'),
(24, 3, 'Cao Nguyên Ubud – Ruộng Bậc Thang Tegalalang – Bali Swing', 'Tham quan làng nghệ thuật Ubud, trải nghiệm xích đu Bali Swing giữa rừng cọ, đền nước thiêng Tirta Empul và nghỉ villa hồ bơi.', 'Sáng, Trưa, Tối', 'Villa hồ bơi 4* tại Ubud'),
(24, 4, 'Thư Giãn Villa – Mua Đặc Sản Cà Phê Chồn – Bay Về TP.HCM', 'Dùng bữa sáng nổi tại hồ bơi, mua quà lưu niệm đặc sản Bali và xe đưa ra sân bay Ngurah Rai bay về Việt Nam.', 'Sáng, Trưa', '—');

-- 6 Chương trình Khuyến mãi đang hoạt động
INSERT INTO promotions (code, name, description, discount_type, discount_value, min_order_amount, max_discount, usage_limit, used_count, start_date, end_date, tour_id, status) VALUES
('TIKA10', 'Ưu đãi thành viên 10%', 'Giảm 10% tối đa 1.000.000₫ cho mọi đơn đặt tour từ 2.000.000₫.', 'percent', 10, 2000000, 1000000, 300, 15, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 120 DAY), NULL, 'active'),
('PHUQUOC500', 'Ưu đãi biển đảo Phú Quốc', 'Giảm ngay 500.000₫ khi đặt tour Phú Quốc 4N3Đ từ 4.000.000₫.', 'fixed', 500000, 4000000, 500000, 80, 8, DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1, 'active'),
('SAPA15', 'Kích cầu săn mây Sa Pa', 'Giảm 15% tối đa 1.200.000₫ dành riêng cho tour Sa Pa.', 'percent', 15, 3000000, 1200000, 80, 5, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 5, 'active'),
('NHOM4', 'Ưu đãi nhóm bạn & gia đình', 'Giảm trực tiếp 800.000₫ cho đơn đặt tour có giá trị từ 10.000.000₫.', 'fixed', 800000, 10000000, 800000, 120, 7, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 120 DAY), NULL, 'active'),
('QUOCTE1TR', 'Ưu đãi Tour Quốc tế 1 triệu', 'Giảm ngay 1.000.000₫ cho các đơn tour nước ngoài từ 12.000.000₫.', 'fixed', 1000000, 12000000, 1000000, 60, 4, DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_ADD(CURDATE(), INTERVAL 90 DAY), NULL, 'active'),
('QUYNHON12', 'Khám phá Kỳ Co giảm 12%', 'Giảm 12% tối đa 900.000₫ cho tour Quy Nhơn – Phú Yên 4N3Đ.', 'percent', 12, 3500000, 900000, 60, 3, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 7, 'active');

-- Dữ liệu lịch sử đơn đặt tour trong 6 tháng qua trên nhiều tour khác nhau (phục vụ Báo cáo & Dự báo AI)
INSERT INTO bookings (user_id, tour_id, promotion_id, adults, children, quantity, unit_price, subtotal, discount_amount, total_amount, departure_date, contact_name, contact_phone, payment_method, payment_status, status, processed_by, note, created_at) VALUES
-- Tháng -5
(2, 1, NULL, 2, 0, 2, 4590000, 9180000, 0, 9180000, DATE_SUB(CURDATE(), INTERVAL 142 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'completed', 6, 'Phòng gần biển', DATE_SUB(NOW(), INTERVAL 5 MONTH)),
(3, 2, NULL, 3, 0, 3, 2890000, 8670000, 0, 8670000, DATE_SUB(CURDATE(), INTERVAL 138 DAY), 'Trần Quốc Bảo', '0987654321', 'momo', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
(4, 3, NULL, 2, 0, 2, 4990000, 9980000, 0, 9980000, DATE_SUB(CURDATE(), INTERVAL 134 DAY), 'Lê Thị Hương Giang', '0938112233', 'bank', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
(5, 4, NULL, 3, 1, 4, 3290000, 12173000, 0, 12173000, DATE_SUB(CURDATE(), INTERVAL 132 DAY), 'Phạm Hoàng Nam', '0977445566', 'vnpay', 'paid', 'completed', 6, 'Gia đình có 1 bé 7 tuổi', DATE_SUB(NOW(), INTERVAL 5 MONTH)),
(2, 4, NULL, 3, 0, 3, 3290000, 9870000, 0, 9870000, DATE_SUB(CURDATE(), INTERVAL 129 DAY), 'Nguyễn Minh Anh', '0912345678', 'cash', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
(3, 6, NULL, 3, 0, 3, 3190000, 9570000, 0, 9570000, DATE_SUB(CURDATE(), INTERVAL 127 DAY), 'Trần Quốc Bảo', '0987654321', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
(4, 7, NULL, 2, 0, 2, 4190000, 8380000, 0, 8380000, DATE_SUB(CURDATE(), INTERVAL 126 DAY), 'Lê Thị Hương Giang', '0938112233', 'momo', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
(5, 10, NULL, 4, 0, 4, 1690000, 6760000, 0, 6760000, DATE_SUB(CURDATE(), INTERVAL 125 DAY), 'Phạm Hoàng Nam', '0977445566', 'cash', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
(2, 11, NULL, 2, 0, 2, 7990000, 15980000, 0, 15980000, DATE_SUB(CURDATE(), INTERVAL 123 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 5 MONTH)),

-- Tháng -4
(3, 1, 2, 3, 0, 3, 4590000, 13770000, 500000, 13270000, DATE_SUB(CURDATE(), INTERVAL 112 DAY), 'Trần Quốc Bảo', '0987654321', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(4, 1, NULL, 2, 0, 2, 4590000, 9180000, 0, 9180000, DATE_SUB(CURDATE(), INTERVAL 108 DAY), 'Lê Thị Hương Giang', '0938112233', 'momo', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(5, 2, 1, 4, 0, 4, 2890000, 11560000, 1000000, 10560000, DATE_SUB(CURDATE(), INTERVAL 106 DAY), 'Phạm Hoàng Nam', '0977445566', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(2, 3, NULL, 2, 0, 2, 4990000, 9980000, 0, 9980000, DATE_SUB(CURDATE(), INTERVAL 104 DAY), 'Nguyễn Minh Anh', '0912345678', 'bank', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(4, 4, NULL, 2, 0, 2, 3290000, 6580000, 0, 6580000, DATE_SUB(CURDATE(), INTERVAL 101 DAY), 'Lê Thị Hương Giang', '0938112233', 'momo', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(5, 5, NULL, 2, 0, 2, 3490000, 6980000, 0, 6980000, DATE_SUB(CURDATE(), INTERVAL 99 DAY), 'Phạm Hoàng Nam', '0977445566', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(2, 6, NULL, 2, 0, 2, 3190000, 6380000, 0, 6380000, DATE_SUB(CURDATE(), INTERVAL 97 DAY), 'Nguyễn Minh Anh', '0912345678', 'cash', 'refunded', 'cancelled', 7, 'Khách đổi lịch', DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(3, 7, 6, 3, 0, 3, 4190000, 12570000, 900000, 11670000, DATE_SUB(CURDATE(), INTERVAL 95 DAY), 'Trần Quốc Bảo', '0987654321', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(4, 8, NULL, 4, 0, 4, 1890000, 7560000, 0, 7560000, DATE_SUB(CURDATE(), INTERVAL 94 DAY), 'Lê Thị Hương Giang', '0938112233', 'momo', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(5, 11, 5, 2, 0, 2, 7990000, 15980000, 1000000, 14980000, DATE_SUB(CURDATE(), INTERVAL 92 DAY), 'Phạm Hoàng Nam', '0977445566', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(2, 12, 5, 2, 0, 2, 11990000, 23980000, 1000000, 22980000, DATE_SUB(CURDATE(), INTERVAL 91 DAY), 'Nguyễn Minh Anh', '0912345678', 'bank', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 4 MONTH)),

-- Tháng -3
(2, 1, NULL, 4, 0, 4, 4590000, 18360000, 0, 18360000, DATE_SUB(CURDATE(), INTERVAL 82 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(5, 1, 2, 3, 0, 3, 4590000, 13770000, 500000, 13270000, DATE_SUB(CURDATE(), INTERVAL 79 DAY), 'Phạm Hoàng Nam', '0977445566', 'momo', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(3, 2, NULL, 4, 0, 4, 2890000, 11560000, 0, 11560000, DATE_SUB(CURDATE(), INTERVAL 77 DAY), 'Trần Quốc Bảo', '0987654321', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(4, 2, 1, 3, 0, 3, 2890000, 8670000, 867000, 7803000, DATE_SUB(CURDATE(), INTERVAL 75 DAY), 'Lê Thị Hương Giang', '0938112233', 'bank', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(2, 3, NULL, 3, 0, 3, 4990000, 14970000, 0, 14970000, DATE_SUB(CURDATE(), INTERVAL 73 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(3, 4, NULL, 2, 0, 2, 3290000, 6580000, 0, 6580000, DATE_SUB(CURDATE(), INTERVAL 71 DAY), 'Trần Quốc Bảo', '0987654321', 'cash', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(4, 5, 3, 3, 0, 3, 3490000, 10470000, 1200000, 9270000, DATE_SUB(CURDATE(), INTERVAL 69 DAY), 'Lê Thị Hương Giang', '0938112233', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(5, 7, 6, 4, 0, 4, 4190000, 16760000, 900000, 15860000, DATE_SUB(CURDATE(), INTERVAL 67 DAY), 'Phạm Hoàng Nam', '0977445566', 'vnpay', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(2, 9, NULL, 3, 0, 3, 2790000, 8370000, 0, 8370000, DATE_SUB(CURDATE(), INTERVAL 66 DAY), 'Nguyễn Minh Anh', '0912345678', 'momo', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(3, 11, 5, 3, 0, 3, 7990000, 23970000, 1000000, 22970000, DATE_SUB(CURDATE(), INTERVAL 64 DAY), 'Trần Quốc Bảo', '0987654321', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(4, 13, NULL, 2, 0, 2, 5690000, 11380000, 0, 11380000, DATE_SUB(CURDATE(), INTERVAL 63 DAY), 'Lê Thị Hương Giang', '0938112233', 'bank', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(5, 15, NULL, 3, 0, 3, 2190000, 6570000, 0, 6570000, DATE_SUB(CURDATE(), INTERVAL 62 DAY), 'Phạm Hoàng Nam', '0977445566', 'momo', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),

-- Tháng -2
(2, 1, 4, 5, 0, 5, 4590000, 22950000, 800000, 22150000, DATE_SUB(CURDATE(), INTERVAL 54 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'completed', 6, 'Nhóm công ty', DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(3, 1, 2, 4, 0, 4, 4590000, 18360000, 500000, 17860000, DATE_SUB(CURDATE(), INTERVAL 51 DAY), 'Trần Quốc Bảo', '0987654321', 'bank', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(4, 1, NULL, 3, 0, 3, 4590000, 13770000, 0, 13770000, DATE_SUB(CURDATE(), INTERVAL 48 DAY), 'Lê Thị Hương Giang', '0938112233', 'momo', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(5, 2, NULL, 4, 1, 5, 2890000, 13583000, 0, 13583000, DATE_SUB(CURDATE(), INTERVAL 49 DAY), 'Phạm Hoàng Nam', '0977445566', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(2, 2, 1, 4, 0, 4, 2890000, 11560000, 1000000, 10560000, DATE_SUB(CURDATE(), INTERVAL 46 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(3, 3, NULL, 3, 0, 3, 4990000, 14970000, 0, 14970000, DATE_SUB(CURDATE(), INTERVAL 44 DAY), 'Trần Quốc Bảo', '0987654321', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(4, 3, NULL, 2, 0, 2, 4990000, 9980000, 0, 9980000, DATE_SUB(CURDATE(), INTERVAL 42 DAY), 'Lê Thị Hương Giang', '0938112233', 'bank', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(5, 5, 3, 4, 0, 4, 3490000, 13960000, 1200000, 12760000, DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'Phạm Hoàng Nam', '0977445566', 'momo', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(2, 5, NULL, 3, 0, 3, 3490000, 10470000, 0, 10470000, DATE_SUB(CURDATE(), INTERVAL 39 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(3, 7, NULL, 4, 0, 4, 4190000, 16760000, 0, 16760000, DATE_SUB(CURDATE(), INTERVAL 38 DAY), 'Trần Quốc Bảo', '0987654321', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(4, 11, 5, 4, 0, 4, 7990000, 31960000, 1000000, 30960000, DATE_SUB(CURDATE(), INTERVAL 37 DAY), 'Lê Thị Hương Giang', '0938112233', 'vnpay', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(5, 12, 5, 3, 0, 3, 11990000, 35970000, 1000000, 34970000, DATE_SUB(CURDATE(), INTERVAL 36 DAY), 'Phạm Hoàng Nam', '0977445566', 'bank', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(2, 14, NULL, 3, 0, 3, 3890000, 11670000, 0, 11670000, DATE_SUB(CURDATE(), INTERVAL 35 DAY), 'Nguyễn Minh Anh', '0912345678', 'momo', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(3, 4, NULL, 1, 0, 1, 3290000, 3290000, 0, 3290000, DATE_SUB(CURDATE(), INTERVAL 34 DAY), 'Trần Quốc Bảo', '0987654321', 'cash', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH)),

-- Tháng -1
(2, 1, 4, 5, 1, 6, 4590000, 26163000, 800000, 25363000, DATE_SUB(CURDATE(), INTERVAL 24 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'completed', 6, 'Đoàn gia đình', DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(3, 1, 2, 5, 0, 5, 4590000, 22950000, 500000, 22450000, DATE_SUB(CURDATE(), INTERVAL 21 DAY), 'Trần Quốc Bảo', '0987654321', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(4, 1, NULL, 4, 0, 4, 4590000, 18360000, 0, 18360000, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'Lê Thị Hương Giang', '0938112233', 'momo', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(5, 2, 4, 6, 0, 6, 2890000, 17340000, 800000, 16540000, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'Phạm Hoàng Nam', '0977445566', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(2, 2, 1, 4, 0, 4, 2890000, 11560000, 1000000, 10560000, DATE_SUB(CURDATE(), INTERVAL 17 DAY), 'Nguyễn Minh Anh', '0912345678', 'momo', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(3, 3, NULL, 4, 0, 4, 4990000, 19960000, 0, 19960000, DATE_SUB(CURDATE(), INTERVAL 16 DAY), 'Trần Quốc Bảo', '0987654321', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(4, 5, 3, 4, 0, 4, 3490000, 13960000, 1200000, 12760000, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'Lê Thị Hương Giang', '0938112233', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(5, 5, NULL, 4, 0, 4, 3490000, 13960000, 0, 13960000, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'Phạm Hoàng Nam', '0977445566', 'momo', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(2, 7, 6, 5, 0, 5, 4190000, 20950000, 900000, 20050000, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(3, 8, NULL, 4, 0, 4, 1890000, 7560000, 0, 7560000, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Trần Quốc Bảo', '0987654321', 'bank', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(4, 11, 5, 5, 0, 5, 7990000, 39950000, 1000000, 38950000, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'Lê Thị Hương Giang', '0938112233', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(5, 12, 5, 4, 0, 4, 11990000, 47960000, 1000000, 46960000, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Phạm Hoàng Nam', '0977445566', 'vnpay', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(2, 13, NULL, 3, 0, 3, 5690000, 17070000, 0, 17070000, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'Nguyễn Minh Anh', '0912345678', 'bank', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(3, 6, NULL, 2, 0, 2, 3190000, 6380000, 0, 6380000, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'Trần Quốc Bảo', '0987654321', 'cash', 'paid', 'completed', 7, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(4, 16, NULL, 3, 0, 3, 2290000, 6870000, 0, 6870000, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'Lê Thị Hương Giang', '0938112233', 'momo', 'paid', 'completed', 6, NULL, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(2, 4, NULL, 2, 0, 2, 3290000, 6580000, 0, 6580000, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'refunded', 'cancelled', 6, 'Hủy do bận đột xuất', DATE_SUB(NOW(), INTERVAL 1 MONTH)),

-- Tháng hiện tại (đơn đã xác nhận + chờ duyệt chuyển khoản + chờ thanh toán để Nhân viên & Admin test)
(2, 1, 2, 5, 1, 6, 4590000, 26163000, 500000, 25663000, DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'confirmed', 6, 'Ưu tiên ghế đầu xe', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(3, 1, 4, 5, 0, 5, 4590000, 22950000, 800000, 22150000, DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Trần Quốc Bảo', '0987654321', 'momo', 'paid', 'confirmed', 6, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4, 1, NULL, 4, 0, 4, 4590000, 18360000, 0, 18360000, DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'Lê Thị Hương Giang', '0938112233', 'vnpay', 'paid', 'confirmed', 7, NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5, 1, NULL, 5, 0, 5, 4590000, 22950000, 0, 22950000, DATE_ADD(CURDATE(), INTERVAL 22 DAY), 'Phạm Hoàng Nam', '0977445566', 'bank', 'pending_verification', 'pending', NULL, 'Đã chuyển khoản Vietcombank lúc 10h15', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 2, 1, 4, 1, 5, 2890000, 13583000, 1000000, 12583000, DATE_ADD(CURDATE(), INTERVAL 9 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'confirmed', 6, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3, 2, NULL, 4, 0, 4, 2890000, 11560000, 0, 11560000, DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'Trần Quốc Bảo', '0987654321', 'momo', 'paid', 'confirmed', 7, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(4, 2, NULL, 5, 0, 5, 2890000, 14450000, 0, 14450000, DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'Lê Thị Hương Giang', '0938112233', 'cash', 'unpaid', 'pending', NULL, 'Thanh toán tiền mặt tại văn phòng', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 3, NULL, 4, 0, 4, 4990000, 19960000, 0, 19960000, DATE_ADD(CURDATE(), INTERVAL 16 DAY), 'Phạm Hoàng Nam', '0977445566', 'vnpay', 'paid', 'confirmed', 6, NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, 5, 3, 5, 0, 5, 3490000, 17450000, 1200000, 16250000, DATE_ADD(CURDATE(), INTERVAL 19 DAY), 'Nguyễn Minh Anh', '0912345678', 'vnpay', 'paid', 'confirmed', 6, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, 7, 6, 4, 2, 6, 4190000, 22626000, 900000, 21726000, DATE_ADD(CURDATE(), INTERVAL 17 DAY), 'Trần Quốc Bảo', '0987654321', 'vnpay', 'paid', 'confirmed', 7, 'Gia đình 2 bé nhỏ', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(4, 11, 5, 4, 0, 4, 7990000, 31960000, 1000000, 30960000, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'Lê Thị Hương Giang', '0938112233', 'vnpay', 'paid', 'confirmed', 6, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, 12, 5, 3, 0, 3, 11990000, 35970000, 1000000, 34970000, DATE_ADD(CURDATE(), INTERVAL 28 DAY), 'Phạm Hoàng Nam', '0977445566', 'bank', 'pending_verification', 'pending', NULL, 'Chờ xác nhận chuyển khoản', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 5, NULL, 3, 0, 3, 3490000, 10470000, 0, 10470000, DATE_ADD(CURDATE(), INTERVAL 26 DAY), 'Lê Thị Hương Giang', '0938112233', 'vnpay', 'unpaid', 'pending', NULL, NULL, NOW()),
(2, 10, NULL, 4, 0, 4, 1690000, 6760000, 0, 6760000, DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'Nguyễn Minh Anh', '0912345678', 'momo', 'paid', 'confirmed', 7, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 9, NULL, 2, 0, 2, 2790000, 5580000, 0, 5580000, DATE_ADD(CURDATE(), INTERVAL 21 DAY), 'Trần Quốc Bảo', '0987654321', 'cash', 'unpaid', 'pending', NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 6, NULL, 2, 0, 2, 3190000, 6380000, 0, 6380000, DATE_ADD(CURDATE(), INTERVAL 24 DAY), 'Phạm Hoàng Nam', '0977445566', 'bank', 'pending_verification', 'pending', NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- Giao dịch thanh toán tương ứng
INSERT INTO payments (booking_id, user_id, amount, method, transaction_code, status, paid_at, note, created_at)
SELECT
    b.id,
    b.user_id,
    b.total_amount,
    b.payment_method,
    CONCAT(UPPER(LEFT(b.payment_method, 3)), DATE_FORMAT(b.created_at, '%y%m%d'), LPAD(b.id, 4, '0')),
    CASE
        WHEN b.payment_status = 'paid' THEN 'paid'
        WHEN b.payment_status = 'pending_verification' THEN 'pending_verification'
        WHEN b.payment_status = 'refunded' THEN 'refunded'
        ELSE 'pending'
    END,
    CASE WHEN b.payment_status = 'paid' THEN b.created_at ELSE NULL END,
    CASE
        WHEN b.payment_status = 'paid' THEN 'Giao dịch thanh toán thành công'
        WHEN b.payment_status = 'pending_verification' THEN 'Khách đã báo chuyển khoản, chờ nhân viên xác nhận'
        WHEN b.payment_status = 'refunded' THEN 'Hoàn tiền do hủy đơn'
        ELSE 'Chờ khách hàng thanh toán'
    END,
    b.created_at
FROM bookings b;

-- Đánh giá xác thực từ khách hàng đã đặt tour
INSERT INTO reviews (user_id, tour_id, rating, content, created_at) VALUES
(2, 1, 5, 'Lịch trình Phú Quốc rất hợp lý, cano 4 đảo đẹp xuất sắc, hướng dẫn viên nhiệt tình chu đáo!', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3, 1, 5, 'Gia đình mình rất hài lòng với resort và trải nghiệm cáp treo Hòn Thơm. Sẽ tiếp tục ủng hộ TiKaTravel.', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(4, 1, 4, 'Biển đẹp, đồ ăn tươi ngon. Dịch vụ đưa đón đúng giờ và chuyên nghiệp.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(3, 2, 5, 'Săn mây Cầu Đất cực kỳ ấn tượng, khí hậu mát mẻ và sắp xếp lịch trình vừa vặn không bị mệt.', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(5, 2, 5, 'Đà Lạt quá tuyệt vời, khách sạn sạch sẽ ngay trung tâm, dễ đi chợ đêm.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(2, 3, 5, 'Du thuyền 5 sao sang trọng, chèo kayak ở hang Luồn là trải nghiệm đáng nhớ nhất.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(4, 3, 4, 'Cảnh vịnh tuyệt đẹp, hải sản trên tàu rất tươi và đa dạng.', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(5, 4, 4, 'Phố cổ Hội An buổi tối lung linh, Cầu Vàng Bà Nà chụp hình rất đẹp.', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(4, 5, 5, 'Lên đỉnh Fansipan săn mây thành công! HDV bản địa rất am hiểu văn hóa Tây Bắc.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(3, 5, 5, 'Tour Sa Pa đáng tiền, lẩu cá hồi ngon và lịch trình rõ ràng.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(5, 6, 4, 'Vịnh Nha Trang nước trong xanh, tắm bùn rất thư giãn.', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(2, 7, 5, 'Biển Kỳ Co đẹp như tranh vẽ, hải sản Quy Nhơn – Phú Yên quá xuất sắc!', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(3, 7, 5, 'Cả nhà mình rất thích Eo Gió và Gành Đá Đĩa, xe đưa đón êm ái.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(4, 8, 5, 'Đi thuyền Tràng An yên bình, leo Hang Múa hơi mệt nhưng lên đỉnh cảnh cực kỳ mãn nhãn.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(2, 9, 5, 'Ẩm thực Huế ngon tuyệt, buổi tối nghe ca Huế trên sông Hương rất đáng trải nghiệm.', DATE_SUB(NOW(), INTERVAL 16 DAY)),
(5, 10, 5, 'Chợ nổi Cái Răng vui nhộn, ăn trái cây tại vườn Cồn Sơn tươi ngon.', DATE_SUB(NOW(), INTERVAL 13 DAY)),
(4, 11, 5, 'Tour Thái Lan 5N4Đ giá hợp lý, buffet Baiyoke Sky 86 tầng rất hoành tráng!', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(5, 12, 5, 'Singapore sạch đẹp, hướng dẫn viên hỗ trợ thủ tục xuất nhập cảnh siêu nhanh gọn.', DATE_SUB(NOW(), INTERVAL 8 DAY));

-- Danh sách yêu thích mẫu
INSERT INTO wishlists (user_id, tour_id) VALUES
(2, 7), (2, 11), (2, 12),
(3, 3), (3, 12),
(4, 1), (4, 13);

-- Yêu cầu liên hệ & tư vấn mẫu để Nhân viên CSKH & Admin test
INSERT INTO contact_messages (name, phone, email, topic, message, status, handled_by, staff_note, created_at) VALUES
('Nguyễn Hữu Tín', '0918223344', 'huutin@gmail.com', 'group', 'Công ty mình dự kiến tổ chức teambuilding khoảng 35 người đi Phú Quốc hoặc Quy Nhơn vào cuối tháng sau. Nhờ TiKaTravel gửi báo giá trọn gói.', 'new', NULL, NULL, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
('Trần Bảo Ngọc', '0903445566', 'baongoc@gmail.com', 'tour', 'Cho mình hỏi tour Singapore 4N3Đ có cần làm visa không và trẻ em 6 tuổi tính giá như thế nào?', 'processing', 7, 'Đã gọi tư vấn: công dân VN miễn visa Singapore dưới 30 ngày, trẻ em 5–11 tuổi tính 70% giá người lớn.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('Lê Quốc Khánh', '0976112288', 'quockhanh@gmail.com', 'booking', 'Mình đã chuyển khoản đơn tour Đà Lạt, nhờ bên mình kiểm tra và gửi biên lai qua email giúp nhé.', 'resolved', 6, 'Đã đối soát Vietcombank, xác nhận đơn và gửi biên lai điện tử cho khách.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('Phạm Mai Phương', '0932778899', 'maiphuong@gmail.com', 'tour', 'Mình muốn hỏi lịch khởi hành tháng sau của tour Du thuyền 5 sao Vịnh Hạ Long cho 4 người lớn.', 'new', NULL, NULL, DATE_SUB(NOW(), INTERVAL 6 HOUR));


-- Bộ 5 hình ảnh mô tả chi tiết cho toàn bộ 24 tour (120 hình ảnh kiểu Vietravel)
INSERT INTO tour_images (tour_id, image_url, caption, sort_order) VALUES
-- Tour 1: Phú Quốc 4N3Đ
(1, 'https://images.unsplash.com/photo-1510414842594-a61c69b5ae57?w=1000', 'Biển xanh cát trắng đảo ngọc Phú Quốc', 1),
(1, 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1000', 'Lặn ngắm rạn san hô rực rỡ tour 4 đảo', 2),
(1, 'https://images.unsplash.com/photo-1540541338287-41700207dee6?w=1000', 'Nghỉ dưỡng Resort 4* hồ bơi sát biển', 3),
(1, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1000', 'Hoàng hôn rực rỡ tại bờ biển phía Tây', 4),
(1, 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1000', 'Thưởng thức hải sản tươi sống chợ đêm Dương Đông', 5),
-- Tour 2: Đà Lạt 3N2Đ
(2, 'https://images.unsplash.com/photo-1589308078059-be1415eab4c3?w=1000', 'Toàn cảnh cao nguyên Đà Lạt mộng mơ', 1),
(2, 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=1000', 'Rừng thông xanh mướt bên hồ Tuyền Lâm', 2),
(2, 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?w=1000', 'Cung đường săn mây sáng sớm Cầu Đất', 3),
(2, 'https://images.unsplash.com/photo-1519681393784-d120267933ba?w=1000', 'Khung cảnh núi đồi se lạnh trong sương', 4),
(2, 'https://images.unsplash.com/photo-1555126634-323283e090fa?w=1000', 'Ẩm thực nóng hổi đặc sản phố núi về đêm', 5),
-- Tour 3: Du thuyền 5* Vịnh Hạ Long 3N2Đ
(3, 'https://images.unsplash.com/photo-1528127269322-539801943592?w=1000', 'Vịnh Hạ Long di sản thiên nhiên thế giới', 1),
(3, 'https://images.unsplash.com/photo-1544551763-77ef2d0cfc6c?w=1000', 'Trải nghiệm du thuyền 5 sao sang trọng trên vịnh', 2),
(3, 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?w=1000', 'Chèo kayak khám phá hang Luồn và vịnh xanh', 3),
(3, 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=1000', 'Cabin ban công riêng hướng trọn mặt vịnh', 4),
(3, 'https://images.unsplash.com/photo-1573270689103-d7a4e42b609a?w=1000', 'Hoàng hôn thanh bình giữa hàng nghìn đảo đá vôi', 5),
-- Tour 4: Hội An – Đà Nẵng – Bà Nà Hills 3N2Đ
(4, 'https://images.unsplash.com/photo-1559592413-7cec4d0cae2b?w=1000', 'Phố cổ Hội An rực rỡ sắc đèn lồng bên sông Hoài', 1),
(4, 'https://images.unsplash.com/photo-1555921015-5532091f6026?w=1000', 'Góc phố cổ vàng rực đặc trưng di sản UNESCO', 2),
(4, 'https://images.unsplash.com/photo-1473116763249-2faaef81ccda?w=1000', 'Biển Mỹ Khê trong xanh cát mịn Đà Nẵng', 3),
(4, 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1000', 'Khách sạn 4* tiện nghi trung tâm thành phố biển', 4),
(4, 'https://images.unsplash.com/photo-1559314809-0d155014e29e?w=1000', 'Đặc sản cao lầu, mì Quảng chuẩn vị Xứ Quảng', 5),
-- Tour 5: Chinh phục Fansipan – Sa Pa 3N2Đ
(5, 'https://images.unsplash.com/photo-1570366583862-f91883984fde?w=1000', 'Ruộng bậc thang Mường Hoa tuyệt mỹ mùa mây', 1),
(5, 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=1000', 'Chinh phục nóc nhà Đông Dương Fansipan 3.143m', 2),
(5, 'https://images.unsplash.com/photo-1454496522488-7a8e488e8606?w=1000', 'Biển mây bồng bềnh trên dãy Hoàng Liên Sơn', 3),
(5, 'https://images.unsplash.com/photo-1432405972618-c60b0225b8f9?w=1000', 'Thác Tiên Sa trong lành tại bản Cát Cát', 4),
(5, 'https://images.unsplash.com/photo-1555126634-323283e090fa?w=1000', 'Lẩu cá hồi & ẩm thực nướng đặc trưng Tây Bắc', 5),
-- Tour 6: Nha Trang – VinWonders 3N2Đ
(6, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1000', 'Vịnh biển Nha Trang xanh ngọc nắng vàng', 1),
(6, 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1000', 'Lặn biển ngắm san hô tại khu bảo tồn Hòn Mun', 2),
(6, 'https://images.unsplash.com/photo-1537956965359-7573183d1f57?w=1000', 'Du ngoạn cano khám phá 3 đảo vịnh Nha Trang', 3),
(6, 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=1000', 'Lưu trú khách sạn 4* mặt biển đường Trần Phú', 4),
(6, 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1000', 'Tiệc hải sản và nem nướng trứ danh Khánh Hòa', 5),
-- Tour 7: Quy Nhơn – Kỳ Co – Eo Gió – Phú Yên 4N3Đ
(7, 'https://images.unsplash.com/photo-1506929562872-bb421503ef21?w=1000', 'Bãi biển Kỳ Co nước trong vắt tựa Maldives Việt Nam', 1),
(7, 'https://images.unsplash.com/photo-1473116763249-2faaef81ccda?w=1000', 'Cung đường ven biển Eo Gió hùng vĩ lộng gió', 2),
(7, 'https://images.unsplash.com/photo-1500375592092-40eb2168fd21?w=1000', 'Gành Đá Đĩa & Bãi Xép Hoa Vàng Cỏ Xanh Phú Yên', 3),
(7, 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=1000', 'Nghỉ dưỡng khách sạn 4* hướng biển Quy Nhơn', 4),
(7, 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1000', 'Hải sản đầm Ô Loan tươi ngon đậm vị miền Trung', 5),
-- Tour 8: Ninh Bình – Tràng An – Hang Múa 2N1Đ
(8, 'https://images.unsplash.com/photo-1583417319070-4a69db38a482?w=1000', 'Non nước hữu tình quần thể danh thắng Tràng An', 1),
(8, 'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1000', 'Ngồi thuyền nan lướt nhẹ trên dòng sông Ngô Đồng', 2),
(8, 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?w=1000', 'Toàn cảnh Tam Cốc nhìn từ đỉnh Ngọa Long Hang Múa', 3),
(8, 'https://images.unsplash.com/photo-1528181304800-259b08848526?w=1000', 'Kiến trúc bề thế chùa Bái Đính cố đô Hoa Lư', 4),
(8, 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1000', 'Bungalow 4* yên bình giữa đồng lúa Tam Cốc', 5),
-- Tour 9: Di sản Cố đô Huế – Phá Tam Giang 3N2Đ
(9, 'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=1000', 'Kinh thành Huế cổ kính trầm mặc bên sông Hương', 1),
(9, 'https://images.unsplash.com/photo-1528181304800-259b08848526?w=1000', 'Chùa Thiên Mụ & hệ thống lăng tẩm triều Nguyễn', 2),
(9, 'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1000', 'Hoàng hôn lãng mạn trên đầm phá Tam Giang', 3),
(9, 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=1000', 'Khách sạn 4* trung tâm cố đô thanh lịch', 4),
(9, 'https://images.unsplash.com/photo-1555126634-323283e090fa?w=1000', 'Tinh hoa ẩm thực cung đình & bún bò Huế', 5),
-- Tour 10: Miền Tây – Chợ Nổi Cái Răng – Cồn Sơn 2N1Đ
(10, 'https://images.unsplash.com/photo-1552465011-b4e21bf6e79a?w=1000', 'Sông nước miệt vườn xanh mát Miền Tây Nam Bộ', 1),
(10, 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?w=1000', 'Trải nghiệm chợ nổi Cái Răng nhộn nhịp lúc bình minh', 2),
(10, 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=1000', 'Vườn trái cây trĩu quả tại Cồn Sơn Cần Thơ', 3),
(10, 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=1000', 'Lưu trú khách sạn 4* gần Bến Ninh Kiều', 4),
(10, 'https://images.unsplash.com/photo-1559314809-0d155014e29e?w=1000', 'Thưởng thức cá lóc nướng trui và bánh dân gian', 5),
-- Tour 11: Thái Lan Bangkok – Pattaya 5N4Đ
(11, 'https://images.unsplash.com/photo-1508009603885-50cf7c579365?w=1000', 'Hoàng cung & Chùa Vàng rực rỡ tại Bangkok', 1),
(11, 'https://images.unsplash.com/photo-1563492065599-3520f775eeed?w=1000', 'Dạo thuyền trên dòng sông Chao Phraya huyền thoại', 2),
(11, 'https://images.unsplash.com/photo-1504214208698-ea1916a2195a?w=1000', 'Biển xanh đảo San Hô Coral Pattaya sôi động', 3),
(11, 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=1000', 'Khách sạn 4* chuẩn quốc tế trung tâm Bangkok & Pattaya', 4),
(11, 'https://images.unsplash.com/photo-1559314809-0d155014e29e?w=1000', 'Buffet 5* Baiyoke Sky 86 tầng & ẩm thực đường phố Thái', 5),
-- Tour 12: Singapore – Sentosa 4N3Đ
(12, 'https://images.unsplash.com/photo-1525625293386-3f8f99389edd?w=1000', 'Toàn cảnh Marina Bay Sands & đảo quốc Sư Tử về đêm', 1),
(12, 'https://images.unsplash.com/photo-1508964942454-1a56651d54ac?w=1000', 'Khu vườn siêu cây Gardens by the Bay lung linh', 2),
(12, 'https://images.unsplash.com/photo-1565967511849-76a60a516170?w=1000', 'Công viên Sư Tử Biển Merlion & đường chân trời Singapore', 3),
(12, 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=1000', 'Khách sạn 4* hiện đại gần khu mua sắm Orchard', 4),
(12, 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1000', 'Thưởng thức cua sốt ớt và ẩm thực đa văn hóa Chinatown', 5),
-- Tour 13: Nghỉ dưỡng Resort 5* Phú Quốc 3N2Đ
(13, 'https://images.unsplash.com/photo-1540541338287-41700207dee6?w=1000', 'Resort 5 sao hồ bơi vô cực bãi Dài Phú Quốc', 1),
(13, 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=1000', 'Không gian nghỉ dưỡng riêng tư chuẩn 5 sao quốc tế', 2),
(13, 'https://images.unsplash.com/photo-1510414842594-a61c69b5ae57?w=1000', 'Bãi biển riêng cát trắng mịn nước trong xanh', 3),
(13, 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=1000', 'Trải nghiệm Spa thư giãn và khu vui chơi VinWonders', 4),
(13, 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1000', 'Buffet hải sản 5 sao phong phú trong khuôn viên resort', 5),
-- Tour 14: Đà Nẵng – Hội An – Cù Lao Chàm 4N3Đ
(14, 'https://images.unsplash.com/photo-1555921015-5532091f6026?w=1000', 'Phố cổ Hội An đậm sắc di sản & ẩm thực Xứ Quảng', 1),
(14, 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1000', 'Lặn ngắm san hô tại khu dự trữ sinh quyển Cù Lao Chàm', 2),
(14, 'https://images.unsplash.com/photo-1559592413-7cec4d0cae2b?w=1000', 'Thả hoa đăng lung linh trên dòng sông Hoài về đêm', 3),
(14, 'https://images.unsplash.com/photo-1473116763249-2faaef81ccda?w=1000', 'Bán đảo Sơn Trà và bãi biển Mỹ Khê rực nắng', 4),
(14, 'https://images.unsplash.com/photo-1559314809-0d155014e29e?w=1000', 'Food tour bánh tráng cuốn thịt heo, cao lầu & cơm gà', 5),
-- Tour 15: Đà Lạt Camping & Trekking Langbiang 2N1Đ
(15, 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=1000', 'Cắm trại glamping giữa rừng thông se lạnh Đà Lạt', 1),
(15, 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=1000', 'Cung đường trekking xanh mát chinh phục Langbiang', 2),
(15, 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?w=1000', 'Chèo SUP đón sương sớm trên mặt hồ Tuyền Lâm', 3),
(15, 'https://images.unsplash.com/photo-1432405972618-c60b0225b8f9?w=1000', 'Trải nghiệm máng trượt xuyên rừng tại thác Datanla', 4),
(15, 'https://images.unsplash.com/photo-1555126634-323283e090fa?w=1000', 'Tiệc nướng BBQ ấm cúng bên lửa trại buổi tối', 5),
-- Tour 16: Hạ Long – Yên Tử 2N1Đ
(16, 'https://images.unsplash.com/photo-1573270689103-d7a4e42b609a?w=1000', 'Kỳ quan vịnh Hạ Long tuyến tham quan động Thiên Cung', 1),
(16, 'https://images.unsplash.com/photo-1528127269322-539801943592?w=1000', 'Du ngoạn tàu vịnh qua hòn Trống Mái biểu tượng', 2),
(16, 'https://images.unsplash.com/photo-1545569341-9eb8b30979d9?w=1000', 'Hành hương danh thắng Yên Tử linh thiêng giữa mây ngàn', 3),
(16, 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1000', 'Nghỉ ngơi tại khách sạn 4* khu vực Bãi Cháy', 4),
(16, 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1000', 'Bữa trưa hải sản Hạ Long phục vụ ngay trên tàu vịnh', 5),
-- Tour 17: Hà Giang – Đồng Văn – Sông Nho Quế 3N2Đ
(17, 'https://images.unsplash.com/photo-1557750255-c76072a7aad1?w=1000', 'Cung đường đèo Mã Pí Lèng hùng vĩ bậc nhất Việt Nam', 1),
(17, 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=1000', 'Cao nguyên đá Đồng Văn di sản địa chất toàn cầu', 2),
(17, 'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1000', 'Du thuyền sông Nho Quế xanh ngọc qua hẻm Tu Sản', 3),
(17, 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?w=1000', 'Dốc Thẩm Mã uốn lượn giữa núi non trùng điệp', 4),
(17, 'https://images.unsplash.com/photo-1555126634-323283e090fa?w=1000', 'Thưởng thức thắng cố, lẩu gà đen & bánh cuốn phố cổ', 5),
-- Tour 18: Mộc Châu – Đồi Chè Trái Tim – Cầu Kính Bạch Long 2N1Đ
(18, 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1000', 'Cao nguyên Mộc Châu xanh ngát trong nắng sớm', 1),
(18, 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=1000', 'Rừng thông Bản Áng thơ mộng bên hồ nước trong', 2),
(18, 'https://images.unsplash.com/photo-1432405972618-c60b0225b8f9?w=1000', 'Thác Dải Yếm trắng xóa giữa đại ngàn Sơn La', 3),
(18, 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?w=1000', 'Đồi chè xanh mướt & không khí cao nguyên mát lành', 4),
(18, 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=1000', 'Nghỉ dưỡng bungalow ấm cúng giữa thiên nhiên Mộc Châu', 5),
-- Tour 19: Quảng Bình – Phong Nha – Động Thiên Đường 3N2Đ
(19, 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?w=1000', 'Hệ thống thạch nhũ kỳ vĩ bên trong Động Thiên Đường', 1),
(19, 'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1000', 'Du thuyền ngược dòng sông Son vào Động Phong Nha', 2),
(19, 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?w=1000', 'Chèo kayak và tắm suối nước Moọc xanh ngọc bích', 3),
(19, 'https://images.unsplash.com/photo-1509316975850-ff9c5deb0cd9?w=1000', 'Trượt cát vui nhộn tại cồn cát Quang Phú Đồng Hới', 4),
(19, 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=1000', 'Nghỉ dưỡng khách sạn 4* ngay bờ biển Nhật Lệ', 5),
-- Tour 20: Phan Thiết – Mũi Né – Bàu Trắng 2N1Đ
(20, 'https://images.unsplash.com/photo-1509316975850-ff9c5deb0cd9?w=1000', 'Tiểu sa mạc đồi cát trắng Bàu Trắng đón bình minh', 1),
(20, 'https://images.unsplash.com/photo-1540541338287-41700207dee6?w=1000', 'Resort 4 sao sát biển Mũi Né có hồ bơi rộng thoáng', 2),
(20, 'https://images.unsplash.com/photo-1473116763249-2faaef81ccda?w=1000', 'Bãi biển Mũi Né nắng vàng và hàng dừa xanh mát', 3),
(20, 'https://images.unsplash.com/photo-1500375592092-40eb2168fd21?w=1000', 'Làng chài Mũi Né rực rỡ sắc thuyền thúng sáng sớm', 4),
(20, 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1000', 'Thưởng thức hải sản nướng bờ kè & bánh căn Phan Thiết', 5),
-- Tour 21: Côn Đảo Huyền Thoại 3N2Đ
(21, 'https://images.unsplash.com/photo-1519046904884-53103b34b206?w=1000', 'Bãi Đầm Trầu hoang sơ đẹp bậc nhất Côn Đảo', 1),
(21, 'https://images.unsplash.com/photo-1537956965359-7573183d1f57?w=1000', 'Làn nước trong xanh nhìn thấu đáy tại vịnh Côn Sơn', 2),
(21, 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1000', 'Rạn san hô tự nhiên phong phú quanh các hòn đảo nhỏ', 3),
(21, 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=1000', 'Resort 4* thanh bình giữa thiên nhiên đảo ngọc', 4),
(21, 'https://images.unsplash.com/photo-1506929562872-bb421503ef21?w=1000', 'Hoàng hôn yên ả tại Mũi Cá Mập Côn Đảo', 5),
-- Tour 22: Hàn Quốc Seoul – Đảo Nami – Everland 5N4Đ
(22, 'https://images.unsplash.com/photo-1517154421773-0529f29ea451?w=1000', 'Cung điện Gyeongbokgung cổ kính giữa lòng thủ đô Seoul', 1),
(22, 'https://images.unsplash.com/photo-1538485399081-7191377e8241?w=1000', 'Phố đêm Seoul & tháp Namsan lung linh ánh đèn', 2),
(22, 'https://images.unsplash.com/photo-1548115184-bc6544d06a58?w=1000', 'Làng cổ Bukchon Hanok & hàng cây lãng mạn đảo Nami', 3),
(22, 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=1000', 'Khách sạn 4* trung tâm tiện di chuyển mua sắm', 4),
(22, 'https://images.unsplash.com/photo-1555126634-323283e090fa?w=1000', 'Thưởng thức thịt nướng BBQ, gà hầm sâm & ẩm thực Myeongdong', 5),
-- Tour 23: Nhật Bản Tokyo – Núi Phú Sĩ – Kyoto – Osaka 6N5Đ
(23, 'https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?w=1000', 'Cố đô Kyoto cổ kính tuyệt đẹp bên chùa truyền thống', 1),
(23, 'https://images.unsplash.com/photo-1490806843957-31f4c9a91c65?w=1000', 'Núi Phú Sĩ hùng vĩ tuyết phủ biểu tượng Nhật Bản', 2),
(23, 'https://images.unsplash.com/photo-1540959733332-eab4deabeeaf?w=1000', 'Thủ đô Tokyo hiện đại & ngã tư Shibuya sầm uất', 3),
(23, 'https://images.unsplash.com/photo-1528360983277-13d401cdc186?w=1000', 'Cổng Torii đỏ rực tại đền Fushimi Inari & lâu đài Osaka', 4),
(23, 'https://images.unsplash.com/photo-1559314809-0d155014e29e?w=1000', 'Tinh hoa ẩm thực Nhật Bản: Sushi, Ramen & cua tuyết', 5),
-- Tour 24: Bali Ubud – Nusa Penida – Tanah Lot 4N3Đ
(24, 'https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=1000', 'Đền thiêng trên biển & không gian văn hóa đặc sắc Bali', 1),
(24, 'https://images.unsplash.com/photo-1518548419970-58e3b4079ab2?w=1000', 'Vách đá sống lưng khủng long Kelingking tại Nusa Penida', 2),
(24, 'https://images.unsplash.com/photo-1555400038-63f5ba517a47?w=1000', 'Ruộng bậc thang xanh ngút ngàn Tegalalang tại Ubud', 3),
(24, 'https://images.unsplash.com/photo-1573790387438-4da905039392?w=1000', 'Hoàng hôn kỳ vĩ tại đền Tanah Lot giữa Ấn Độ Dương', 4),
(24, 'https://images.unsplash.com/photo-1540541338287-41700207dee6?w=1000', 'Nghỉ dưỡng villa hồ bơi riêng chuẩn resort 4* Ubud', 5);

-- Tạo sẵn 4 đợt khởi hành sắp tới cho toàn bộ 24 tour (gồm đợt tiêu chuẩn và đợt cuối tuần/cao điểm)
INSERT INTO tour_departures (tour_id, departure_date, return_date, price, capacity, note, status)
SELECT id, DATE_ADD(CURDATE(), INTERVAL (6 + (id % 4)) DAY), DATE_ADD(CURDATE(), INTERVAL (6 + (id % 4) + days - 1) DAY), price, capacity, 'Chắc chắn khởi hành', 'open' FROM tours
UNION ALL
SELECT id, DATE_ADD(CURDATE(), INTERVAL (14 + (id % 3)) DAY), DATE_ADD(CURDATE(), INTERVAL (14 + (id % 3) + days - 1) DAY), ROUND(price * 1.05, -4), capacity, 'Đợt cuối tuần cao điểm', 'open' FROM tours
UNION ALL
SELECT id, DATE_ADD(CURDATE(), INTERVAL (22 + (id % 4)) DAY), DATE_ADD(CURDATE(), INTERVAL (22 + (id % 4) + days - 1) DAY), price, capacity, 'Đợt tiêu chuẩn', 'open' FROM tours
UNION ALL
SELECT id, DATE_ADD(CURDATE(), INTERVAL (31 + (id % 5)) DAY), DATE_ADD(CURDATE(), INTERVAL (31 + (id % 5) + days - 1) DAY), ROUND(price * 1.08, -4), capacity, 'Đợt lễ / Cuối tháng', 'open' FROM tours;

-- Liên kết các đơn đặt tour sắp khởi hành với đợt gần nhất để thể hiện số chỗ đã đặt thực tế
UPDATE bookings b
JOIN (
    SELECT tour_id, MIN(id) AS first_dep_id, MIN(departure_date) AS first_dep_date
    FROM tour_departures
    GROUP BY tour_id
) d ON d.tour_id = b.tour_id
SET b.departure_id = d.first_dep_id, b.departure_date = d.first_dep_date
WHERE b.departure_date >= CURDATE() AND b.status != 'cancelled';
