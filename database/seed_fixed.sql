-- Red Mart demo data for database/schema.sql (MySQL 5.7+/MariaDB).
-- Safe to run once on an existing grocery_store database: no tables are dropped,
-- no existing account/product/order is updated, and a seed marker makes reruns no-ops.
-- Extra demo login: cashier2 / password; cashier3 / password (local testing only).
SET NAMES utf8mb4;

CREATE TEMPORARY TABLE seed_categories (
  name VARCHAR(100) PRIMARY KEY, description TEXT
);
INSERT INTO seed_categories VALUES
('Đồ uống','Nước ngọt, nước suối, trà và cà phê'),
('Bánh kẹo','Bánh quy, snack và kẹo'),
('Thực phẩm khô','Mì, gạo, ngũ cốc và đồ khô'),
('Gia vị','Nước mắm, dầu ăn, muối và gia vị'),
('Hóa mỹ phẩm','Chất tẩy rửa và sản phẩm vệ sinh nhà cửa'),
('Đồ dùng gia đình','Vật dụng tiện ích hằng ngày'),
('Sữa & sản phẩm từ sữa','Sữa hộp, sữa đặc và sản phẩm từ sữa'),
('Đồ hộp & chế biến sẵn','Đồ hộp, xúc xích và thực phẩm tiện lợi'),
('Chăm sóc cá nhân','Sản phẩm vệ sinh và chăm sóc cá nhân'),
('Văn phòng phẩm','Dụng cụ học tập và văn phòng cơ bản');

CREATE TEMPORARY TABLE seed_suppliers (
  name VARCHAR(200) PRIMARY KEY, contact_person VARCHAR(100), phone VARCHAR(20), email VARCHAR(100), address TEXT
);
INSERT INTO seed_suppliers VALUES
('Công ty TNHH Phân phối An Phát','Nguyễn Văn Hùng','0901234567','anphat@example.vn','Cầu Giấy, Hà Nội'),
('Đại lý Minh Tâm','Trần Thị Lan','0912345678','minhtam@example.vn','Đống Đa, Hà Nội'),
('Công ty Thực phẩm Hương Việt','Phạm Quốc Bảo','0987654321','huongviet@example.vn','Long Biên, Hà Nội'),
('Nhà phân phối Đại Đồng','Lê Thu Hà','0908765432','daidong@example.vn','Hai Bà Trưng, Hà Nội'),
('Công ty Hóa phẩm Sạch Việt','Vũ Minh Đức','0934567890','sachviet@example.vn','Thanh Xuân, Hà Nội'),
('Công ty Sữa Việt Thành','Hoàng Ngọc Mai','0977123456','vietthanh@example.vn','Nam Từ Liêm, Hà Nội'),
('Đại lý Bách hóa Thành Công','Đỗ Văn Nam','0968234567','thanhcong@example.vn','Hà Đông, Hà Nội'),
('Công ty Đồ gia dụng Phú Quý','Bùi Thị Hạnh','0945345678','phuquy@example.vn','Gia Lâm, Hà Nội');

