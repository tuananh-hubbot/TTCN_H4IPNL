# DC Cinema — Docker

Dự án sử dụng PHP, Apache và MariaDB. Mã nguồn PHP nằm trong `app/`; cấu trúc và dữ liệu CSDL được giữ theo ứng dụng hiện có.

## Chạy local

1. Cài Docker Desktop và mở Docker Engine.
2. Sao chép `.env.example` thành `.env` và đặt hai mật khẩu DB local mới.
3. Tạo thư mục `secrets/`, sao chép `app/config/mail.example.php` thành `secrets/mail.php`, rồi điền SMTP credentials mới để bật email xác thực. File này không được commit.
4. Tại thư mục chứa `docker-compose.yml`, chạy:

   ```powershell
   docker compose up --build
   ```

5. Mở <http://localhost:8080>.

Compose tạo MariaDB 11.8, đợi healthcheck rồi khởi động PHP 8.4/Apache. CSDL được import từ `database/init/001_cinema_booking.sql` khi volume database được tạo lần đầu. Dữ liệu CSDL và ảnh tải lên nằm trong các named volume `db_data` và `uploads_data`.

SQL dump chứa schema và dữ liệu tại thời điểm xuất, nên database Docker được khởi tạo từ bản sao đó. Hai database ban đầu có thể giống nhau, nhưng Docker và InfinityFree là hai database độc lập; thay đổi đặt vé trên bên này sẽ không tự xuất hiện bên kia.

Để dừng: `docker compose down`. Dữ liệu được giữ trong volumes. Muốn tạo CSDL sạch để import lại từ đầu, dùng `docker compose down -v` (lệnh này xóa dữ liệu trong volumes).

## Cấu hình bí mật

- `.env.example` chỉ là mẫu cho DB local. Tạo `.env` cục bộ và chọn mật khẩu mới cho DB.
- `secrets/mail.php` được tạo từ file mẫu và chỉ lưu trên máy chạy Docker; không commit file này.
- Khi chạy trong Docker, pp/config/db.php kết nối tới service db; khi chạy ngoài Compose, nó đọc secrets/hosting-db.php. Hai kết nối dùng database riêng, không đồng bộ.
- Không commit `.env`, mật khẩu SMTP/DB hoặc bản sao lưu `_backup/`.
- Giá trị SMTP cũ trong lịch sử Git đã bị lộ; cần thu hồi và tạo lại trước khi bật gửi email hoặc đẩy commit ra remote.

## Cấu trúc

```text
app/                  PHP, tài nguyên, PHPMailer và file mẫu cấu hình SMTP
database/init/        Dump SQL khởi tạo MariaDB
docker/php/           Dockerfile, php.ini
docs/                 Tài liệu dự án
scripts/              Hướng dẫn/công cụ hỗ trợ
docker-compose.yml    Hai service web và db
secrets/mail.php      Cấu hình SMTP local, bị Git ignore
.env.example          Mẫu biến cấu hình DB, không chứa bí mật
_backup/              ZIP nguyên trạng trước di chuyển (chỉ lưu local, bị ignore)
```

Múi giờ PHP/container là `Asia/Ho_Chi_Minh`; charset kết nối MySQL dùng `utf8mb4`.


