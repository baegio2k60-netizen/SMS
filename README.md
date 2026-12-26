# Student Management System (SMS) — Nhóm 5

Ứng dụng web quản lý sinh viên bằng **PHP 8 + MySQL**, chạy trên **XAMPP** trong mạng nội bộ, đúng theo các tài liệu của nhóm:
Phác thảo dự án v1.1, Đặc tả giao diện SMS v1.1 (SMS-IF-000 ÷ SMS-IF-005), Bộ 53 test case theo use case và 58 test case theo màn hình.

## 1. Cài đặt (3 bước)

1. Copy thư mục `SMS_Web` vào `C:\xampp\htdocs\sms` (đã có sẵn bản copy tại đó nếu bạn dùng máy này).
2. Khởi động **Apache** và **MySQL** trong XAMPP Control Panel.
3. Import `database/schema.sql` vào MySQL:
   - Mở `http://localhost/phpmyadmin` → Database `sms_db` → tab **Import** → chọn `database/schema.sql` → Go.
   - Hoặc dùng lệnh: `C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql`
4. Truy cập: **http://localhost/sms/login.php**

**Tài khoản quản trị mặc định:** `admin` / `admin123` (mật khẩu lưu dạng `password_hash`, có thể đổi trong bảng `admins`).

> Nếu MySQL của bạn đã đặt mật khẩu root, sửa `DB_PASS` trong `includes/config.php` hoặc set biến môi trường `SMS_DB_PASS`.

## 2. Ánh xạ màn hình / use case

| Mã màn hình | File | Use case |
|---|---|---|
| SMS-IF-000 Template chung | `includes/template_header.php`, `template_footer.php`, `assets/css/style.css` | Dùng chung UC-02 ÷ UC-07 |
| SMS-IF-001 Đăng nhập | `login.php`, `logout.php` | UC-01, UC-02 |
| SMS-IF-002 Trang tổng quan | `dashboard.php` | UC-03 |
| SMS-IF-003 Quản lý sinh viên | `students.php` | UC-06, UC-07 (khởi đầu UC-04, UC-05) |
| SMS-IF-004 Thêm mới sinh viên | `student_add.php`, `includes/validation.php` | UC-04 |
| SMS-IF-005 Sửa thông tin sinh viên | `student_edit.php`, `includes/validation.php` | UC-05 |

## 3. Dữ liệu mẫu (khớp toàn bộ kỳ vọng test case)

8 sinh viên `4751050101` ÷ `4751050108`, 3 lớp `CNTT47A/B/C`, tổng điểm **66,2**, điểm trung bình **8,28**, điểm cao nhất **9,5**, Top 3 = `0106 (9,5)`, `0102 (9,2)`, `0104 (8,8)`.
- 4 sinh viên có chữ "Thị" → khớp `TC_046`.
- Tìm "Nguyễn" → trả về `4751050101 - Nguyễn Văn An` → khớp `TC_051`.
- Thêm `4751050109` điểm `10` → trung bình **8,47** → khớp `TC_016`.
- Xóa `4751050103` (7,4) → trung bình **8,40**, vẫn 3 lớp → khớp `TC_017`.

## 4. Các quy tắc đã hiện thực

- Chưa đăng nhập mà vào trực tiếp trang chức năng → chuyển về `login.php`; `Cache-Control: no-store` chặn nút Back sau đăng xuất.
- Đăng nhập sai: giữ nguyên tên đăng nhập, xóa trống mật khẩu; mật khẩu che bằng `type="password"`, Enter gửi form.
- Thống kê: `COUNT(*)`, `COUNT(DISTINCT lop)`, `ROUND(AVG(diem),2)`, `MAX(diem)`; khi chưa có sinh viên → 0 và Top 3 để trống.
- Tìm kiếm `LIKE %q%` theo MSSV hoặc họ tên, sắp MSSV tăng dần; ô trống báo `"Vui lòng nhập nội dung tìm kiếm"` nhưng vẫn giữ danh sách đầy đủ; không khớp báo `"Không có kết quả phù hợp"`.
- Chọn dòng → highlight cyan + panel thông tin; `[Sửa]`/`[Xóa]` xám khi chưa chọn; `[Xóa]` mở hộp thoại `"Bạn có muốn xóa sinh viên ...?"` với `[Không]`/`[Có]`.
- Validate: `"Thông tin bắt buộc"`, `"Điểm phải là số từ 0 đến 10"`, `"Mã số sinh viên đã tồn tại"`; lỗi theo thứ tự từ trên xuống, viền đỏ + `!`, focus ô lỗi đầu tiên.
- Sửa: ô MSSV `readonly` nền xám; cập nhật theo khóa chính không đổi MSSV.

## 5. Cấu trúc thư mục

```
SMS_Web/
├── database/schema.sql          # Tạo DB, bảng admins/students, 8 bản ghi mẫu
├── includes/
│   ├── config.php               # Kết nối mysqli, session, helper, quy tắc rút gọn tên
│   ├── auth.php                 # require_login()
│   ├── validation.php           # Kiểm tra dữ liệu sinh viên
│   ├── template_header.php      # SMS-IF-000
│   └── template_footer.php      # SMS-IF-000
├── assets/css/style.css         # Giao diện nền tối, cyan, lỗi đỏ, thông báo xanh lá
├── assets/js/app.js             # Chọn dòng, panel, hộp thoại xóa, focus lỗi
├── login.php  logout.php  dashboard.php  students.php
├── student_add.php  student_edit.php
└── README.md
```
