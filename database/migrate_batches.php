<?php
/**
 * NÂNG CẤP CSDL ĐÃ CÓ DỮ LIỆU lên quản lý theo lô (chạy 1 lần):  php database/migrate_batches.php
 *  1. Thêm cột purchase_items.remaining_qty nếu chưa có.
 *  2. Phân bổ tồn kho hiện tại vào các lô, ưu tiên lô nhập MỚI nhất (giả định hàng cũ đã bán trước).
 *  3. Phần tồn không thuộc lô nào được gom vào 1 phiếu "Tồn đầu kỳ (chuyển đổi)".
 *  4. Đồng bộ products.expiry_date theo HSD gần nhất của các lô còn hàng.
 * Nếu bạn chạy schema.sql mới (cài lại từ đầu) thì KHÔNG cần chạy file này.
 */
define('ROOT', dirname(__DIR__));
require ROOT . '/core/Database.php';
require ROOT . '/core/helpers.php';
$pdo = Database::pdo();

$hasCol = (bool) Database::value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_items' AND COLUMN_NAME='remaining_qty'");
if ($hasCol) {
    echo "Đã có cột remaining_qty, không cần chuyển đổi.\n";
    exit;
}

$pdo->exec('ALTER TABLE purchase_items ADD COLUMN remaining_qty DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER expiry_date');
$pdo->beginTransaction();
$opening = null;
$n = 0;
foreach (Database::all('SELECT id, stock, cost_price, expiry_date, supplier_id FROM products') as $p) {
    $left = (float) $p['stock'];
    $lots = Database::all("SELECT i.id, i.quantity FROM purchase_items i JOIN purchase_orders o ON o.id=i.purchase_id
        WHERE i.product_id=? AND o.status='completed' ORDER BY o.created_at DESC, i.id DESC", [$p['id']]);
    foreach ($lots as $lot) {
        $take = max(0, min($left, (float) $lot['quantity']));
        Database::exec('UPDATE purchase_items SET remaining_qty=? WHERE id=?', [$take, $lot['id']]);
        $left -= $take;
    }
    if ($left > 0.0001) {
        // tồn chưa thuộc lô nào -> lô tồn đầu kỳ
        if (!$opening) {
            $opening = Database::insert('INSERT INTO purchase_orders (order_code,total,note) VALUES (?,0,?)',
                [next_code('PN', 'purchase_orders', 'order_code'), 'Tồn đầu kỳ (chuyển đổi sang quản lý theo lô)']);
        }
        Database::insert('INSERT INTO purchase_items (purchase_id,product_id,quantity,cost_price,total,expiry_date,remaining_qty) VALUES (?,?,?,?,?,?,?)',
            [$opening, $p['id'], $left, $p['cost_price'], $left * $p['cost_price'], $p['expiry_date'], $left]);
        $n++;
    }
}
if ($opening) Database::exec('UPDATE purchase_orders SET total=(SELECT COALESCE(SUM(total),0) FROM purchase_items WHERE purchase_id=?) WHERE id=?', [$opening, $opening]);
Database::exec("UPDATE products p SET expiry_date = (SELECT MIN(i.expiry_date) FROM purchase_items i JOIN purchase_orders o ON o.id=i.purchase_id
    WHERE i.product_id=p.id AND o.status='completed' AND i.remaining_qty>0 AND i.expiry_date IS NOT NULL)");
$pdo->commit();
echo "Hoàn tất. Đã tạo lô tồn đầu kỳ cho $n sản phẩm.\n";
