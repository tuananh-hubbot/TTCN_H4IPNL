-- Run once on MariaDB before deploying the updated ticket page.
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS emailed_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS booking_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    ticket_code VARCHAR(40) NULL,
    movie_title VARCHAR(255) NULL,
    room_name VARCHAR(255) NULL,
    show_date DATE NULL,
    start_time TIME NULL,
    total_amount DECIMAL(10,0) NOT NULL,
    reason ENUM('cancelled','expired') NOT NULL,
    archived_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_booking_history_user (user_id, archived_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preserve a summary before the existing cleanup removes pending bookings.
DELIMITER //
CREATE TRIGGER IF NOT EXISTS archive_pending_booking
BEFORE DELETE ON bookings FOR EACH ROW
BEGIN
    IF OLD.status = 'pending' THEN
        INSERT INTO booking_history
            (booking_id, user_id, ticket_code, movie_title, room_name,
             show_date, start_time, total_amount, reason)
        SELECT OLD.id, OLD.user_id, OLD.ticket_code, m.title, r.name,
               st.show_date, st.start_time, OLD.total_amount,
               IF(OLD.created_at <= NOW() - INTERVAL 10 MINUTE, 'expired', 'cancelled')
        FROM (SELECT 1 AS n) AS seed
        LEFT JOIN showtimes st ON st.id = OLD.showtime_id
        LEFT JOIN movies m ON m.id = st.movie_id
        LEFT JOIN rooms r ON r.id = st.room_id;
    END IF;
END//
DELIMITER ;
