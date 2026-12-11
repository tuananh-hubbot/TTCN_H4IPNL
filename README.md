# DC Cinema — Docker

Dự án sử dụng PHP, Apache và MariaDB. Mã nguồn PHP nằm trong `app/`; cấu trúc và dữ liệu CSDL được giữ theo ứng dụng hiện có.

## Chạy local

1. Cài Docker Desktop và mở Docker Engine.
2. Sao chép `.env.example` thành `.env`, đặt hai mật khẩu DB local mới; điền SMTP credentials mới nếu muốn bật email xác thực. Không commit `.env`.
3. Tại thư mục chứa `docker-compose.yml`, chạy:

   ```powershell
   docker compose up --build
   ```

4. Mở <http://localhost:8080>.

Compose tạo MariaDB 11.8, đợi healthcheck rồi khởi động PHP 8.4/Apache. CSDL được import từ `database/init/001_cinema_booking.sql` khi volume database được tạo lần đầu. Dữ liệu CSDL và ảnh tải lên nằm trong các named volume `db_data` và `uploads_data`.

Để dừng: `docker compose down`. Dữ liệu được giữ trong volumes. Muốn tạo CSDL sạch để import lại từ đầu, dùng `docker compose down -v` (lệnh này xóa dữ liệu trong volumes).

## Cấu hình bí mật

- `.env.example` chỉ là mẫu. Tạo `.env` cục bộ và dùng mật khẩu SMTP/DB mới do thành viên quản lý cung cấp.
- Không commit `.env`, mật khẩu SMTP, mật khẩu DB hoặc bản sao lưu `_backup/`.
- Giá trị SMTP cũ trong lịch sử Git đã bị lộ; cần thu hồi và tạo lại trước khi bật gửi email hoặc đẩy commit ra remote.

## Cấu trúc

```text
app/                  PHP, tài nguyên, PHPMailer và cấu hình đọc biến môi trường
database/init/        Dump SQL khởi tạo MariaDB
 docker/php/          Dockerfile, php.ini
 docs/                 Tài liệu dự án
 scripts/              Hướng dẫn/công cụ hỗ trợ
 docker-compose.yml    Hai service web và db
 .env.example          Tên biến và giá trị mẫu, không chứa bí mật
 _backup/              ZIP nguyên trạng trước di chuyển (chỉ lưu local, bị ignore)
```

Múi giờ PHP/container là `Asia/Ho_Chi_Minh`; charset kết nối MySQL dùng `utf8mb4`.


