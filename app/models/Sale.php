<?php
/** MODULE D - Hóa đơn bán hàng. */
class Sale
{
    /**
     * Thanh toán: toàn bộ chạy trong 1 transaction (hóa đơn + chi tiết + trừ kho + lịch sử kho).
     * Giá bán và giá vốn luôn lấy lại từ CSDL, không tin dữ liệu giá từ trình duyệt.
     * @param array $cart [['id'=>int,'qty'=>float], ...]
     * @return int id hóa đơn
     */
    public static function checkout(array $cart, string $method, float $paid, float $discount = 0): int
    {
        if (!$cart) throw new DomainException('Giỏ hàng trống');
        if (!in_array($method, ['cash', 'transfer'], true)) throw new DomainException('Phương thức thanh toán không hợp lệ');

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $lines = []; $subtotal = 0;
            foreach ($cart as $c) {
                $qty = (float) $c['qty'];
                if ($qty <= 0) throw new DomainException('Số lượng không hợp lệ');
                $p = Database::one('SELECT id,name,sell_price,cost_price,stock,active FROM products WHERE id=? FOR UPDATE', [(int) $c['id']]);
                if (!$p || !$p['active']) throw new DomainException('Sản phẩm không còn được phép bán');
                if ((float) $p['stock'] < $qty) throw new DomainException("Không đủ tồn kho: {$p['name']} (còn " . qty($p['stock']) . ')');
                $sub = $qty * (float) $p['sell_price'];
                $subtotal += $sub;
                $lines[] = ['p' => $p, 'qty' => $qty, 'sub' => $sub];
            }
            $discount = max(0, min($discount, $subtotal));
            $total = $subtotal - $discount;
            if ($method === 'transfer') $paid = $total;
            if ($method === 'cash' && $paid < $total) throw new DomainException('Số tiền khách đưa chưa đủ');
            $change = $method === 'cash' ? $paid - $total : 0;

            $code = next_code('HD', 'sales', 'sale_code');
            $sid = Database::insert(
                'INSERT INTO sales (sale_code,user_id,customer_id,subtotal,discount_amount,total,payment_method,amount_paid,change_amount)
                 VALUES (?,?,1,?,?,?,?,?,?)', [$code, Auth::id(), $subtotal, $discount, $total, $method, $paid, $change]);

            foreach ($lines as $l) {
                Database::insert('INSERT INTO sale_items (sale_id,product_id,quantity,sell_price,cost_price,subtotal) VALUES (?,?,?,?,?,?)',
                    [$sid, $l['p']['id'], $l['qty'], $l['p']['sell_price'], $l['p']['cost_price'], $l['sub']]);
                StockMovement::apply((int) $l['p']['id'], 'out', $l['qty'], 'sale', $sid, "Bán hàng $code");
            }
            Database::exec('UPDATE customers SET total_spent = total_spent + ? WHERE id=1', [$total]);
            $pdo->commit();
            return $sid;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT s.*, u.name AS user_name, c.name AS customer_name FROM sales s
            LEFT JOIN users u ON u.id=s.user_id LEFT JOIN customers c ON c.id=s.customer_id WHERE s.id=?', [$id]);
    }

    public static function items(int $id): array
    {
        return Database::all('SELECT i.*, p.name, p.unit FROM sale_items i JOIN products p ON p.id=i.product_id WHERE i.sale_id=?', [$id]);
    }

    /** Lịch sử đơn dùng chung cho Admin và nhân viên; có thể lọc theo userId nếu cần. */
    public static function listing(?int $userId, string $from, string $to, string $q = '', string $method = ''): array
    {
        $sql = 'SELECT s.*, u.name AS user_name FROM sales s LEFT JOIN users u ON u.id=s.user_id WHERE DATE(s.created_at) BETWEEN ? AND ?';
        $p = [$from, $to];
        if ($userId) { $sql .= ' AND s.user_id=?'; $p[] = $userId; }
        if ($q !== '') { $sql .= ' AND s.sale_code LIKE ?'; $p[] = "%$q%"; }
        if ($method !== '' && in_array($method, ['cash', 'transfer'], true)) { $sql .= ' AND s.payment_method=?'; $p[] = $method; }
        return Database::all($sql . ' ORDER BY s.id DESC LIMIT 500', $p);
    }

    /** Lịch sử hóa đơn, dùng chung cho màn hình bán hàng và báo cáo. */
    public static function history(?int $userId, string $from, string $to, string $q = ''): array
    {
        return self::listing($userId, $from, $to, $q);
    }
}
