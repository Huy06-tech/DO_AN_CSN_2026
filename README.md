# Hệ thống Quản lý Sách Thư viện Đại học Trà Vinh (PHP + MySQL + Bootstrap 5 Offline)

## 1. Cấu trúc cơ sở dữ liệu (`database.sql`)
Thiết kế chuẩn hóa theo 10 chức năng của đề tài + nhóm bảng tài khoản/phân quyền (tổng 14 bảng có đầy đủ khóa chính & khóa ngoại):

### Nhóm 10 bảng chức năng chính
1. `categories` — Thể loại sách
2. `publishers` — Nhà xuất bản
3. `authors` — Tác giả
4. `publish_years` — Năm xuất bản
5. `editions` — Số lần tái bản
6. `locations` — Quản lý vị trí (tầng, khu vực)
7. `shelves` — Quản lý vị trí để kệ sách (`location_id` → `locations.id`)
8. `category_shelves` — Vị trí để sách phân theo thể loại (`category_id` → `categories.id`, `shelf_id` → `shelves.id`)
9. `books` — Bảng sách (`isbn`, `quantity`, liên kết `categories`, `publishers`, `authors`, `publish_years`, `editions`)
10. `loans` & `loan_details` — Quản lý cho mượn sách (liên kết `users` và mối kết hợp N-N tới `books`)

### Nhóm bảng tài khoản & phân quyền
- `roles` — Vai trò (`thuthu`, `sinhvien`)
- `departments` — Khoa / Đơn vị
- `users` — Tài khoản người dùng (`role_id` → `roles.id`, `department_id` → `departments.id`)

## 2. Hướng dẫn cài đặt và chạy
1. Khởi động **Apache** và **MySQL** trong XAMPP / MAMP / Laragon.
2. Mở **phpMyAdmin**, chọn **Import** và nạp file `database.sql`.
3. Kiểm tra lại thông tin kết nối MySQL trong `config/db.php` (`DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`).
4. Giải nén thư mục `thuvien` vào `htdocs/` (XAMPP) hoặc `www/` (Laragon) và truy cập `http://localhost/thuvien/`.

## 3. Tài khoản dùng thử
- **Thủ thư:** `thuthu` / Mật khẩu: `123456`
- **Sinh viên:** `SV2026001`, `SV2026010`, `110124077` (Ngô Quốc Huy) / Mật khẩu: `123456`

## 4. Thư viện giao diện offline
- Bootstrap 5.3.3 và Bootstrap Icons 1.11.3 đã được tải sẵn trong `asset/bootstrap/` và `asset/bootstrap-icons/` để chạy hoàn toàn không cần Internet.
