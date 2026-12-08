-- CSDL: Quản lý bán hàng và tồn kho cửa hàng tạp hóa (11 bảng)
CREATE DATABASE IF NOT EXISTS grocery_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE grocery_store;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS settings, stock_movements, sale_items, sales, purchase_items, purchase_orders, customers, products, suppliers, categories, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','cashier') NOT NULL DEFAULT 'cashier',
  phone VARCHAR(20) NULL, email VARCHAR(100) NULL,
  recovery_pin VARCHAR(255) NULL,
  security_question VARCHAR(255) NULL,
  security_answer VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  contact_person VARCHAR(100) NULL, phone VARCHAR(20) NULL, email VARCHAR(100) NULL,
  address TEXT NULL, notes TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NULL, supplier_id INT NULL,
  barcode VARCHAR(50) NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  unit VARCHAR(20) NOT NULL DEFAULT 'cái',
  cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  sell_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  stock DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  min_stock DECIMAL(10,2) NOT NULL DEFAULT 5.00,
  expiry_date DATE NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_p_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_p_sup FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NULL UNIQUE, email VARCHAR(100) NULL, address TEXT NULL,
  total_spent DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE purchase_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(20) NOT NULL UNIQUE,
  supplier_id INT NULL, user_id INT NULL,
  total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  note TEXT NULL,
  status ENUM('completed','cancelled') NOT NULL DEFAULT 'completed',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_po_sup FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  CONSTRAINT fk_po_usr FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE purchase_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  purchase_id INT NOT NULL, product_id INT NOT NULL,
  quantity DECIMAL(10,2) NOT NULL,
  cost_price DECIMAL(12,2) NOT NULL,
  total DECIMAL(15,2) NOT NULL,
  expiry_date DATE NULL,
  remaining_qty DECIMAL(10,2) NOT NULL DEFAULT 0.00,   -- số lượng còn lại của LÔ này (quản lý theo lô, bán theo FEFO)
  CONSTRAINT fk_pi_po FOREIGN KEY (purchase_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_pi_pr FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_code VARCHAR(20) NOT NULL UNIQUE,
  user_id INT NULL, customer_id INT NULL,
  subtotal DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  payment_method ENUM('cash','transfer') NOT NULL DEFAULT 'cash',
  amount_paid DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  change_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_s_usr FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_s_cus FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE sale_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL, product_id INT NOT NULL,
  quantity DECIMAL(10,2) NOT NULL,
  sell_price DECIMAL(12,2) NOT NULL,
  cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  subtotal DECIMAL(15,2) NOT NULL,
  CONSTRAINT fk_si_s FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  CONSTRAINT fk_si_p FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL, user_id INT NULL,
  type ENUM('in','out','adjustment') NOT NULL,
  quantity DECIMAL(10,2) NOT NULL,
  before_stock DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  after_stock DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  reference_type VARCHAR(20) NULL, reference_id INT NULL,
  note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sm_p FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_sm_u FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(50) NOT NULL UNIQUE,
  setting_value TEXT NULL,
  description VARCHAR(200) NULL
) ENGINE=InnoDB;

-- ===== DỮ LIỆU MẪU =====
-- admin / admin123 ; cashier / cashier123 ; PIN khôi phục: 123456 ; câu trả lời bảo mật: hanoi
INSERT INTO users (name,username,password,role,recovery_pin,security_question,security_answer) VALUES
('Quản trị viên','admin','$2y$10$BTxkenBFtQfPaAzv7vp0YOtLz0vPjOpeMfCI/XGAAiHtuaA3TJEES','admin','$2y$10$Q.J4l.CSZNDz1WGl8.Eo1.WePN9ZLD1.WsPR/8mDXTX9k.Yod1rla','Bạn sinh ra ở thành phố nào?','$2y$10$L.jeYSVtpKaVRBn1LfnkveJHK8d.6kLxgx2sUwd6FEQXWIbJl9NF6'),
('Nhân viên bán hàng','cashier','$2y$10$m1BHOUHxzRlbDoFv4UWvPezCdh.wGRCwRpKyU4KkDNzFQh2JxJG7G','cashier','$2y$10$Q.J4l.CSZNDz1WGl8.Eo1.WePN9ZLD1.WsPR/8mDXTX9k.Yod1rla','Bạn sinh ra ở thành phố nào?','$2y$10$L.jeYSVtpKaVRBn1LfnkveJHK8d.6kLxgx2sUwd6FEQXWIbJl9NF6');