-- catalog_no 1-14: thường được bán và nhập bổ sung; 15-18: tồn thấp;
-- 19-20: lô gần hạn; 21-40: hàng tồn bình thường.
CREATE TEMPORARY TABLE seed_catalog (
  catalog_no INT PRIMARY KEY, barcode VARCHAR(50) NOT NULL UNIQUE, name VARCHAR(200) NOT NULL,
  category_name VARCHAR(100) NOT NULL, supplier_name VARCHAR(200) NOT NULL,
  unit VARCHAR(20) NOT NULL, cost DECIMAL(12,2) NOT NULL, price DECIMAL(12,2) NOT NULL,
  min_stock DECIMAL(10,2) NOT NULL, opening_qty DECIMAL(10,2) NOT NULL, expiry_days INT NULL
);
INSERT INTO seed_catalog VALUES
(1,'8937000000001','Nước suối tinh khiết 500ml','Đồ uống','Công ty TNHH Phân phối An Phát','chai',3000,5000,12,80,240),
(2,'8937000000002','Nước ngọt cola lon 330ml','Đồ uống','Công ty TNHH Phân phối An Phát','lon',7500,11000,10,80,180),
(3,'8937000000003','Trà xanh không độ 455ml','Đồ uống','Đại lý Minh Tâm','chai',6500,9000,10,80,150),
(4,'8937000000004','Cà phê sữa lon 185ml','Đồ uống','Đại lý Minh Tâm','lon',8000,12000,8,80,180),
(5,'8937000000005','Nước tăng lực lon 250ml','Đồ uống','Công ty TNHH Phân phối An Phát','lon',7000,10000,8,80,180),
(6,'8937000000006','Nước cam đóng chai 350ml','Đồ uống','Công ty Thực phẩm Hương Việt','chai',8000,12000,8,80,60),
(7,'8937000000007','Bánh quy bơ hộp 150g','Bánh kẹo','Nhà phân phối Đại Đồng','hộp',18000,26000,8,80,180),
(8,'8937000000008','Bánh cracker mặn 140g','Bánh kẹo','Nhà phân phối Đại Đồng','gói',12000,17000,8,80,180),
(9,'8937000000009','Snack khoai tây gói','Bánh kẹo','Đại lý Bách hóa Thành Công','gói',9000,14000,8,80,120),
(10,'8937000000010','Kẹo sữa mềm gói','Bánh kẹo','Đại lý Bách hóa Thành Công','gói',10000,15000,8,80,240),
(11,'8937000000011','Mì ăn liền vị tôm chua cay','Thực phẩm khô','Công ty Thực phẩm Hương Việt','gói',3200,4500,20,100,180),
(12,'8937000000012','Mì ăn liền vị bò hầm','Thực phẩm khô','Công ty Thực phẩm Hương Việt','gói',3300,5000,20,100,180),
(13,'8937000000013','Gạo thơm túi 5kg','Thực phẩm khô','Đại lý Minh Tâm','túi',82000,105000,8,60,NULL),
(14,'8937000000014','Miến dong khô 200g','Thực phẩm khô','Công ty Thực phẩm Hương Việt','gói',18000,26000,8,70,300),
(15,'8937000000015','Nước mắm truyền thống 500ml','Gia vị','Đại lý Minh Tâm','chai',26000,35000,8,4,300),
(16,'8937000000016','Dầu ăn thực vật 1 lít','Gia vị','Công ty Thực phẩm Hương Việt','chai',38000,49000,8,4,300),
(17,'8937000000017','Đường tinh luyện 1kg','Gia vị','Đại lý Bách hóa Thành Công','túi',22000,29000,8,4,365),
(18,'8937000000018','Muối i-ốt 500g','Gia vị','Đại lý Bách hóa Thành Công','gói',5000,8000,8,4,365),
(19,'8937000000019','Sữa tươi tiệt trùng có đường','Sữa & sản phẩm từ sữa','Công ty Sữa Việt Thành','hộp',7500,10000,10,20,8),
(20,'8937000000020','Sữa chua uống','Sữa & sản phẩm từ sữa','Công ty Sữa Việt Thành','chai',5000,7000,10,20,12),
(21,'8937000000021','Sữa đặc có đường lon 380g','Sữa & sản phẩm từ sữa','Công ty Sữa Việt Thành','lon',26000,34000,6,50,365),
(22,'8937000000022','Bột giặt hương hoa túi 800g','Hóa mỹ phẩm','Công ty Hóa phẩm Sạch Việt','túi',32000,42000,6,50,NULL),
(23,'8937000000023','Nước rửa chén chanh 750ml','Hóa mỹ phẩm','Công ty Hóa phẩm Sạch Việt','chai',22000,30000,6,50,NULL),
(24,'8937000000024','Nước lau sàn 1 lít','Hóa mỹ phẩm','Công ty Hóa phẩm Sạch Việt','chai',28000,38000,5,45,NULL),
(25,'8937000000025','Dầu gội thảo mộc gói 6ml','Chăm sóc cá nhân','Công ty Hóa phẩm Sạch Việt','gói',1500,2500,20,100,NULL),
(26,'8937000000026','Kem đánh răng bạc hà','Chăm sóc cá nhân','Công ty Hóa phẩm Sạch Việt','tuýp',22000,30000,5,40,NULL),
(27,'8937000000027','Khăn giấy rút 180 tờ','Đồ dùng gia đình','Công ty Đồ gia dụng Phú Quý','gói',16000,22000,6,50,NULL),
(28,'8937000000028','Túi rác tự hủy cuộn 20 túi','Đồ dùng gia đình','Công ty Đồ gia dụng Phú Quý','cuộn',12000,18000,5,45,NULL),
(29,'8937000000029','Pin AA vỉ 2 viên','Đồ dùng gia đình','Công ty Đồ gia dụng Phú Quý','vỉ',14000,20000,5,40,NULL),
(30,'8937000000030','Màng bọc thực phẩm 30cm','Đồ dùng gia đình','Công ty Đồ gia dụng Phú Quý','cuộn',18000,25000,4,35,NULL),
(31,'8937000000031','Cá hộp sốt cà','Đồ hộp & chế biến sẵn','Công ty Thực phẩm Hương Việt','hộp',18000,25000,5,40,365),
(32,'8937000000032','Xúc xích tiệt trùng 5 cây','Đồ hộp & chế biến sẵn','Công ty Thực phẩm Hương Việt','gói',17000,24000,5,40,120),
(33,'8937000000033','Bánh bao nhân thịt đông lạnh','Đồ hộp & chế biến sẵn','Đại lý Bách hóa Thành Công','gói',25000,35000,4,30,90),
(34,'8937000000034','Bút bi xanh 0.5mm','Văn phòng phẩm','Công ty Đồ gia dụng Phú Quý','cây',3000,5000,10,60,NULL),
(35,'8937000000035','Vở học sinh 96 trang','Văn phòng phẩm','Công ty Đồ gia dụng Phú Quý','quyển',8000,12000,8,60,NULL),
(36,'8937000000036','Nước tương đậm đặc 500ml','Gia vị','Đại lý Minh Tâm','chai',16000,23000,5,40,365),
(37,'8937000000037','Tương ớt chai 250g','Gia vị','Đại lý Bách hóa Thành Công','chai',12000,18000,5,40,300),
(38,'8937000000038','Cà phê hòa tan 3 trong 1','Thực phẩm khô','Công ty TNHH Phân phối An Phát','hộp',42000,55000,5,35,240),
(39,'8937000000039','Ngũ cốc dinh dưỡng túi 500g','Thực phẩm khô','Công ty Thực phẩm Hương Việt','túi',38000,52000,4,30,240),
(40,'8937000000040','Nước xả vải hương dịu nhẹ 800ml','Hóa mỹ phẩm','Công ty Hóa phẩm Sạch Việt','chai',30000,41000,4,35,NULL);

