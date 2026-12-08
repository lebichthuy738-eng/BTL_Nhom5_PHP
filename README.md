# Hệ thống quản lý bán hàng và tồn kho cửa hàng tạp hóa (Nhóm 5)
Tải về đổi tên thư mục thành "grocery"

PHP 8.x (MVC tự xây) · MySQL/MariaDB (InnoDB) · PDO Prepared Statements · HTML5/CSS3/JavaScript (AJAX) · VietQR · xuất Excel bằng ZipArchive.

## Cài đặt với XAMPP (Windows)
1. Chép thư mục `grocery` vào `C:\xampp\htdocs\`.
2. Bật **Apache** và **MySQL** trong XAMPP Control Panel.
3. Mở `http://localhost/phpmyadmin` → tab **Import** → chọn `database/schema.sql` → Go
   (file tự tạo CSDL `grocery_store`, 11 bảng và dữ liệu mẫu).
4. Nếu MySQL có mật khẩu root, sửa trong `config/config.php`.
5. Truy cập: `http://localhost/grocery/` (tự chuyển tới `public/index.php`).
6. Bật extension `zip` trong `php.ini` (XAMPP thường đã bật) để xuất .xlsx; nếu không có, hệ thống tự xuất CSV UTF-8 BOM.

## Quản lý tồn kho theo lô (FEFO)
- Mỗi dòng phiếu nhập là **một lô**: có hạn sử dụng (`expiry_date`) và số lượng còn lại (`remaining_qty`) trong bảng `purchase_items`.
- **Bán hàng tự trừ lô hết hạn sớm nhất còn dùng được trước** (FEFO). Lô đã hết hạn không bị trừ khi bán, phải hủy riêng.
- **Cảnh báo hết hạn theo từng lô**; có nút sửa HSD của lô và hủy đúng lô đó khỏi kho.
- Hủy / sửa phiếu nhập chỉ được khi lô chưa bị bán (giảm số lượng không quá phần còn lại của lô).
- `products.expiry_date` chỉ là giá trị suy ra (HSD gần nhất của các lô còn hàng), không sửa trực tiếp.
- Tồn đầu kỳ khi tạo sản phẩm được ghi thành 1 phiếu nhập (1 lô). Điều chỉnh **tăng** tồn bằng tay sinh ra "tồn không rõ lô", được trừ sau cùng.
- **Đã có CSDL cũ?** chạy `php database/migrate_batches.php` một lần (thêm cột `remaining_qty` và phân bổ tồn vào các lô). Cài mới bằng `schema.sql` thì không cần.

## Tài khoản mẫu
| Quyền | Tên đăng nhập | Mật khẩu |
|---|---|---|
| Admin | admin | admin123 |
| Nhân viên (cashier) | cashier | cashier123 |

Khôi phục mật khẩu của cả hai: câu trả lời bảo mật `hanoi`, mã PIN `123456`.
**Hãy đổi mật khẩu trước khi dùng thật.**

## Cấu trúc và phân chia theo module
```
public/index.php          Front controller: index.php?r=controller/action
core/                     Database (PDO), Auth, Controller cơ sở, helpers, Xlsx
config/config.php         Cấu hình kết nối CSDL
database/schema.sql       11 bảng + dữ liệu mẫu
app/models | controllers | views
public/assets             css, js (pos.js, purchase.js, app.js)
```
| Module | Người | Model | Controller | View | JS |
|---|---|---|---|---|---|
| A. Xác thực & Tài khoản | Vân | User | Auth, Users | auth/, users/ | – |
| B. Danh mục, NCC, Sản phẩm | Hiền | Category, Supplier, Product | Categories, Suppliers, Products | categories/, suppliers/, products/ | – |
| C. Nhập hàng, Tồn kho, Cảnh báo | Thủy | Purchase, StockMovement, Alert | Purchases, Stock, Alerts | purchases/, stock/, alerts/ | purchase.js |
| D. POS, Hóa đơn, Lịch sử đơn | Phúc | Sale | Pos, Sales | pos/, sales/ | pos.js |
| E. Dashboard, Báo cáo, Cài đặt | Phương | Setting, Report | Dashboard, Reports, Settings | layout/, dashboard/, reports/, settings/ | app.js, style.css |

## Điểm kỹ thuật chính (dùng cho mục 3.2.4)
- **Transaction + khóa dòng** (`SELECT … FOR UPDATE`): bán hàng/nhập hàng trừ-cộng kho an toàn khi nhiều quầy thanh toán cùng lúc (`Sale::checkout`, `Purchase::create`, `StockMovement::apply`).
- **Mọi thay đổi tồn kho đi qua `StockMovement::apply()`** nên luôn có lịch sử (trước/sau/lý do/người thực hiện).
- **Tồn kho không âm**: điều chỉnh làm âm sẽ đặt về 0 và cảnh báo hết hàng.
- **Giá bán và giá vốn lấy lại từ CSDL** khi thanh toán, không tin giá do trình duyệt gửi lên.
- **Giá vốn bình quân gia quyền** khi nhập hàng (tùy chọn).
- **Bảo mật**: mật khẩu/PIN/câu trả lời bảo mật băm Bcrypt, PDO Prepared Statements, CSRF token cho mọi POST, `htmlspecialchars` khi xuất HTML, `session_regenerate_id` khi đăng nhập, phân quyền Admin/Staff ở server.
- **Xóa mềm** sản phẩm (ẩn); không xóa danh mục còn sản phẩm, NCC đã có phiếu nhập, tài khoản đã phát sinh giao dịch.
- **VietQR**: ảnh QR dựng từ API công khai `img.vietqr.io` (cần Internet), số tiền lấy theo hóa đơn.
- **Hóa đơn**: trang in khổ K80 (`sales/invoice`); dùng nút In của trình duyệt để in nhiệt hoặc chọn "Lưu thành PDF".

## Lưu ý trung thực khi viết báo cáo
- Việc "xác thực tài khoản ngân hàng" hiện chỉ kiểm tra định dạng số tài khoản và hiển thị QR xem trước; chưa gọi API tra cứu tên chủ tài khoản.
- Hệ thống hiện chỉ hỗ trợ tiếng Việt và tiền VND (ghi vào mục 3.4.4 như hạn chế/hướng phát triển).
- Hệ thống tự chạy một bộ kiểm thử chức năng (đăng nhập, phân quyền, nhập hàng, bán hàng, trừ kho, xuất Excel, khôi phục mật khẩu); bạn nên tự viết lại test case có người thực hiện cho mục 3.3.
