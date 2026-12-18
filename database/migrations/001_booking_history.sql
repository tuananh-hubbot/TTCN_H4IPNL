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

-- PHP archives pending bookings before deletion. No trigger is required.
