# Nền tảng Cộng đồng Thành tích Tranh biện

## Tổng quan

Đây là bản nâng cấp từ hệ thống 1 người dùng ban đầu thành nền tảng **đa người dùng (multi-tenant)**.

### Tính năng chính

* Ai cũng có thể đăng ký tài khoản → chờ **ADMIN duyệt**.
* Sau khi được duyệt, người dùng tự chọn `namepath` (ví dụ: `nguyenvana`).
* Trang thành tích công khai của người dùng nằm tại:

```text
yourdomain.com/nguyenvana
```

* Bất kỳ ai cũng có thể xem trang thành tích công khai.
* Chỉ chủ tài khoản đã đăng nhập mới có thể sửa thành tích/hồ sơ của chính mình.
* Admin có thể:

  * Duyệt tài khoản.
  * Từ chối tài khoản.
  * Khóa/mở khóa tài khoản.
  * Sửa thông tin người dùng.
  * Đổi `namepath` cho người dùng.
  * Xóa tài khoản.
  * Xem nhật ký thao tác.
  * Xem thống kê tổng quan.
* Trang chủ `/` hiển thị danh bạ tất cả thành viên đã được duyệt và đã đặt `namepath`.
* Có ô tìm kiếm thành viên.
* Admin có thể đăng thông báo cộng đồng hiển thị công khai trên trang chủ.
* Admin có thể gửi tin nhắn:

  * Cho một người dùng cụ thể.
  * Broadcast cho toàn bộ người dùng đã duyệt.
* Người dùng có **Hòm thư** trong Dashboard và badge thông báo tin nhắn chưa đọc.

---

# Giao diện

Giao diện được thiết kế riêng cho cộng đồng tranh biện thay vì sử dụng theme mặc định.

### Phong cách

**Ink & Paper**

* Màu chủ đạo: mực đen-xanh trên nền giấy kem nhạt.
* Không sử dụng phong cách gradient tím-xanh thông thường.

### Font chữ

Hệ thống sử dụng 3 font:

* **Newsreader** — serif, dùng cho tiêu đề lớn.
* **Space Grotesk** — giao diện và nút bấm.
* **IBM Plex Mono** — số liệu, `namepath`, tab-link.

Các font được tải thông qua **Google Fonts CDN**, do đó máy chủ cần cho phép kết nối Internet ra ngoài.

### Minh họa

Trang chủ có hình minh họa mô phỏng một **flow sheet** — cách debater ghi chú và sắp xếp lập luận theo cột trong vòng đấu.

---

# Tính năng bổ sung

Ngoài các yêu cầu ban đầu, hệ thống có thêm:

### Rate limiting

Chặn spam đăng ký và dò mật khẩu dựa trên địa chỉ IP.

### Danh sách namepath bị cấm

Một số route hệ thống được đặt trước, ví dụ:

```text
admin
api
login
```

Nhằm tránh xung đột với URL hệ thống.

### Nhật ký hành động Admin

Bảng `admin_actions_log` lưu lại:

* Ai thực hiện thao tác.
* Thao tác gì.
* Đối tượng nào bị tác động.
* Thời gian thực hiện.

Giúp hệ thống có thể truy vết các hoạt động quản trị.

### Hồ sơ cá nhân

Người dùng có thể thêm:

* Ảnh đại diện bằng URL.
* Tiểu sử ngắn.
* Link Facebook.
* Link Instagram.

### Đổi mật khẩu

Người dùng có thể tự đổi mật khẩu trong Dashboard.

### Bảo vệ tài khoản Admin

Admin:

* Không thể tự xóa tài khoản của mình.
* Không thể khóa Admin khác.
* Không thể xóa Admin khác.
* Không thể tự hạ quyền của chính mình.

Nhằm tránh trường hợp vô tình khóa hoặc phá hệ thống quản trị.

### Kiểm tra quyền sở hữu

Mọi thao tác sửa/xóa thành tích đều được kiểm tra quyền sở hữu ở **server**.

Không chỉ dựa vào việc ẩn nút trên giao diện.

---

# Cấu trúc thư mục

```text
/
├── index.html
├── register.html
├── login.html
├── dashboard.php
├── profile.php
├── admin.php
├── api.php
├── config.php
├── schema.sql
├── upgrade-notifications.sql
├── .htaccess
├── style.css
└── assets/
    └── app.js
```

### Mô tả các file

