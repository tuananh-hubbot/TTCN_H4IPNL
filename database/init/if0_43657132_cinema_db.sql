-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Máy chủ: sql307.infinityfree.com
-- Thời gian đã tạo: Th12 13, 2026 lúc 05:25 AM
-- Phiên bản máy phục vụ: 11.8.10-MariaDB
-- Phiên bản PHP: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `if0_43657132_cinema_db`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ticket_code` varchar(40) DEFAULT NULL,
  `showtime_id` int(11) NOT NULL,
  `total_amount` decimal(10,0) NOT NULL,
  `status` enum('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
  `checked_in_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `ticket_code`, `showtime_id`, `total_amount`, `status`, `checked_in_at`, `created_at`) VALUES
(13, 8, 'DC-20261213-2E2AEA93', 10, 105000, 'confirmed', '2026-12-13 02:19:48', '2026-12-13 10:17:02');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `booking_details`
--

CREATE TABLE `booking_details` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `showtime_id` int(11) NOT NULL,
  `seat_id` int(11) NOT NULL,
  `price` decimal(10,0) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `booking_details`
--

INSERT INTO `booking_details` (`id`, `booking_id`, `showtime_id`, `seat_id`, `price`) VALUES
(13, 13, 10, 28, 105000);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `movies`
--

CREATE TABLE `movies` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `duration` int(11) NOT NULL COMMENT 'Thời lượng (phút)',
  `genre` varchar(100) DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `poster` varchar(255) DEFAULT NULL,
  `status` enum('now_showing','coming_soon') DEFAULT 'now_showing'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `movies`
--

