CREATE DATABASE IF NOT EXISTS tekatravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tekatravel;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS reviews; DROP TABLE IF EXISTS bookings; DROP TABLE IF EXISTS tours; DROP TABLE IF EXISTS categories; DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS=1;
CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL, role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE categories (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, description TEXT NULL
) ENGINE=InnoDB;
CREATE TABLE tours (
 id INT AUTO_INCREMENT PRIMARY KEY, category_id INT NULL, name VARCHAR(200) NOT NULL,
 destination VARCHAR(200) NOT NULL, days INT NOT NULL DEFAULT 1, price DECIMAL(14,2) NOT NULL DEFAULT 0,
 capacity INT NOT NULL DEFAULT 20, description TEXT, image VARCHAR(500), status ENUM('active','inactive') DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE bookings (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, tour_id INT NOT NULL, quantity INT NOT NULL,
 total_amount DECIMAL(14,2) NOT NULL, departure_date DATE NOT NULL, payment_method VARCHAR(40) NOT NULL,
 status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(tour_id) REFERENCES tours(id)
) ENGINE=InnoDB;
CREATE TABLE reviews (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, tour_id INT NOT NULL, rating TINYINT NOT NULL,
 content TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_review(user_id,tour_id),
 FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(tour_id) REFERENCES tours(id)
) ENGINE=InnoDB;

INSERT INTO users(name,email,password,role) VALUES
('Quản trị viên','admin@tekatravel.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin');
INSERT INTO categories(name,description) VALUES
('Biển đảo','Khám phá biển xanh và những hòn đảo tuyệt đẹp'),
('Nghỉ dưỡng','Tận hưởng kỳ nghỉ thư giãn'),
('Văn hóa','Khám phá văn hóa và lịch sử');
INSERT INTO tours(category_id,name,destination,days,price,capacity,description,image) VALUES
(1,'Thiên đường biển đảo Phú Quốc','Phú Quốc, Kiên Giang',4,4590000,25,'Khám phá biển xanh, cáp treo Hòn Thơm, làng chài và những bãi biển tuyệt đẹp.','https://images.unsplash.com/photo-1510414842594-a61c69b5ae57?w=1000'),
(2,'Đà Lạt – Thành phố ngàn hoa','Đà Lạt, Lâm Đồng',3,2890000,30,'Trải nghiệm khí hậu se lạnh, đồi thông, hồ nước và những điểm check-in đặc trưng.','https://images.unsplash.com/photo-1528127269322-539801943592?w=1000'),
(1,'Khám phá vịnh Hạ Long','Hạ Long, Quảng Ninh',3,3990000,20,'Du thuyền giữa kỳ quan thiên nhiên, tham quan hang động và thưởng thức ẩm thực địa phương.','https://images.unsplash.com/photo-1528127269322-539801943592?w=1000'),
(3,'Hội An – Dấu ấn phố cổ','Hội An, Quảng Nam',2,2190000,20,'Dạo bước phố cổ, trải nghiệm văn hóa bản địa và ẩm thực miền Trung.','https://images.unsplash.com/photo-1528127269322-539801943592?w=1000');