| File                        | Chức năng                           |
| --------------------------- | ----------------------------------- |
| `index.html`                | Trang chủ + danh bạ cộng đồng       |
| `register.html`             | Đăng ký tài khoản                   |
| `login.html`                | Đăng nhập                           |
| `dashboard.php`             | Bảng điều khiển người dùng          |
| `profile.php`               | Trang thành tích công khai          |
| `admin.php`                 | Bảng điều khiển Admin               |
| `api.php`                   | API xử lý nghiệp vụ                 |
| `config.php`                | Kết nối database + hàm bảo mật      |
| `schema.sql`                | Cấu trúc database + Admin mặc định  |
| `upgrade-notifications.sql` | Cập nhật database cho phiên bản cũ  |
| `.htaccess`                 | Rewrite `/namepath` → `profile.php` |
| `style.css`                 | CSS giao diện                       |
| `assets/app.js`             | JavaScript dùng chung               |

---

# Cài đặt

## 1. Cài đặt môi trường

Hệ thống yêu cầu:

* PHP 8+
* MySQL/MariaDB 5.7+
* Apache
* `pdo_mysql`
* `mbstring` (khuyến nghị)
* Apache `mod_rewrite`
* `AllowOverride All`

### Nếu sử dụng XAMPP

Copy toàn bộ project vào:

```text
C:\xampp\htdocs\debate-community\
```

Sau đó mở XAMPP và bật:

```text
Apache
MySQL
```

Truy cập:

```text
http://localhost/debate-community/
```

---

# 2. Tạo Database

Mở **phpMyAdmin** và tạo database mới.

Ví dụ:

```text
saitoken
```

Khuyến nghị sử dụng collation:

```text
utf8mb4_unicode_ci
```

Sau đó import toàn bộ file:

```text
schema.sql
```

## Tài khoản Admin mặc định

Sau khi import `schema.sql`, hệ thống sẽ tạo tài khoản Admin mặc định:

```text
Username: admin
Password: admin123
```

> **QUAN TRỌNG:** Hãy đổi mật khẩu Admin ngay sau lần đăng nhập đầu tiên.

---

## Lưu ý khi import bằng MySQL CLI

Nếu sử dụng command line thay vì phpMyAdmin, cần chỉ định charset `utf8mb4` để tránh lỗi tiếng Việt:

```bash
mysql --default-character-set=utf8mb4 -u user -p ten_database < schema.sql
```

phpMyAdmin thường tự xử lý charset nên thông thường không gặp vấn đề này.

---

# 3. Nếu đang nâng cấp phiên bản cũ

Nếu bạn đã cài đặt phiên bản trước đó và database đã tồn tại:

**Không import lại `schema.sql`.**

Thay vào đó chỉ import:

```text
upgrade-notifications.sql
```

File này bổ sung các bảng mới cho:

* Thông báo.
* Hòm thư.

Dữ liệu cũ sẽ được giữ nguyên.

---

# 4. Cấu hình Database

Mở file:

```text
config.php
```

Tìm phần cấu hình:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ten_database_cua_ban');
define('DB_USER', 'user_mysql');
define('DB_PASS', 'mat_khau_mysql');
```

Thay bằng thông tin database thực tế của bạn.

Ví dụ:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'saitoken');
define('DB_USER', 'root');
define('DB_PASS', '');
```

---

# 5. Đổi mật khẩu Admin

Sau khi cài đặt xong, truy cập:

```text
/login.html
```

Đăng nhập bằng:

```text
Username: admin
Password: admin123
```

Sau đó:

1. Vào Dashboard.
2. Mở tab **Bảo mật**.
3. Đổi mật khẩu Admin.

Admin cũng có thể tự đặt `namepath` nếu muốn có trang thành tích công khai riêng.

Việc đặt `namepath` cho Admin **không bắt buộc** để sử dụng chức năng quản trị.

---

# 6. Kiểm tra `.htaccess`

Sau khi có một tài khoản được Admin duyệt và tài khoản đó đã đặt `namepath`, truy cập:

```text
http://yourdomain.com/namepath
```

Ví dụ:

```text
http://yourdomain.com/nguyenvana
```

Nếu trang hồ sơ công khai xuất hiện bình thường thì URL rewrite đã hoạt động.

## Nếu gặp lỗi 404 hoặc 500

Kiểm tra:

### Apache mod_rewrite

Trên Linux:

```bash
a2enmod rewrite
```

Sau đó:

```bash
service apache2 restart
```

### AllowOverride

VirtualHost của Apache cần cho phép:

```apache
AllowOverride All
```

---

# 7. Bảo mật sau khi triển khai

Sau khi triển khai production, nên thực hiện các bước sau.

## Xóa hoặc di chuyển file SQL

Sau khi import database, nên xóa hoặc chuyển:

```text
schema.sql
upgrade-notifications.sql
```

ra ngoài thư mục web.

`.htaccess` đã chặn truy cập trực tiếp tới một số file `.sql` và `.log`, nhưng vẫn nên di chuyển chúng để an toàn hơn.

---

## Bật HTTPS