-- Abort the data insert portion if the seed was already installed or a generated
-- product/order code is already occupied by unrelated data.
SET @seed_enabled = IF(
  NOT EXISTS (SELECT 1 FROM purchase_orders WHERE note LIKE 'SEED: Red Mart demo data%')
  AND NOT EXISTS (SELECT 1 FROM seed_catalog c JOIN products p ON p.barcode=c.barcode)
  AND NOT EXISTS (SELECT 1 FROM purchase_orders WHERE order_code BETWEEN 'PN900100' AND 'PN900114')
  AND NOT EXISTS (SELECT 1 FROM sales WHERE sale_code BETWEEN 'HD900001' AND 'HD900030'), 1, 0
);

START TRANSACTION;
INSERT INTO categories (name,description)
SELECT c.name,c.description FROM seed_categories c
WHERE @seed_enabled=1 AND NOT EXISTS (SELECT 1 FROM categories x WHERE x.name=c.name);
INSERT INTO suppliers (name,contact_person,phone,email,address,active)
SELECT s.name,s.contact_person,s.phone,s.email,s.address,1 FROM seed_suppliers s
WHERE @seed_enabled=1 AND NOT EXISTS (SELECT 1 FROM suppliers x WHERE x.name=s.name);

-- Preserve the existing sample admin/cashier; add two cashier test logins if absent.
INSERT INTO users (name,username,password,role,phone,email,active)
SELECT 'Nhân viên ca sáng','cashier2','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.','cashier','0902000002','cashier2@redmart.local',1
WHERE @seed_enabled=1 AND NOT EXISTS (SELECT 1 FROM users WHERE username='cashier2');
INSERT INTO users (name,username,password,role,phone,email,active)
SELECT 'Nhân viên ca chiều','cashier3','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.','cashier','0902000003','cashier3@redmart.local',1
WHERE @seed_enabled=1 AND NOT EXISTS (SELECT 1 FROM users WHERE username='cashier3');
INSERT INTO customers (name) SELECT 'Khách lẻ' WHERE @seed_enabled=1 AND NOT EXISTS (SELECT 1 FROM customers WHERE name='Khách lẻ');