INSERT INTO `movies` (`id`, `title`, `description`, `duration`, `genre`, `release_date`, `poster`, `status`) VALUES
(1, 'Hành Tinh Cát: Phần 2', 'Hành trình của Paul Atreides cùng người Fremen trên sa mạc Arrakis.', 166, 'Khoa học viễn tưởng, Phiêu lưu', '2026-10-15', 'dune2.jpg', 'now_showing'),
(2, 'Mùa Hè Rực Rỡ', 'Câu chuyện thanh xuân, âm nhạc và những ước mơ dang dở.', 118, 'Tình cảm, Tâm lý', '2026-11-01', 'summer.jpg', 'now_showing'),
(3, 'Bí Mật Hầm Ngục Tối', 'Đội thám hiểm bước vào mê cung cổ xưa ẩn chứa nhiều cạm bẫy.', 132, 'Hành động, Giật gân', '2026-12-05', 'dungeon.jpg', 'coming_soon'),
(17, 'Inside Out 2: Những Mảnh Ghép Cảm Xúc 2', 'Riley bước vào tuổi dậy thì và trung tâm điều khiển cảm xúc bất ngờ chào đón thêm những cảm xúc mới.', 96, 'Hoạt hình, Gia đình', '2026-11-22', 'inside-out-2.jpg', 'now_showing'),
(18, 'Deadpool & Wolverine', 'Wade Wilson buộc phải hợp tác cùng một Wolverine bất đắc dĩ để cứu lấy thế giới của mình.', 128, 'Hành động, Hài hước', '2026-11-25', 'deadpool-wolverine.jpg', 'now_showing'),
(19, 'Mai', 'Câu chuyện tình cảm nhiều trắc trở giữa Mai và Dương giữa nhịp sống hiện đại tại Sài Gòn.', 131, 'Tình cảm, Tâm lý', '2026-11-28', 'mai.jpg', 'now_showing'),
(20, 'Lật Mặt 7: Một Điều Ước', 'Câu chuyện ấm áp và xúc động về tình mẫu tử và những người con trưởng thành với cuộc sống riêng.', 138, 'Gia đình, Chính kịch', '2026-12-18', 'lat-mat-7.jpg', 'coming_soon'),
(21, 'Godzilla x Kong: Đế Chế Mới', 'Hai siêu quái vật cổ đại buộc phải liên thủ trước một mối đe dọa khổng lồ ẩn sâu dưới lòng Trái Đất.', 115, 'Hành động, Quái vật', '2026-12-22', 'godzilla-kong.jpg', 'coming_soon'),
(22, 'Kung Fu Panda 4', 'Po chuẩn bị trở thành Thủ lĩnh Tinh thần của Thung lũng Bình Yên và phải tìm người kế nhiệm Thần Long Đại Hiệp.', 94, 'Hoạt hình, Hài hước', '2026-12-25', 'kungfu-panda-4.jpg', 'coming_soon'),
(23, 'Exhuma: Quật Mộ Trùng Ma', 'Một nhóm pháp sư và thầy phong thủy cùng khai quật một ngôi mộ cổ bí ẩn và đánh thức thế lực tà ác.', 134, 'Kinh dị, Bí ẩn', '2027-01-05', 'exhuma.jpg', 'coming_soon'),
(24, 'Oppenheimer', 'Câu chuyện về nhà vật lý J. Robert Oppenheimer và vai trò của ông trong dự án chế tạo bom nguyên tử.', 180, 'Tiểu sử, Lịch sử', '2026-12-06', 'oppenheimer.jpg', ''),
(25, 'Interstellar: Hố Đen Tử Thần', 'Một nhóm phi hành gia du hành qua lỗ sâu vũ trụ để tìm kiếm hành tinh mới cho sự sinh tồn của nhân loại.', 169, 'Viễn tưởng, Phiêu lưu', '2026-12-10', 'interstellar.jpg', ''),
(26, 'Your Name: Tên Cậu Là Gì?', 'Hai thiếu niên xa lạ ở hai vùng đất khác nhau bỗng nhiên hoán đổi cơ thể cho nhau trong những giấc mơ.', 106, 'Hoạt hình, Lãng mạn', '2026-12-12', 'your-name.jpg', ''),
(27, 'Parasite: Ký Sinh Trùng', 'Sự chênh lệch giàu nghèo đẩy hai gia đình ở Seoul vào một chuỗi biến cố không thể lường trước.', 132, 'Tâm lý, Giật gân', '2026-12-14', 'parasite.jpg', ''),
(28, 'Dune: Hành Tinh Cát - Phần Hai', 'Paul Atreides hợp sức cùng Chani và người Fremen trên hành trình trả thù những kẻ đã hủy hoại gia tộc của anh.', 166, 'Hành động, Viễn tưởng', '2026-11-20', 'dune-21.jpg', 'now_showing');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `total_rows` int(11) NOT NULL,
  `seats_per_row` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `rooms`
--

INSERT INTO `rooms` (`id`, `name`, `total_rows`, `seats_per_row`) VALUES
(1, 'Phòng 01', 6, 8),
(2, 'Phòng 02', 6, 8);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `seats`
--

CREATE TABLE `seats` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `seat_row` char(1) NOT NULL,
  `seat_number` int(11) NOT NULL,
  `seat_type` enum('standard','vip') DEFAULT 'standard'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `seats`
--

