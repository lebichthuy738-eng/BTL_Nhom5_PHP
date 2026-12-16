# Red Mart — Hệ thống quản lý bán hàng và tồn kho

Ứng dụng quản lý cửa hàng viết bằng PHP 8.x theo mô hình MVC tự xây, sử dụng MySQL/MariaDB, PDO, HTML/CSS/JavaScript. Chức năng hiện có gồm quản lý sản phẩm, danh mục, nhà cung cấp, nhập hàng, tồn kho theo lô (FEFO), bán hàng POS, cảnh báo, báo cáo và quản lý nhân viên.

## Chạy với XAMPP (Windows)
1. Đặt thư mục dự án tại `C:\xampp\htdocs\grocery`.
2. Bật **Apache** và **MySQL** trong XAMPP Control Panel.
3. Import `database/schema.sql` qua phpMyAdmin để tạo cơ sở dữ liệu (chỉ dành cho cài mới; file này khởi tạo các bảng).
4. Với CSDL đã tồn tại, import `database/seed.sql` để thêm dữ liệu mẫu mà không xóa dữ liệu cũ.
5. Nếu MySQL có mật khẩu root, cập nhật thông tin trong `config/config.php`.
6. Mở `http://localhost/grocery/`.

## Bảo mật khi triển khai
- Ứng dụng tắt debug theo mặc định. Chỉ đặt biến môi trường `APP_DEBUG=1` trong môi trường phát triển cục bộ khi cần xem lỗi; không bật trên máy chủ công khai.
- `public/index.php` đặt CSP theo nonce cho từng phản hồi; các script/style inline được cấp nonce, không cần `unsafe-inline`. `public/.htaccess` đặt chống nhúng iframe, `nosniff` và gỡ header `X-Powered-By`. Apache cần bật `mod_headers` và cho phép `.htaccess` bằng `AllowOverride`.
- Cookie session tự bật `Secure` khi request dùng HTTPS. Hãy triển khai qua HTTPS.
- Các thiết lập ẩn phiên bản Apache (`ServerTokens Prod`, `ServerSignature Off`) và nâng cấp XAMPP/PHP lên bản còn được hỗ trợ cần thực hiện ở cấu hình máy chủ, không thể áp dụng an toàn từ mã ứng dụng. Xác minh các CVE được ZAP nêu với đúng bản build trước khi kết luận PHP có lỗ hổng.

## Dữ liệu demo
`database/seed.sql` bổ sung 10 danh mục, 8 nhà cung cấp, 40 sản phẩm, 15 phiếu nhập với các lô hàng, 30 hóa đơn bán hàng và các dòng lịch sử kho tương ứng. Thêm 2 nhân viên demo nếu chưa có: `cashier2` / `password` và `cashier3` / `password` (chỉ dùng cục bộ; hãy đổi trước khi dùng thật). Tài khoản hiện có từ `schema.sql`: Admin `admin` / `admin123`, nhân viên `cashier` / `cashier123`.

Script chỉ thêm dữ liệu, không xóa/truncate bảng và không cập nhật bản ghi hiện có. Nó dùng mã vạch/mã giao dịch riêng cùng dấu nhận diện để tránh chạy trùng; nếu mã demo đã bị một dữ liệu khác sử dụng, phần thêm dữ liệu sẽ bị bỏ qua. Dữ liệu demo có tình huống tồn thấp và lô sắp hết hạn để thử cảnh báo. Báo cáo dùng ngày tương đối so với ngày chạy script.

Để xuất XLSX, cần bật extension `zip` của PHP; hệ thống có thể xuất CSV UTF-8 nếu extension này không có.
