# NHIỆM VỤ: ĐỒNG BỘ UI/UX NÚT BẤM TOÀN BỘ HỆ THỐNG RED MART

## 1. Mục tiêu

Tiến hành rà soát và chuẩn hóa giao diện các nút bấm trên toàn bộ hệ thống Red Mart.

**Trang Danh mục sản phẩm là REFERENCE UI DUY NHẤT (giao diện chuẩn để đối chiếu).**

Các trang hiện đang có phong cách nút bấm chưa đồng nhất, đặc biệt:
- Trang Nhập hàng.
- Trang Tồn kho.
- Trang Cảnh báo.
- Các trang khác có thành phần nút bấm khác với trang Danh mục sản phẩm.

Yêu cầu đưa tất cả về cùng một ngôn ngữ thiết kế với trang Danh mục sản phẩm.

## 2. Nguyên tắc thực hiện

Trước khi chỉnh sửa code:

1. Đọc và phân tích cấu trúc dự án.
2. Xác định chính xác file PHP, CSS, JavaScript chịu trách nhiệm hiển thị nút bấm trên từng trang.
3. Kiểm tra giao diện thực tế của trang Danh mục sản phẩm.
4. Xác định các quy tắc thiết kế đang được sử dụng tại trang mẫu.
5. Đối chiếu với các trang còn lại để tìm ra những điểm chưa đồng nhất.

Không tự suy đoán thiết kế của trang mẫu. Phải dựa trên code và giao diện thực tế hiện có.

## 3. Các thành phần cần đồng bộ

Áp dụng cho TẤT CẢ các nút thao tác trên toàn hệ thống, bao gồm nhưng không giới hạn:

- Thêm mới.
- Sửa.
- Xóa.
- Xem chi tiết.
- Lưu.
- Hủy.
- Xác nhận.
- Xuất Excel.
- Tìm kiếm.
- Các nút thao tác khác đang tồn tại.

Các tiêu chí phải đối chiếu với trang Danh mục sản phẩm:

- Màu chữ.
- Màu nền.
- Đường viền.
- Kích thước.
- Chiều cao và chiều rộng.
- Khoảng cách giữa các nút.
- Padding.
- Border radius.
- Font chữ, cỡ chữ và độ đậm.
- Vị trí icon.
- Kích thước icon.
- Khoảng cách giữa icon và chữ.
- Hiệu ứng hover.
- Hiệu ứng active/focus.
- Trạng thái disabled nếu có.

## 4. Quy định về icon

ĐẶC BIỆT LƯU Ý: KHÔNG XÓA TOÀN BỘ ICON.

- Trang Danh mục sản phẩm là mẫu tham chiếu.
- Nút có icon ở trang mẫu thì giữ cách thể hiện icon tương ứng.
- Không tự ý thêm icon vào những nút không có icon ở trang mẫu khi chức năng tương ứng.
- Không tự ý xóa icon đang được sử dụng nếu trang mẫu có cách thể hiện tương ứng.
- Đồng bộ kích thước, màu sắc, vị trí và khoảng cách icon theo trang mẫu.
- Không làm thay đổi chức năng của icon.

## 5. Phạm vi chỉnh sửa

Chỉ được chỉnh sửa các thành phần liên quan trực tiếp đến giao diện nút bấm.

ĐƯỢC PHÉP:
- Chỉnh sửa CSS của nút.
- Điều chỉnh class CSS của nút khi thực sự cần thiết.
- Điều chỉnh cấu trúc HTML/PHP tối thiểu để nút hiển thị đồng nhất.
- Điều chỉnh CSS hover, active và focus.
- Tái sử dụng class hoặc component nút chung nếu phù hợp với kiến trúc hiện tại.

KHÔNG ĐƯỢC PHÉP:
- Thay đổi nghiệp vụ.
- Thay đổi chức năng xử lý của nút.
- Thay đổi URL hoặc route.
- Thay đổi phương thức GET/POST.
- Thay đổi tên biến, tên hàm xử lý nghiệp vụ nếu không thực sự cần thiết.
- Thay đổi truy vấn SQL hoặc cấu trúc database.
- Thay đổi quyền truy cập và phân quyền.
- Thay đổi bố cục tổng thể của từng trang.
- Thay đổi bảng dữ liệu, bộ lọc, tìm kiếm hoặc phân trang.
- Thay đổi nội dung và dữ liệu hiển thị.
- Xóa hoặc thêm chức năng mới.

**Nguyên tắc quan trọng: Chỉ thay đổi cách nút bấm được hiển thị, không thay đổi cách nút bấm hoạt động.**

## 6. Yêu cầu riêng đối với từng trang

Ưu tiên rà soát:

1. Trang Nhập hàng.
2. Trang Tồn kho.
3. Trang Cảnh báo.
4. Các trang còn lại trong hệ thống.

Không chỉ sửa ba trang kể trên rồi bỏ qua những trang khác. Phải rà soát toàn bộ dự án để đảm bảo không còn trang nào sử dụng phong cách nút bấm lệch khỏi trang chuẩn.

## 7. Kiểm tra sau khi chỉnh sửa

Sau khi hoàn thành:

- Kiểm tra từng trang đã được chỉnh sửa.
- Đối chiếu trực tiếp nút bấm với trang Danh mục sản phẩm.
- Kiểm tra icon không bị mất hoặc sai vị trí.
- Kiểm tra các trạng thái hover, active, focus.
- Kiểm tra các nút vẫn thực hiện đúng chức năng ban đầu.
- Kiểm tra không phát sinh lỗi JavaScript, PHP hoặc CSS.
- Đảm bảo giao diện không bị vỡ trên màn hình desktop/laptop.

## 8. Báo cáo kết quả

Sau khi hoàn thành, cung cấp báo cáo gồm:

1. Danh sách các trang đã rà soát.
2. Danh sách file đã chỉnh sửa.
3. Những điểm UI nút bấm đã được chuẩn hóa.
4. Những trang đã đồng bộ thành công.
5. Những phần chưa thể đồng bộ và lý do.
6. Xác nhận các chức năng nghiệp vụ ban đầu vẫn được giữ nguyên.

## 9. Yêu cầu quan trọng nhất

- Trang Danh mục sản phẩm là chuẩn thiết kế, không phải các trang khác.
- Không tự tạo ra một phong cách nút bấm mới.
- Không xóa icon một cách máy móc.
- Không thay đổi bố cục và nghiệp vụ.
- Không chỉnh sửa những thành phần nằm ngoài phạm vi yêu cầu.

**KẾT QUẢ MONG MUỐN:** Tất cả nút bấm trên hệ thống Red Mart có cùng một ngôn ngữ thiết kế với trang Danh mục sản phẩm, tạo cảm giác đồng nhất, chuyên nghiệp và nhất quán.
