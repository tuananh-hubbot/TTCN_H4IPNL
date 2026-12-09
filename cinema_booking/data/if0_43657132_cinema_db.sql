-- =====================================================================
-- FILE IMPORT DÀNH CHO HOSTING (VD: InfinityFree)
-- Tên database đích: if0_43613667_cinema_db
-- Lưu ý: Trên shared hosting thường đã tạo sẵn database và không cho phép
-- chạy CREATE DATABASE / DELIMITER, nên file này bỏ qua các lệnh đó.
-- =====================================================================

-- 1. Người dùng
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Phim
CREATE TABLE IF NOT EXISTS movies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    duration INT NOT NULL COMMENT 'Thời lượng (phút)',
    genre VARCHAR(100),
    release_date DATE,
    poster VARCHAR(255),
    status ENUM('now_showing', 'coming_soon') DEFAULT 'now_showing'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Phòng chiếu
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    total_rows INT NOT NULL,
    seats_per_row INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Danh sách ghế cố định của từng phòng (VD: A1, A2, B1...)
CREATE TABLE IF NOT EXISTS seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    seat_row CHAR(1) NOT NULL,
    seat_number INT NOT NULL,
    seat_type ENUM('standard', 'vip') DEFAULT 'standard',
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Suất chiếu
CREATE TABLE IF NOT EXISTS showtimes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    movie_id INT NOT NULL,
    room_id INT NOT NULL,
    show_date DATE NOT NULL,
    start_time TIME NOT NULL,
    base_price DECIMAL(10, 0) NOT NULL,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Đơn đặt vé (Hóa đơn)
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    showtime_id INT NOT NULL,
    total_amount DECIMAL(10, 0) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (showtime_id) REFERENCES showtimes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Chi tiết từng ghế trong đơn đặt (Ràng buộc UNIQUE chống đặt trùng ghế)
