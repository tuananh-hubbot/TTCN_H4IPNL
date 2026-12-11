# Kiến trúc triển khai

- Trình duyệt truy cập Apache/PHP tại `http://localhost:8080`.
- PHP trong `app/` kết nối MariaDB qua hostname service `db:3306` trong mạng Docker Compose.
- PDO dùng `pdo_mysql`; schema và dữ liệu ban đầu được nạp từ `database/init/001_cinema_booking.sql` khi volume CSDL trống.
- PHPMailer được giữ nguyên trong `app/libs/PHPMailer/`; SMTP đọc từ biến môi trường do Compose truyền vào.
- Ảnh tải lên được lưu trong named volume `uploads_data`, còn dữ liệu MariaDB nằm trong `db_data`.
- PHP và container dùng `Asia/Ho_Chi_Minh`, kết nối CSDL dùng UTF-8 (`utf8mb4`).