INSERT INTO products (category_id,supplier_id,barcode,name,unit,cost_price,sell_price,stock,min_stock,expiry_date,active)
SELECT c.id,s.id,x.barcode,x.name,x.unit,x.cost,x.price,0,x.min_stock,NULL,1
FROM seed_catalog x JOIN categories c ON c.name=x.category_name JOIN suppliers s ON s.name=x.supplier_name
WHERE @seed_enabled=1 AND NOT EXISTS (SELECT 1 FROM products p WHERE p.barcode=x.barcode);

CREATE TEMPORARY TABLE seed_purchase_headers (
  seq INT PRIMARY KEY, order_code VARCHAR(20) UNIQUE, supplier_name VARCHAR(200), days_ago INT, note VARCHAR(255)
);
INSERT INTO seed_purchase_headers VALUES
(0,'PN900100','Công ty TNHH Phân phối An Phát',70,'SEED: Red Mart demo data - nhập hàng đầu kỳ'),
(1,'PN900101','Đại lý Minh Tâm',62,'SEED: Red Mart demo data - nhập bổ sung'),
(2,'PN900102','Công ty Thực phẩm Hương Việt',58,'SEED: Red Mart demo data - nhập bổ sung'),
(3,'PN900103','Nhà phân phối Đại Đồng',54,'SEED: Red Mart demo data - nhập bổ sung'),
(4,'PN900104','Công ty Hóa phẩm Sạch Việt',50,'SEED: Red Mart demo data - nhập bổ sung'),
(5,'PN900105','Công ty Sữa Việt Thành',46,'SEED: Red Mart demo data - nhập bổ sung'),
(6,'PN900106','Đại lý Bách hóa Thành Công',42,'SEED: Red Mart demo data - nhập bổ sung'),
(7,'PN900107','Công ty Đồ gia dụng Phú Quý',38,'SEED: Red Mart demo data - nhập bổ sung'),
(8,'PN900108','Công ty TNHH Phân phối An Phát',34,'SEED: Red Mart demo data - nhập bổ sung'),
(9,'PN900109','Đại lý Minh Tâm',30,'SEED: Red Mart demo data - nhập bổ sung'),
(10,'PN900110','Công ty Thực phẩm Hương Việt',26,'SEED: Red Mart demo data - nhập bổ sung'),
(11,'PN900111','Nhà phân phối Đại Đồng',22,'SEED: Red Mart demo data - nhập bổ sung'),
(12,'PN900112','Công ty Hóa phẩm Sạch Việt',18,'SEED: Red Mart demo data - nhập bổ sung'),
(13,'PN900113','Công ty Sữa Việt Thành',14,'SEED: Red Mart demo data - nhập bổ sung'),
(14,'PN900114','Đại lý Bách hóa Thành Công',10,'SEED: Red Mart demo data - nhập bổ sung');