INSERT INTO `seats` (`id`, `room_id`, `seat_row`, `seat_number`, `seat_type`) VALUES
(1, 1, 'A', 1, 'standard'),
(2, 1, 'A', 2, 'standard'),
(3, 1, 'A', 3, 'standard'),
(4, 1, 'A', 4, 'standard'),
(5, 1, 'A', 5, 'standard'),
(6, 1, 'A', 6, 'standard'),
(7, 1, 'A', 7, 'standard'),
(8, 1, 'A', 8, 'standard'),
(9, 1, 'B', 1, 'standard'),
(10, 1, 'B', 2, 'standard'),
(11, 1, 'B', 3, 'standard'),
(12, 1, 'B', 4, 'standard'),
(13, 1, 'B', 5, 'standard'),
(14, 1, 'B', 6, 'standard'),
(15, 1, 'B', 7, 'standard'),
(16, 1, 'B', 8, 'standard'),
(17, 1, 'C', 1, 'standard'),
(18, 1, 'C', 2, 'standard'),
(19, 1, 'C', 3, 'standard'),
(20, 1, 'C', 4, 'standard'),
(21, 1, 'C', 5, 'standard'),
(22, 1, 'C', 6, 'standard'),
(23, 1, 'C', 7, 'standard'),
(24, 1, 'C', 8, 'standard'),
(25, 1, 'D', 1, 'vip'),
(26, 1, 'D', 2, 'vip'),
(27, 1, 'D', 3, 'vip'),
(28, 1, 'D', 4, 'vip'),
(29, 1, 'D', 5, 'vip'),
(30, 1, 'D', 6, 'vip'),
(31, 1, 'D', 7, 'vip'),
(32, 1, 'D', 8, 'vip'),
(33, 1, 'E', 1, 'vip'),
(34, 1, 'E', 2, 'vip'),
(35, 1, 'E', 3, 'vip'),
(36, 1, 'E', 4, 'vip'),
(37, 1, 'E', 5, 'vip'),
(38, 1, 'E', 6, 'vip'),
(39, 1, 'E', 7, 'vip'),
(40, 1, 'E', 8, 'vip'),
(41, 1, 'F', 1, 'vip'),
(42, 1, 'F', 2, 'vip'),
(43, 1, 'F', 3, 'vip'),
(44, 1, 'F', 4, 'vip'),
(45, 1, 'F', 5, 'vip'),
(46, 1, 'F', 6, 'vip'),
(47, 1, 'F', 7, 'vip'),
(48, 1, 'F', 8, 'vip'),
(49, 2, 'A', 1, 'standard'),
(50, 2, 'A', 2, 'standard'),
(51, 2, 'A', 3, 'standard'),
(52, 2, 'A', 4, 'standard'),
(53, 2, 'A', 5, 'standard'),
(54, 2, 'A', 6, 'standard'),
(55, 2, 'A', 7, 'standard'),
(56, 2, 'A', 8, 'standard'),
(57, 2, 'B', 1, 'standard'),
(58, 2, 'B', 2, 'standard'),
(59, 2, 'B', 3, 'standard'),
(60, 2, 'B', 4, 'standard'),
(61, 2, 'B', 5, 'standard'),
(62, 2, 'B', 6, 'standard'),
(63, 2, 'B', 7, 'standard'),
(64, 2, 'B', 8, 'standard'),
(65, 2, 'C', 1, 'standard'),
(66, 2, 'C', 2, 'standard'),
(67, 2, 'C', 3, 'standard'),
(68, 2, 'C', 4, 'standard'),
(69, 2, 'C', 5, 'standard'),
(70, 2, 'C', 6, 'standard'),
(71, 2, 'C', 7, 'standard'),
(72, 2, 'C', 8, 'standard'),
(73, 2, 'D', 1, 'vip'),
(74, 2, 'D', 2, 'vip'),
(75, 2, 'D', 3, 'vip'),
(76, 2, 'D', 4, 'vip'),
(77, 2, 'D', 5, 'vip'),
(78, 2, 'D', 6, 'vip'),
(79, 2, 'D', 7, 'vip'),
(80, 2, 'D', 8, 'vip'),
(81, 2, 'E', 1, 'vip'),
(82, 2, 'E', 2, 'vip'),
(83, 2, 'E', 3, 'vip'),
(84, 2, 'E', 4, 'vip'),
(85, 2, 'E', 5, 'vip'),
(86, 2, 'E', 6, 'vip'),
(87, 2, 'E', 7, 'vip'),
(88, 2, 'E', 8, 'vip'),
(89, 2, 'F', 1, 'vip'),
(90, 2, 'F', 2, 'vip'),
(91, 2, 'F', 3, 'vip'),
(92, 2, 'F', 4, 'vip'),
(93, 2, 'F', 5, 'vip'),
(94, 2, 'F', 6, 'vip'),
(95, 2, 'F', 7, 'vip'),
(96, 2, 'F', 8, 'vip');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `showtimes`
--

