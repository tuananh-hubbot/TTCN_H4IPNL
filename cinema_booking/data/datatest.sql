USE cinema_db;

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

-- 4. Tự động sinh ghế cho cả 2 phòng (A-F, 1-8) bằng Stored Procedure tạm thời
DELIMITER $$
CREATE PROCEDURE generate_sample_seats()
BEGIN
    DECLARE r_id INT DEFAULT 1;
    DECLARE row_idx INT;
    DECLARE col_idx INT;
    DECLARE row_char CHAR(1);
    DECLARE s_type VARCHAR(10);

    WHILE r_id <= 2 DO
        SET row_idx = 0;
        WHILE row_idx < 6 DO
            SET row_char = CHAR(65 + row_idx); -- A, B, C, D, E, F
            SET s_type = IF(row_idx >= 3, 'vip', 'standard');
            SET col_idx = 1;
            WHILE col_idx <= 8 DO
                INSERT INTO seats (room_id, seat_row, seat_number, seat_type)
                VALUES (r_id, row_char, col_idx, s_type);
                SET col_idx = col_idx + 1;
            END WHILE;
            SET row_idx = row_idx + 1;
        END WHILE;
        SET r_id = r_id + 1;
    END WHILE;
END$$
DELIMITER ;

CALL generate_sample_seats();
DROP PROCEDURE generate_sample_seats;

-- 5. Suất chiếu mẫu
INSERT INTO showtimes (movie_id, room_id, show_date, start_time, base_price) VALUES
(1, 1, CURDATE(), '19:00:00', 85000),
(1, 2, CURDATE(), '21:15:00', 95000),
(2, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:30:00', 80000);