CREATE TABLE IF NOT EXISTS booking_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    showtime_id INT NOT NULL,
    seat_id INT NOT NULL,
    price DECIMAL(10, 0) NOT NULL,
    UNIQUE KEY unique_seat_per_showtime (showtime_id, seat_id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- DỮ LIỆU MẪU
-- ==========================================

-- 1. Tài khoản mẫu (mật khẩu đều là: 123456)
INSERT INTO users (full_name, email, password, role) VALUES
('Quản Trị Viên', 'admin@cinema.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Nguyễn Văn A', 'user@cinema.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- 2. Phim mẫu
INSERT INTO movies (title, description, duration, genre, release_date, poster, status) VALUES
('Hành Tinh Cát: Phần 2', 'Hành trình của Paul Atreides cùng người Fremen trên sa mạc Arrakis.', 166, 'Khoa học viễn tưởng, Phiêu lưu', '2026-10-15', 'dune2.jpg', 'now_showing'),
('Mùa Hè Rực Rỡ', 'Câu chuyện thanh xuân, âm nhạc và những ước mơ dang dở.', 118, 'Tình cảm, Tâm lý', '2026-11-01', 'summer.jpg', 'now_showing'),
('Bí Mật Hầm Ngục Tối', 'Đội thám hiểm bước vào mê cung cổ xưa ẩn chứa nhiều cạm bẫy.', 132, 'Hành động, Giật gân', '2026-12-05', 'dungeon.jpg', 'coming_soon');

-- 3. Phòng chiếu mẫu
INSERT INTO rooms (name, total_rows, seats_per_row) VALUES
('Phòng 01', 6, 8),
('Phòng 02', 6, 8);

-- 4. Sinh sẵn ghế cho Phòng 01 (room_id = 1) và Phòng 02 (room_id = 2): A-F, 1-8
-- Lưu ý: Nếu ID phòng tự tăng trên hosting không bắt đầu từ 1, hãy thay room_id cho khớp với bảng rooms.
INSERT INTO seats (room_id, seat_row, seat_number, seat_type) VALUES
-- Phòng 01 (Hàng A-C: standard, Hàng D-F: vip)
(1, 'A', 1, 'standard'), (1, 'A', 2, 'standard'), (1, 'A', 3, 'standard'), (1, 'A', 4, 'standard'), (1, 'A', 5, 'standard'), (1, 'A', 6, 'standard'), (1, 'A', 7, 'standard'), (1, 'A', 8, 'standard'),
(1, 'B', 1, 'standard'), (1, 'B', 2, 'standard'), (1, 'B', 3, 'standard'), (1, 'B', 4, 'standard'), (1, 'B', 5, 'standard'), (1, 'B', 6, 'standard'), (1, 'B', 7, 'standard'), (1, 'B', 8, 'standard'),
(1, 'C', 1, 'standard'), (1, 'C', 2, 'standard'), (1, 'C', 3, 'standard'), (1, 'C', 4, 'standard'), (1, 'C', 5, 'standard'), (1, 'C', 6, 'standard'), (1, 'C', 7, 'standard'), (1, 'C', 8, 'standard'),
(1, 'D', 1, 'vip'),      (1, 'D', 2, 'vip'),      (1, 'D', 3, 'vip'),      (1, 'D', 4, 'vip'),      (1, 'D', 5, 'vip'),      (1, 'D', 6, 'vip'),      (1, 'D', 7, 'vip'),      (1, 'D', 8, 'vip'),
(1, 'E', 1, 'vip'),      (1, 'E', 2, 'vip'),      (1, 'E', 3, 'vip'),      (1, 'E', 4, 'vip'),      (1, 'E', 5, 'vip'),      (1, 'E', 6, 'vip'),      (1, 'E', 7, 'vip'),      (1, 'E', 8, 'vip'),
(1, 'F', 1, 'vip'),      (1, 'F', 2, 'vip'),      (1, 'F', 3, 'vip'),      (1, 'F', 4, 'vip'),      (1, 'F', 5, 'vip'),      (1, 'F', 6, 'vip'),      (1, 'F', 7, 'vip'),      (1, 'F', 8, 'vip'),
-- Phòng 02 (Hàng A-C: standard, Hàng D-F: vip)
(2, 'A', 1, 'standard'), (2, 'A', 2, 'standard'), (2, 'A', 3, 'standard'), (2, 'A', 4, 'standard'), (2, 'A', 5, 'standard'), (2, 'A', 6, 'standard'), (2, 'A', 7, 'standard'), (2, 'A', 8, 'standard'),
(2, 'B', 1, 'standard'), (2, 'B', 2, 'standard'), (2, 'B', 3, 'standard'), (2, 'B', 4, 'standard'), (2, 'B', 5, 'standard'), (2, 'B', 6, 'standard'), (2, 'B', 7, 'standard'), (2, 'B', 8, 'standard'),
(2, 'C', 1, 'standard'), (2, 'C', 2, 'standard'), (2, 'C', 3, 'standard'), (2, 'C', 4, 'standard'), (2, 'C', 5, 'standard'), (2, 'C', 6, 'standard'), (2, 'C', 7, 'standard'), (2, 'C', 8, 'standard'),
(2, 'D', 1, 'vip'),      (2, 'D', 2, 'vip'),      (2, 'D', 3, 'vip'),      (2, 'D', 4, 'vip'),      (2, 'D', 5, 'vip'),      (2, 'D', 6, 'vip'),      (2, 'D', 7, 'vip'),      (2, 'D', 8, 'vip'),
(2, 'E', 1, 'vip'),      (2, 'E', 2, 'vip'),      (2, 'E', 3, 'vip'),      (2, 'E', 4, 'vip'),      (2, 'E', 5, 'vip'),      (2, 'E', 6, 'vip'),      (2, 'E', 7, 'vip'),      (2, 'E', 8, 'vip'),
(2, 'F', 1, 'vip'),      (2, 'F', 2, 'vip'),      (2, 'F', 3, 'vip'),      (2, 'F', 4, 'vip'),      (2, 'F', 5, 'vip'),      (2, 'F', 6, 'vip'),      (2, 'F', 7, 'vip'),      (2, 'F', 8, 'vip');

-- 5. Suất chiếu mẫu
INSERT INTO showtimes (movie_id, room_id, show_date, start_time, base_price) VALUES
(1, 1, CURDATE(), '19:00:00', 85000),
(1, 2, CURDATE(), '21:15:00', 95000),
(2, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:30:00', 80000);

ALTER TABLE `users`
ADD COLUMN `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
ADD COLUMN `verify_code` VARCHAR(10) NULL,
ADD COLUMN `verify_expires_at` DATETIME NULL;