CREATE TABLE `showtimes` (
  `id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `show_date` date NOT NULL,
  `start_time` time NOT NULL,
  `base_price` decimal(10,0) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `showtimes`
--

INSERT INTO `showtimes` (`id`, `movie_id`, `room_id`, `show_date`, `start_time`, `base_price`) VALUES
(1, 1, 1, '2026-12-09', '19:00:00', 85000),
(2, 1, 2, '2026-12-09', '21:15:00', 95000),
(3, 2, 1, '2026-12-10', '18:30:00', 80000),
(4, 3, 1, '2026-12-09', '19:30:00', 85000),
(5, 18, 1, '2026-12-09', '19:30:00', 85000),
(6, 28, 1, '2026-12-09', '19:30:00', 90000),
(7, 22, 1, '2026-12-11', '21:30:00', 85000),
(8, 3, 1, '2026-12-12', '19:30:00', 85000),
(9, 3, 1, '2026-12-14', '19:30:00', 85000),
(10, 19, 1, '2026-12-09', '19:30:00', 85000);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','staff','admin') NOT NULL DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verify_token` varchar(64) DEFAULT NULL,
  `verify_expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `created_at`, `is_verified`, `verify_token`, `verify_expires_at`) VALUES
(1, 'Quản Trị Viên', 'admin@cinema.vn', '$2y$12$/4AuHUWJiP9bRlCYNNn8suJdH1SUhDjIbnDA8cxpsOkzuveO9x.xe', 'admin', '2026-12-09 19:07:21', 1, NULL, NULL),
(2, 'Nguyễn Văn An', 'user@cinema.vn', '$2y$12$/4AuHUWJiP9bRlCYNNn8suJdH1SUhDjIbnDA8cxpsOkzuveO9x.xe', 'user', '2026-12-09 19:07:21', 1, NULL, NULL),
(8, 'Đoàn Nguyễn Tuấn Anh', 'tubin0654@gmail.com', '$2y$12$/4AuHUWJiP9bRlCYNNn8suJdH1SUhDjIbnDA8cxpsOkzuveO9x.xe', 'user', '2026-12-09 21:50:15', 1, NULL, NULL),
(9, 'Nhân Viên Quầy / Soát Vé', 'staff@cinema.vn', '$2y$12$/4AuHUWJiP9bRlCYNNn8suJdH1SUhDjIbnDA8cxpsOkzuveO9x.xe', 'staff', '2026-12-13 10:05:00', 1, NULL, NULL);

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ticket_code` (`ticket_code`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `showtime_id` (`showtime_id`);

--
-- Chỉ mục cho bảng `booking_details`
--
ALTER TABLE `booking_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_seat_per_showtime` (`showtime_id`,`seat_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `seat_id` (`seat_id`);

--
-- Chỉ mục cho bảng `movies`
--
ALTER TABLE `movies`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `seats`
--
ALTER TABLE `seats`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`);

--
-- Chỉ mục cho bảng `showtimes`
--
ALTER TABLE `showtimes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `movie_id` (`movie_id`),
  ADD KEY `room_id` (`room_id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_verify_token` (`verify_token`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT cho bảng `booking_details`
--
ALTER TABLE `booking_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT cho bảng `movies`
--
ALTER TABLE `movies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT cho bảng `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `seats`
--
ALTER TABLE `seats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=97;

--
-- AUTO_INCREMENT cho bảng `showtimes`
--
ALTER TABLE `showtimes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Ràng buộc đối với các bảng kết xuất
--

--
-- Ràng buộc cho bảng `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`showtime_id`) REFERENCES `showtimes` (`id`);

--
-- Ràng buộc cho bảng `booking_details`
--
ALTER TABLE `booking_details`
  ADD CONSTRAINT `booking_details_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_details_ibfk_2` FOREIGN KEY (`seat_id`) REFERENCES `seats` (`id`);

--
-- Ràng buộc cho bảng `seats`
--
ALTER TABLE `seats`
  ADD CONSTRAINT `seats_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Ràng buộc cho bảng `showtimes`
--
ALTER TABLE `showtimes`
  ADD CONSTRAINT `showtimes_ibfk_1` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `showtimes_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