CREATE TEMPORARY TABLE seed_purchase_lines (
  order_code VARCHAR(20), barcode VARCHAR(50), quantity DECIMAL(10,2), cost_price DECIMAL(12,2), expiry_date DATE,
  PRIMARY KEY(order_code,barcode)
);
INSERT INTO seed_purchase_lines
SELECT 'PN900100',x.barcode,x.opening_qty,x.cost,
       IF(x.expiry_days IS NULL,NULL,DATE_ADD(CURDATE(),INTERVAL x.expiry_days DAY))
FROM seed_catalog x;
INSERT INTO seed_purchase_lines
SELECT h.order_code,x.barcode,8+MOD(h.seq+x.catalog_no,8),x.cost,
       IF(x.expiry_days IS NULL,NULL,DATE_ADD(CURDATE(),INTERVAL (x.expiry_days+45) DAY))
FROM seed_purchase_headers h JOIN seed_catalog x ON x.catalog_no=MOD(h.seq*3,14)+1 OR x.catalog_no=MOD(h.seq*3+1,14)+1 OR x.catalog_no=MOD(h.seq*3+2,14)+1
WHERE h.seq BETWEEN 1 AND 14;

INSERT INTO purchase_orders (order_code,supplier_id,user_id,total,note,created_at)
SELECT h.order_code,s.id,u.id,SUM(l.quantity*l.cost_price),h.note,
       DATE_SUB(NOW(),INTERVAL h.days_ago DAY)
FROM seed_purchase_headers h JOIN seed_suppliers ss ON ss.name=h.supplier_name
JOIN suppliers s ON s.name=ss.name JOIN users u ON u.username='admin'
JOIN seed_purchase_lines l ON l.order_code=h.order_code
WHERE @seed_enabled=1
GROUP BY h.order_code,s.id,u.id,h.note,h.days_ago;

INSERT INTO purchase_items (purchase_id,product_id,quantity,cost_price,total,expiry_date,remaining_qty)
SELECT o.id,p.id,l.quantity,l.cost_price,l.quantity*l.cost_price,l.expiry_date,l.quantity
FROM seed_purchase_lines l JOIN purchase_orders o ON o.order_code=l.order_code AND o.note LIKE 'SEED: Red Mart demo data%'
JOIN products p ON p.barcode=l.barcode JOIN seed_catalog c ON c.barcode=p.barcode AND c.name=p.name
WHERE @seed_enabled=1;

CREATE TEMPORARY TABLE seed_sale_headers (
  seq INT PRIMARY KEY, sale_code VARCHAR(20) UNIQUE, username VARCHAR(50), days_ago INT, payment_method ENUM('cash','transfer')
);
INSERT INTO seed_sale_headers VALUES
(1,'HD900001','cashier',14,'cash'),(2,'HD900002','cashier2',14,'transfer'),(3,'HD900003','cashier3',13,'cash'),
(4,'HD900004','cashier',13,'transfer'),(5,'HD900005','cashier2',12,'cash'),(6,'HD900006','cashier3',12,'transfer'),
(7,'HD900007','cashier',11,'cash'),(8,'HD900008','cashier2',11,'transfer'),(9,'HD900009','cashier3',10,'cash'),
(10,'HD900010','cashier',10,'transfer'),(11,'HD900011','cashier2',9,'cash'),(12,'HD900012','cashier3',9,'transfer'),
(13,'HD900013','cashier',8,'cash'),(14,'HD900014','cashier2',8,'transfer'),(15,'HD900015','cashier3',7,'cash'),
(16,'HD900016','cashier',7,'transfer'),(17,'HD900017','cashier2',6,'cash'),(18,'HD900018','cashier3',6,'transfer'),
(19,'HD900019','cashier',5,'cash'),(20,'HD900020','cashier2',5,'transfer'),(21,'HD900021','cashier3',4,'cash'),
(22,'HD900022','cashier',4,'transfer'),(23,'HD900023','cashier2',3,'cash'),(24,'HD900024','cashier3',3,'transfer'),
(25,'HD900025','cashier',2,'cash'),(26,'HD900026','cashier2',2,'transfer'),(27,'HD900027','cashier3',1,'cash'),
(28,'HD900028','cashier',1,'transfer'),(29,'HD900029','cashier2',0,'cash'),(30,'HD900030','cashier3',0,'transfer');

