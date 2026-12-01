# WebSec Lab — PHP/MySQL trên Laragon

Ứng dụng demo lớp học với dữ liệu giả lập theo tình huống cửa hàng/sinh viên. Có SQL injection, IDOR, reflected XSS và CSRF. **Chỉ chạy trên Laragon localhost**, không đưa lên hosting hay mạng công cộng. Nhánh vulnerable cố ý không an toàn.

## Cài trên Laragon

1. Khởi động Apache và MySQL trong Laragon.
2. Mở HeidiSQL/phpMyAdmin, import file `websec_lab.sql` (SQL tạo database `websec_lab` và seed dữ liệu).
3. Đặt `hack_demo.php` trong thư mục web Laragon, ví dụ `C:\laragon\www\fa26\demo\hack_demo.php`.
4. Mở `http://localhost/fa26/demo/hack_demo.php`.

> Kết nối mặc định trong PHP là MySQL `127.0.0.1`, user `root`, password rỗng (cấu hình Laragon thường dùng). Nếu đã đổi thông tin MySQL, sửa dòng `new mysqli(...)` trong `hack_demo.php`. Mở bằng `localhost` hoặc `127.0.0.1`; truy cập qua hostname `.test` sẽ bị chặn có chủ đích.

## Tài khoản mẫu

| Vai trò | Username | Password |
|---|---|---|
| Sinh viên | `student` | `student123` |
| Giảng viên | `teacher` | `teach2026` |
| Quản trị demo | `admin` | `admin-demo` |

Tất cả là dữ liệu hoàn toàn hư cấu, dùng miền `.test`. Mật khẩu lưu dạng plaintext chỉ để sinh viên quan sát lỗi thiết kế trong lab; không dùng mẫu lưu trữ này cho ứng dụng thật.

## Chạy demo 60 phút

| Thời lượng | Hoạt động | Trọng tâm |
|---|---|---|
| 0–5 phút | Nêu phạm vi lab localhost, xác thực và phân quyền | Quy tắc thử nghiệm có ủy quyền |
| 5–17 phút | Đăng nhập ở chế độ vulnerable và an toàn | SQL injection; so sánh nối chuỗi với prepared statement |
| 17–29 phút | Mở hồ sơ ID 1, 2, 3 và đổi ID | IDOR; kiểm tra quyền mỗi lần truy cập đối tượng |
| 29–42 phút | Tìm kiếm ở hai chế độ | Reflected XSS; output encoding |
| 42–52 phút | Nhấn liên kết đổi email | CSRF; thao tác thay đổi trạng thái và token |
| 52–60 phút | Nhóm ghi nguyên nhân, tác động, cách sửa | Mỗi nhóm đề xuất kiểm soát và cách xác minh |

## Cách thử an toàn

- Chuyển qua liên kết **Vulnerable** để bật nhánh minh họa, quay lại **An toàn** để đối chiếu.
- SQLi: tại chế độ vulnerable, nhập username `' OR '1'='1' #` và password bất kỳ. Query SQL thật chỉ chạy trên database seed cục bộ.
- XSS: tại ô tìm kiếm trong chế độ vulnerable, nhập `<script>alert('lab')</script>`. Chỉ chạy JavaScript trong tab localhost của lab. Chế độ mặc định escape nội dung.
- IDOR: mở các liên kết hồ sơ ID khác. Demo cố ý chưa giới hạn quyền xem.
- CSRF: liên kết email dùng GET và không có token; dữ liệu thay đổi chỉ là seed lab.
- Dùng **Đăng xuất/reset** để quay về user 1; import lại `websec_lab.sql` để khôi phục dữ liệu ban đầu (lưu ý import xóa và tạo lại các bảng lab).

Trong mã vulnerable, truy vấn SQL ghép trực tiếp input và XSS xuất chuỗi chưa escape. Ở chế độ mặc định, login dùng prepared statement và XSS được encode. IDOR/CSRF được giữ làm bài tập phát hiện/phòng thủ, nên không nên chia sẻ máy chủ khi đang chạy lab.
"# hack_demo" 