Sử dụng Let's Encrypt hoặc chứng chỉ SSL tương đương.

Khi đã bật HTTPS, nên bật cookie `Secure` trong `config.php`.

Ví dụ:

```php
session_set_cookie_params([
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);
```

---

## Backup Database

Nên sao lưu database định kỳ để tránh mất dữ liệu.

Ví dụ:

```text
Database
    ↓
Backup hàng ngày
    ↓
Lưu trữ an toàn
```

---

# Vận hành hàng ngày — Admin

Truy cập:

```text
/admin.php
```

## Tab "Chờ duyệt"

Dùng để:

* Xem tài khoản mới đăng ký.
* Duyệt tài khoản.
* Từ chối tài khoản.

---

## Tab "Tất cả người dùng"

Admin có thể:

* Tìm kiếm người dùng.
* Khóa tài khoản.
* Mở khóa tài khoản.
* Sửa thông tin.
* Đổi `namepath`.
* Xóa tài khoản.

---

## Tab "Thông báo trang chủ"

Admin có thể:

* Đăng thông báo cộng đồng.
* Xóa thông báo.

Thông báo sẽ hiển thị công khai trên trang chủ và không yêu cầu đăng nhập để xem.

---

## Tab "Hòm thư người dùng"

Admin có thể gửi:

### Tin nhắn riêng

Chọn một người dùng cụ thể.

### Broadcast

Chọn:

```text
Tất cả người dùng đã duyệt
```

Người nhận sẽ thấy:

* Badge đỏ báo tin chưa đọc.
* Tin nhắn trong tab **Hòm thư** của Dashboard.

---

## Tab "Nhật ký"

Admin có thể xem lịch sử các thao tác quản trị, bao gồm:

* Duyệt tài khoản.
* Từ chối tài khoản.
* Khóa/mở khóa.
* Sửa thông tin.
* Xóa tài khoản.
* Gửi thông báo.
* Gửi hòm thư.

---

# Luồng hoạt động của hệ thống

```text
Người dùng
    │
    ▼
Đăng ký tài khoản
    │
    ▼
Chờ Admin duyệt
    │
    ├──────────────► Từ chối
    │
    ▼
Được duyệt
    │
    ▼
Chọn namepath
    │
    ▼
yourdomain.com/namepath
    │
    ├──► Người khác: Chỉ xem
    │
    └──► Chủ tài khoản: Xem + chỉnh sửa
```

---

# Quyền hạn

| Chức năng               | Khách | User | Admin |
| ----------------------- | :---: | :--: | :---: |
| Xem trang chủ           |   ✓   |   ✓  |   ✓   |
| Xem hồ sơ công khai     |   ✓   |   ✓  |   ✓   |
| Đăng ký                 |   ✓   |   ✓  |   ✓   |
| Sửa hồ sơ của mình      |   ✗   |   ✓  |   ✓   |
| Sửa thành tích của mình |   ✗   |   ✓  |   ✓   |
| Đổi mật khẩu            |   ✗   |   ✓  |   ✓   |
| Xem hòm thư             |   ✗   |   ✓  |   ✓   |
| Duyệt tài khoản         |   ✗   |   ✗  |   ✓   |
| Khóa tài khoản          |   ✗   |   ✗  |   ✓   |
| Xóa tài khoản           |   ✗   |   ✗  |   ✓   |
| Đăng thông báo          |   ✗   |   ✗  |   ✓   |
| Gửi broadcast           |   ✗   |   ✗  |   ✓   |
| Xem nhật ký             |   ✗   |   ✗  |   ✓   |

---

# Gợi ý phát triển thêm

Các tính năng có thể bổ sung trong tương lai:

* [ ] Gửi email khi tài khoản được duyệt.
* [ ] Gửi email khi tài khoản bị từ chối.
* [ ] Cấu hình SMTP.
* [ ] Upload ảnh đại diện trực tiếp.
* [ ] Xuất thành tích thành ảnh.
* [ ] Xuất CV thành PDF.
* [ ] Trang thống kê cộng đồng.
* [ ] Bảng xếp hạng theo số lượng thành tích.
* [ ] Thống kê thành tích theo trường/lớp/giải đấu.
* [ ] Hệ thống huy hiệu thành tích.

---

# Lưu ý

Đây là hệ thống quản lý tài khoản và dữ liệu thành tích. Khi triển khai thực tế, cần đặc biệt chú ý:

* Không sử dụng mật khẩu Admin mặc định.
* Luôn bật HTTPS.
* Không để lộ file cấu hình.
* Backup database định kỳ.
* Kiểm tra quyền sở hữu dữ liệu ở phía server.
* Không commit mật khẩu, API key hoặc thông tin database lên GitHub.

---

# License


```C
CT
```