CREATE TEMPORARY TABLE seed_sale_lines (
  sale_code VARCHAR(20), barcode VARCHAR(50), quantity DECIMAL(10,2), PRIMARY KEY(sale_code,barcode)
);
INSERT INTO seed_sale_lines
SELECT h.sale_code,c.barcode,1+MOD(h.seq+offsets.n,3)
FROM seed_sale_headers h JOIN (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2) offsets
JOIN seed_catalog c ON c.catalog_no=MOD((h.seq-1)*3+offsets.n,14)+1;

INSERT INTO sales (sale_code,user_id,customer_id,subtotal,discount_amount,total,payment_method,amount_paid,change_amount,note,created_at)
SELECT h.sale_code,u.id,cus.id,SUM(l.quantity*p.sell_price),0,SUM(l.quantity*p.sell_price),h.payment_method,
       SUM(l.quantity*p.sell_price)+IF(h.payment_method='cash',5000,0),IF(h.payment_method='cash',5000,0),
       'SEED: Red Mart demo data',DATE_SUB(NOW(),INTERVAL h.days_ago DAY)
FROM seed_sale_headers h JOIN users u ON u.username=h.username
JOIN customers cus ON cus.name='Khách lẻ'
JOIN seed_sale_lines l ON l.sale_code=h.sale_code JOIN products p ON p.barcode=l.barcode
WHERE @seed_enabled=1
GROUP BY h.sale_code,u.id,cus.id,h.payment_method,h.days_ago;


-- Save the line items for each generated sale.
INSERT INTO sale_items (sale_id,product_id,quantity,sell_price,cost_price,subtotal)
SELECT s.id,p.id,l.quantity,p.sell_price,p.cost_price,l.quantity*p.sell_price
FROM seed_sale_lines l
JOIN sales s ON s.sale_code=l.sale_code AND s.note='SEED: Red Mart demo data'
JOIN products p ON p.barcode=l.barcode
WHERE @seed_enabled=1;

-- Recalculate stock from the generated purchase and sale details.
-- This avoids relying on hard-coded stock values.
UPDATE products p
SET p.stock =
  COALESCE((
    SELECT SUM(pi.quantity)
    FROM purchase_items pi
    JOIN purchase_orders po ON po.id=pi.purchase_id
    WHERE pi.product_id=p.id
      AND po.note LIKE 'SEED: Red Mart demo data%'
  ),0)
  -
  COALESCE((
    SELECT SUM(si.quantity)
    FROM sale_items si
    JOIN sales sa ON sa.id=si.sale_id
    WHERE si.product_id=p.id
      AND sa.note='SEED: Red Mart demo data'
  ),0)
WHERE @seed_enabled=1
  AND EXISTS (
    SELECT 1 FROM seed_catalog c WHERE c.barcode=p.barcode
  );

-- Record each purchase as an inbound stock movement.
-- before_stock/after_stock are calculated from earlier generated movements.
INSERT INTO stock_movements
  (product_id,user_id,type,quantity,before_stock,after_stock,reference_type,reference_id,note,created_at)
