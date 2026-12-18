# Vé khách hàng và chuyển khoản

## Cài đặt

1. Sao lưu cơ sở dữ liệu trước khi cập nhật. Chạy `database/migrations/001_booking_history.sql` trên MariaDB. Migration thêm cột thời điểm gửi email và bảng lịch sử. PHP lưu lịch sử khi hủy hoặc hết hạn.
2. Với PHP cài trực tiếp, chạy `composer install --no-dev` trong `app`. Cần PHP có GD, PDO MySQL, DOM và mbstring. Với Docker, chạy `docker compose build web` rồi `docker compose up -d`. Migration vẫn cần chạy riêng trên database hiện có.
3. Đặt `VIETQR_BANK_BIN` và `VIETQR_ACCOUNT_NO` trong `.env` khi dùng Docker. Với PHP trực tiếp, cung cấp hai biến môi trường cho tiến trình PHP. Trang tải ảnh QR từ img.vietqr.io với số tiền và mã đơn.
4. Cấu hình SMTP trong `app/config/mail.php` hoặc dùng tệp `secrets/mail.php` được Docker Compose gắn vào vị trí đó. PHPMailer đã có trong dự án.
5. Chạy `database/migrations/002_manual_payment_confirmation.sql` để lưu thời điểm và nhân viên đối soát.

Nếu đã cài bản cũ có trigger `archive_pending_booking`, cần gỡ trigger đó trước khi dùng PHP mới để tránh ghi lịch sử hai lần. Bản Docker cục bộ đã được cập nhật.

## Phạm vi hoạt động

Trang chuyển khoản hiển thị QR và thông tin ngân hàng. Chưa có kết nối dữ liệu giao dịch ngân hàng hoặc đối soát tự động. Không dùng trang này làm bằng chứng đã nhận tiền. Đơn pending vẫn hết hạn sau 10 phút theo cơ chế hiện tại.

Staff hoặc Admin mở **Đối soát thanh toán**, chọn đơn và đối chiếu giao dịch tiền về. Sau khi xác nhận, trang chuyển khoản của khách tự mở vé trong khoảng 8 giây. Hệ thống thử gửi email PDF kèm QR nếu SMTP và thư viện đã được cấu hình. Nếu gửi thất bại, khách có thể gửi lại từ Vé của tôi.

Đơn phải được xác nhận trong 10 phút giữ ghế. Nếu tiền về sau khi đơn hết hạn, nhân viên cần xử lý riêng với khách vì ghế có thể đã được đặt lại.

Lịch sử bắt đầu được lưu sau khi cài migration. Các đơn đã bị xóa trước đó không thể khôi phục. Gửi lại email có khoảng chờ 60 giây sau lần gửi thành công.

## Kiểm tra thủ công

- Đặt ghế, mở tab Chờ thanh toán, theo dõi đếm ngược và mở trang chuyển khoản. Kiểm tra số tiền, mã đơn và nội dung QR bằng ứng dụng ngân hàng.
- Hủy đơn, kiểm tra ghế được nhả và đơn xuất hiện trong Lịch sử. Tạo đơn khác, đợi hết 10 phút rồi tải lại trang để kiểm tra trạng thái hết hạn.
- Với vé đã xác nhận, mở tab Vé của tôi, xem và in vé, tải PDF, quét QR bằng màn hình soát vé Staff. Kiểm tra màn hình in tại quầy vẫn hoạt động.
- Gửi email tới hộp thư thử nghiệm, kiểm tra QR và PDF đính kèm. Bấm gửi lại trong vòng 60 giây để kiểm tra thông báo chờ.
- Kiểm tra hai tài khoản riêng biệt và các đơn thiếu thông tin phim hoặc phòng.
- Thanh toán hai lần và webhook lặp lại chưa có luồng tích hợp trong bản này, nên chưa thể kiểm thử hai trường hợp đó.
