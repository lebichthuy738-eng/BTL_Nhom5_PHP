-- Chạy một lần cho CSDL đã tồn tại để loại bỏ trạng thái ẩn/hiện của danh mục.
ALTER TABLE categories DROP COLUMN active;