SELECT
  pi.product_id,po.user_id,'in',pi.quantity,
  GREATEST(
    COALESCE((
      SELECT SUM(pi2.quantity)
      FROM purchase_items pi2
      JOIN purchase_orders po2 ON po2.id=pi2.purchase_id
      WHERE pi2.product_id=pi.product_id
        AND po2.note LIKE 'SEED: Red Mart demo data%'
        AND (po2.created_at<po.created_at OR (po2.created_at=po.created_at AND po2.id<po.id))
    ),0)
    -
    COALESCE((
      SELECT SUM(si2.quantity)
      FROM sale_items si2
      JOIN sales sa2 ON sa2.id=si2.sale_id
      WHERE si2.product_id=pi.product_id
        AND sa2.note='SEED: Red Mart demo data'
        AND sa2.created_at<po.created_at
    ),0),0
  ) AS before_stock,
  GREATEST(
    COALESCE((
      SELECT SUM(pi2.quantity)
      FROM purchase_items pi2
      JOIN purchase_orders po2 ON po2.id=pi2.purchase_id
      WHERE pi2.product_id=pi.product_id
        AND po2.note LIKE 'SEED: Red Mart demo data%'
        AND (po2.created_at<po.created_at OR (po2.created_at=po.created_at AND po2.id<=po.id))
    ),0)
    -
    COALESCE((
      SELECT SUM(si2.quantity)
      FROM sale_items si2
      JOIN sales sa2 ON sa2.id=si2.sale_id
      WHERE si2.product_id=pi.product_id
        AND sa2.note='SEED: Red Mart demo data'
        AND sa2.created_at<po.created_at
    ),0),0
  ) AS after_stock,
  'purchase',po.id,po.note,po.created_at
FROM purchase_items pi
JOIN purchase_orders po ON po.id=pi.purchase_id
JOIN products p ON p.id=pi.product_id
JOIN seed_catalog c ON c.barcode=p.barcode
WHERE @seed_enabled=1
  AND po.note LIKE 'SEED: Red Mart demo data%';

-- Record each sale as an outbound stock movement.
INSERT INTO stock_movements
  (product_id,user_id,type,quantity,before_stock,after_stock,reference_type,reference_id,note,created_at)
SELECT
  si.product_id,sa.user_id,'out',si.quantity,
  GREATEST(
    COALESCE((
      SELECT SUM(pi2.quantity)
      FROM purchase_items pi2
      JOIN purchase_orders po2 ON po2.id=pi2.purchase_id
      WHERE pi2.product_id=si.product_id
        AND po2.note LIKE 'SEED: Red Mart demo data%'
        AND po2.created_at<=sa.created_at
    ),0)
    -
    COALESCE((
      SELECT SUM(si2.quantity)
      FROM sale_items si2
      JOIN sales sa2 ON sa2.id=si2.sale_id
      WHERE si2.product_id=si.product_id
        AND sa2.note='SEED: Red Mart demo data'
        AND (sa2.created_at<sa.created_at OR (sa2.created_at=sa.created_at AND sa2.id<sa.id))
    ),0),0
  ) AS before_stock,
  GREATEST(
    COALESCE((
      SELECT SUM(pi2.quantity)
      FROM purchase_items pi2
      JOIN purchase_orders po2 ON po2.id=pi2.purchase_id
      WHERE pi2.product_id=si.product_id
        AND po2.note LIKE 'SEED: Red Mart demo data%'
        AND po2.created_at<=sa.created_at
    ),0)
    -
    COALESCE((
      SELECT SUM(si2.quantity)
      FROM sale_items si2
      JOIN sales sa2 ON sa2.id=si2.sale_id
      WHERE si2.product_id=si.product_id
        AND sa2.note='SEED: Red Mart demo data'
        AND (sa2.created_at<sa.created_at OR (sa2.created_at=sa.created_at AND sa2.id<=sa.id))
    ),0),0
  ) AS after_stock,
  'sale',sa.id,sa.note,sa.created_at
FROM sale_items si
JOIN sales sa ON sa.id=si.sale_id
JOIN products p ON p.id=si.product_id
JOIN seed_catalog c ON c.barcode=p.barcode
WHERE @seed_enabled=1
  AND sa.note='SEED: Red Mart demo data';

COMMIT;
