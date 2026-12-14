-- Chạy một lần cho CSDL đã tồn tại sau khi import database/schema.sql.
-- Bổ sung trạng thái ẩn/hiện cho danh mục sản phẩm (1: Hoạt động, 0: Đã ẩn).
ALTER TABLE categories ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER description;
