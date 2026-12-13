<?php
/** MODULE D - Hóa đơn bán hàng. */
class Sale
{
    public static function hasVietQrConfig(): bool
    {
        return trim(Setting::get('bank_bin')) !== '' && trim(Setting::get('bank_account')) !== '';
    }

    /** Tồn tăng tay không thuộc lô vẫn bán được, tồn hết hạn phải giữ lại để hủy. */
    public static function posProducts(): array
    {
        $expired = Database::all("SELECT i.product_id, SUM(i.remaining_qty) AS qty
            FROM purchase_items i JOIN purchase_orders o ON o.id=i.purchase_id
            WHERE o.status='completed' AND i.remaining_qty>0 AND i.expiry_date<CURDATE()
            GROUP BY i.product_id");
        $byId = array_column($expired, 'qty', 'product_id');
        $products = Product::sellable();
        foreach ($products as &$p) {
            $p['stock'] = max(0, round($p['stock'] - ($byId[$p['id']] ?? 0), 2));
            $p['sell_price'] = (float) $p['sell_price'];
        }
        return $products;
    }

    /** Khóa lô theo thứ tự FEFO của kho. Phần dư chỉ được lấy từ tồn không rõ lô. */
    private static function allocate(array $product, float $qty, string $today): void
    {
        $lots = Batch::open((int) $product['id'], true);
        $available = (float) $product['stock'];
        foreach ($lots as $key => $lot) {
            if ($lot['expiry_date'] !== null && $lot['expiry_date'] < $today) {
                $available -= $lot['remaining_qty'];
                unset($lots[$key]);
            }
        }
        if ($qty > round($available, 2)) {
            throw new DomainException("Không đủ tồn kho còn hạn: {$product['name']} (còn " . qty(max(0, $available)) . ')');
        }
        foreach ($lots as $lot) {
            if ($qty <= 0) break;
            $take = min($qty, (float) $lot['remaining_qty']);
            Database::exec('UPDATE purchase_items SET remaining_qty=remaining_qty-? WHERE id=?', [$take, $lot['id']]);
            $qty = round($qty - $take, 2);
        }
        Batch::syncExpiry((int) $product['id']);
    }

    /**
     * Thanh toán: toàn bộ chạy trong 1 transaction (hóa đơn + chi tiết + trừ kho + lịch sử kho).
     * Giá bán và giá vốn luôn lấy lại từ CSDL, không tin dữ liệu giá từ trình duyệt.
     * @param array $cart [['id'=>int,'qty'=>float], ...]
     * @return int id hóa đơn
     */
    public static function checkout(array $cart, string $method, float $paid, float $discount = 0, ?float $expectedTotal = null): int
    {
        if (!$cart) throw new DomainException('Giỏ hàng trống');
        if (!in_array($method, ['cash', 'transfer'], true)) throw new DomainException('Phương thức thanh toán không hợp lệ');
        if ($method === 'transfer' && !self::hasVietQrConfig()) {
            throw new DomainException('Chưa cấu hình VietQR. Vui lòng nhờ Admin thiết lập tại Cài đặt.');
        }

        $quantities = [];
        foreach ($cart as $item) {
            $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            $raw = $item['qty'] ?? null;
            if (!$id || $id < 1 || !is_numeric($raw) || $raw <= 0 || $raw > 99999999.99 || round((float) $raw, 2) !== (float) $raw) {
                throw new DomainException('Sản phẩm hoặc số lượng không hợp lệ');
            }
            $quantities[$id] = round(($quantities[$id] ?? 0) + $raw, 2);
        }
        ksort($quantities); // Các quầy khóa sản phẩm theo cùng thứ tự.
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $lines = []; $subtotal = 0;
            $today = Database::value('SELECT CURDATE()');
            foreach ($quantities as $id => $qty) {
                $p = Database::one('SELECT id,name,sell_price,cost_price,stock,active FROM products WHERE id=? FOR UPDATE', [$id]);
                if (!$p || !$p['active']) throw new DomainException('Sản phẩm không còn được phép bán');
                self::allocate($p, $qty, $today);
                $sub = round($qty * (float) $p['sell_price'], 2);
                $subtotal += $sub;
                $lines[] = ['p' => $p, 'qty' => $qty, 'sub' => $sub];
            }
            $discount = max(0, min($discount, $subtotal));
            $total = round($subtotal - $discount, 2);
            if ($expectedTotal !== null && round($expectedTotal, 2) !== $total) {
                throw new DomainException('Giá đã thay đổi. Tải lại POS và kiểm tra số tiền trước khi xác nhận.');
            }
            if ($method === 'transfer') $paid = $total;
            if ($method === 'cash' && $paid < $total) throw new DomainException('Số tiền khách đưa chưa đủ');
            $change = $method === 'cash' ? $paid - $total : 0;

            // Các quầy cùng cập nhật khách lẻ. Khóa trước khi cấp mã để tránh trùng mã.
            Database::one('SELECT id FROM customers WHERE id=1 FOR UPDATE');
            $code = next_code('HD', 'sales', 'sale_code');
            $sid = Database::insert(
                'INSERT INTO sales (sale_code,user_id,customer_id,subtotal,discount_amount,total,payment_method,amount_paid,change_amount)
                 VALUES (?,?,1,?,?,?,?,?,?)', [$code, Auth::id(), $subtotal, $discount, $total, $method, $paid, $change]);

            foreach ($lines as $l) {
                Database::insert('INSERT INTO sale_items (sale_id,product_id,quantity,sell_price,cost_price,subtotal) VALUES (?,?,?,?,?,?)',
                    [$sid, $l['p']['id'], $l['qty'], $l['p']['sell_price'], $l['p']['cost_price'], $l['sub']]);
                StockMovement::apply((int) $l['p']['id'], 'out', $l['qty'], 'sale', $sid, "Bán hàng $code", false); // Đã phân bổ lô ở trên.
            }
            Database::exec('UPDATE customers SET total_spent = total_spent + ? WHERE id=1', [$total]);
            $pdo->commit();
            return $sid;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    private static function posConditions(?int $userId, string $from, string $to, string $q, string $method): array
    {
        $sql = ' FROM sales s LEFT JOIN users u ON u.id=s.user_id WHERE s.created_at >= ? AND s.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
        $p = [$from, $to];
        if ($userId) { $sql .= ' AND s.user_id=?'; $p[] = $userId; }
        if ($q !== '') { $sql .= ' AND s.sale_code LIKE ?'; $p[] = "%$q%"; }
        if (in_array($method, ['cash', 'transfer'], true)) { $sql .= ' AND s.payment_method=?'; $p[] = $method; }
        return [$sql, $p];
    }

    public static function posTotals(?int $userId, string $from, string $to, string $q, string $method): array
    {
        [$sql, $params] = self::posConditions($userId, $from, $to, $q, $method);
        return Database::one('SELECT COUNT(*) AS orders, COALESCE(SUM(s.total),0) AS amount' . $sql, $params);
    }

    /** Không giới hạn số dòng khi xuất file và lập báo cáo. */
    public static function posRows(?int $userId, string $from, string $to, string $q = '', string $method = '', int $limit = 0, int $offset = 0): array
    {
        [$sql, $params] = self::posConditions($userId, $from, $to, $q, $method);
        $sql = 'SELECT s.*, u.name AS user_name' . $sql . ' ORDER BY s.id DESC';
        if ($limit > 0) $sql .= ' LIMIT ' . $limit . ' OFFSET ' . max(0, $offset);
        return Database::all($sql, $params);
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

    /** Giữ giao diện truy vấn cũ cho các module gọi trực tiếp. */
    public static function listing(?int $userId, string $from, string $to, string $q = '', string $method = ''): array
    {
        return self::posRows($userId, $from, $to, $q, $method);
    }

    /** Lịch sử hóa đơn, dùng chung cho màn hình bán hàng và báo cáo. */
    public static function history(?int $userId, string $from, string $to, string $q = ''): array
    {
        return self::posRows($userId, $from, $to, $q);
    }
}
