-- Chạy một lần cho CSDL đã tồn tại sau khi import database/schema.sql.
ALTER TABLE users ADD COLUMN avatar_path VARCHAR(255) NULL AFTER active;