INSERT INTO customers (id,name) VALUES (1,'Khách lẻ');

INSERT INTO categories (name,description) VALUES
('Đồ uống','Nước ngọt, nước suối, bia'),('Mì & Thực phẩm khô','Mì gói, gạo, miến'),
('Gia vị','Muối, đường, nước mắm'),('Đồ dùng gia đình','Bột giặt, nước rửa chén');

INSERT INTO suppliers (name,contact_person,phone) VALUES
('Công ty Phân phối An Phát','Anh Hùng','0901234567'),('Đại lý Minh Tâm','Chị Lan','0912345678');

INSERT INTO products (category_id,supplier_id,barcode,name,unit,cost_price,sell_price,stock,min_stock,expiry_date) VALUES
(1,1,'8934588012044','Nước ngọt Coca-Cola lon 330ml','lon',7000,10000,48,10,DATE_ADD(CURDATE(),INTERVAL 200 DAY)),
(1,1,'8935024140011','Nước suối Aquafina 500ml','chai',3500,5000,60,12,DATE_ADD(CURDATE(),INTERVAL 300 DAY)),
(2,2,'8934563138165','Mì Hảo Hảo tôm chua cay','gói',3200,4500,100,20,DATE_ADD(CURDATE(),INTERVAL 20 DAY)),
(3,2,'8936036020016','Nước mắm Nam Ngư 500ml','chai',28000,36000,4,5,DATE_ADD(CURDATE(),INTERVAL 400 DAY)),
(4,1,'8934868121109','Nước rửa chén Sunlight 750g','chai',22000,29000,15,5,NULL);

-- Tồn đầu kỳ của dữ liệu mẫu được ghi thành 1 phiếu nhập (mỗi sản phẩm = 1 lô) để quản lý theo lô
INSERT INTO purchase_orders (order_code,supplier_id,user_id,total,note)
  SELECT 'PN000001', NULL, 1, SUM(stock*cost_price), 'Tồn đầu kỳ (dữ liệu mẫu)' FROM products;
INSERT INTO purchase_items (purchase_id,product_id,quantity,cost_price,total,expiry_date,remaining_qty)
  SELECT 1, id, stock, cost_price, stock*cost_price, expiry_date, stock FROM products WHERE stock>0;
INSERT INTO stock_movements (product_id,user_id,type,quantity,before_stock,after_stock,reference_type,reference_id,note)
  SELECT id, 1, 'in', stock, 0, stock, 'initial', 1, 'Tồn đầu kỳ' FROM products WHERE stock>0;
-- Lô thứ 2 của Mì Hảo Hảo (HSD xa hơn lô đầu) để minh họa bán theo lô hết hạn sớm trước
INSERT INTO purchase_orders (order_code,supplier_id,user_id,total,note) VALUES ('PN000002',2,1,192000,'Nhập thêm lô mới');
INSERT INTO purchase_items (purchase_id,product_id,quantity,cost_price,total,expiry_date,remaining_qty)
  VALUES (2,3,60,3200,192000,DATE_ADD(CURDATE(),INTERVAL 180 DAY),60);
UPDATE products SET stock=stock+60 WHERE id=3;
INSERT INTO stock_movements (product_id,user_id,type,quantity,before_stock,after_stock,reference_type,reference_id,note)
  VALUES (3,1,'in',60,100,160,'purchase',2,'Nhập hàng PN000002');

INSERT INTO settings (setting_key,setting_value,description) VALUES
('store_name','Tạp hóa Nhóm 5','Tên cửa hàng'),
('store_address','Hà Nội','Địa chỉ cửa hàng'),
('store_phone','0900000000','Số điện thoại cửa hàng'),
('bank_bin','970436','Mã BIN ngân hàng (VD: 970436 = Vietcombank)'),
('bank_account','','Số tài khoản nhận tiền'),
('bank_account_name','','Tên chủ tài khoản'),
('low_stock_threshold','5','Ngưỡng cảnh báo tồn kho mặc định'),
('expiry_warning_days','30','Số ngày cảnh báo sắp hết hạn');
