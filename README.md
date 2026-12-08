# Red Mart — Hệ thống quản lý bán hàng và tồn kho

Ứng dụng quản lý cửa hàng viết bằng PHP 8.x theo mô hình MVC tự xây, sử dụng MySQL/MariaDB, PDO, HTML/CSS/JavaScript. Chức năng hiện có gồm quản lý sản phẩm, danh mục, nhà cung cấp, nhập hàng theo lô FEFO, tồn kho, cảnh báo, bán hàng POS, hóa đơn và báo cáo doanh thu.

## Chạy với XAMPP (Windows)
1. Đặt thư mục dự án tại `C:\xampp\htdocs\grocery`.
2. Bật **Apache** và **MySQL** trong XAMPP Control Panel.
3. Import `database/schema.sql` qua phpMyAdmin để tạo cơ sở dữ liệu mẫu.
4. Nếu MySQL có mật khẩu root, cập nhật thông tin trong `config/config.php`.
5. Mở `http://localhost/grocery/`.

## Tài khoản mẫu
| Quyền | Tên đăng nhập | Mật khẩu |
|---|---|---|
| Admin | `admin` | `admin123` |
| Nhân viên | `cashier` | `cashier123` |

Hãy đổi thông tin đăng nhập mẫu trước khi sử dụng thực tế. Để xuất XLSX, cần bật extension `zip` của PHP; hệ thống có thể xuất CSV UTF-8 nếu extension này không khả dụng.
