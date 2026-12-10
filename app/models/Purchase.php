<?php
/** MODULE C - Phiếu nhập hàng. */
class Purchase
{
    public static function listing(array $f): ListQuery
    {
        $query = new ListQuery("o.*, s.name AS supplier_name, u.name AS user_name, IF(o.status='completed','Hoàn thành','Đã hủy') AS status_name",
            'purchase_orders o LEFT JOIN suppliers s ON s.id=o.supplier_id LEFT JOIN users u ON u.id=o.user_id', 'o.id DESC');
        if ($f['q'] !== '') $query->where('o.order_code LIKE ?', '%' . $f['q'] . '%');
        if ($f['from'] !== '') $query->where('o.created_at >= ?', $f['from']);
        if ($f['to'] !== '') $query->where('o.created_at < DATE_ADD(?, INTERVAL 1 DAY)', $f['to']);
        if ($f['supplier'] !== '') $query->where('o.supplier_id=?', (int) $f['supplier']);
        if (in_array($f['status'], ['completed', 'cancelled'], true)) $query->where('o.status=?', $f['status']);
        return $query;
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT o.*, s.name AS supplier_name, u.name AS user_name FROM purchase_orders o
            LEFT JOIN suppliers s ON s.id=o.supplier_id LEFT JOIN users u ON u.id=o.user_id WHERE o.id=?', [$id]);
    }

    public static function items(int $id): array
    {
        return Database::all('SELECT i.*, p.name, p.unit, p.barcode FROM purchase_items i JOIN products p ON p.id=i.product_id WHERE i.purchase_id=?', [$id]);
    }

    /**
     * Lập phiếu nhập trong 1 transaction: lưu phiếu -> cộng tồn -> ghi lịch sử -> (tuỳ chọn) cập nhật giá vốn bình quân.
     * @param array $lines mỗi dòng: product_id, qty, cost, sell, expiry
     */
    public static function create(int $supplierId, array $lines, string $note, bool $updateCost): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $total = 0;
            foreach ($lines as $l) $total += $l['qty'] * $l['cost'];
            $code = next_code('PN', 'purchase_orders', 'order_code');
            $oid = Database::insert('INSERT INTO purchase_orders (order_code,supplier_id,user_id,total,note) VALUES (?,?,?,?,?)',
                [$code, $supplierId ?: null, Auth::id(), $total, $note ?: null]);

            foreach ($lines as $l) {
                // mỗi dòng nhập = 1 lô, ban đầu còn nguyên số lượng nhập (remaining_qty = quantity)
                Database::insert('INSERT INTO purchase_items (purchase_id,product_id,quantity,cost_price,total,expiry_date,remaining_qty) VALUES (?,?,?,?,?,?,?)',
                    [$oid, $l['product_id'], $l['qty'], $l['cost'], $l['qty'] * $l['cost'], $l['expiry'] ?: null, $l['qty']]);

                $old = Database::one('SELECT stock, cost_price FROM products WHERE id=? FOR UPDATE', [$l['product_id']]);
                StockMovement::apply($l['product_id'], 'in', $l['qty'], 'purchase', $oid, "Nhập hàng $code");

                if ($updateCost) {
                    // giá vốn bình quân gia quyền
                    $oldQty = (float) $old['stock'];
                    $avg = ($oldQty * (float) $old['cost_price'] + $l['qty'] * $l['cost']) / max($oldQty + $l['qty'], 0.0001);
                    Database::exec('UPDATE products SET cost_price=? WHERE id=?', [round($avg, 2), $l['product_id']]);
                }
                if ($l['sell'] > 0) Database::exec('UPDATE products SET sell_price=? WHERE id=?', [$l['sell'], $l['product_id']]);
                Batch::syncExpiry((int) $l['product_id']);   // HSD sản phẩm = HSD gần nhất trong các lô còn hàng
            }
            $pdo->commit();
            return $oid;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * SỬA phiếu nhập: đổi nhà cung cấp, ghi chú và số lượng / giá / HSD từng dòng.
     * Chênh lệch số lượng được cộng/trừ vào tồn kho và ghi vào lịch sử kho.
     * @param array $lines [item_id => ['qty'=>float,'cost'=>float,'expiry'=>string]]
     */
    public static function update(int $id, int $supplierId, string $note, array $lines): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $o = Database::one('SELECT * FROM purchase_orders WHERE id=? FOR UPDATE', [$id]);
            if (!$o) throw new DomainException('Phiếu nhập không tồn tại');
            if ($o['status'] === 'cancelled') throw new DomainException('Phiếu đã hủy, không thể sửa');

            $total = 0;
            foreach (self::items($id) as $it) {
                $l = $lines[$it['id']] ?? null;
                if (!$l) {
                    $total += (float) $it['total'];
                    continue;
                }
                $delta = $l['qty'] - (float) $it['quantity'];
                if ($delta != 0.0) {
                    $rem = (float) $it['remaining_qty'];   // phần của LÔ này chưa bán
                    if ($rem + $delta < 0) {
                        throw new DomainException("Không thể giảm số lượng \"{$it['name']}\": lô này đã bán/xuất " . qty($it['quantity'] - $rem) . ', chỉ có thể giảm tối đa ' . qty($rem));
                    }
                    StockMovement::apply((int) $it['product_id'], $delta > 0 ? 'in' : 'out', abs($delta), 'purchase_edit', $id,
                        "Sửa phiếu nhập {$o['order_code']}", false);
                    Database::exec('UPDATE purchase_items SET remaining_qty = remaining_qty + ? WHERE id=?', [$delta, $it['id']]);
                }
                $line = $l['qty'] * $l['cost'];
                Database::exec('UPDATE purchase_items SET quantity=?, cost_price=?, total=?, expiry_date=? WHERE id=?',
                    [$l['qty'], $l['cost'], $line, $l['expiry'] ?: null, $it['id']]);
                Batch::syncExpiry((int) $it['product_id']);
                $total += $line;
            }
            Database::exec('UPDATE purchase_orders SET supplier_id=?, note=?, total=? WHERE id=?', [$supplierId ?: null, $note ?: null, $total, $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * XÓA (hủy) phiếu nhập: hoàn lại tồn kho rồi đánh dấu status = 'cancelled'.
     * Không xóa cứng để giữ lịch sử đối soát. Không hủy được nếu hàng đã bán hết (tồn không đủ để trừ lại).
     */
    public static function cancel(int $id, string $reason): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $o = Database::one('SELECT * FROM purchase_orders WHERE id=? FOR UPDATE', [$id]);
            if (!$o) throw new DomainException('Phiếu nhập không tồn tại');
            if ($o['status'] === 'cancelled') throw new DomainException('Phiếu này đã được hủy trước đó');

            $items = self::items($id);
            foreach ($items as $it) {
                // chỉ hủy được khi mọi lô trong phiếu chưa bị bán / xuất
                if (round((float) $it['remaining_qty'], 2) < round((float) $it['quantity'], 2)) {
                    throw new DomainException("Không thể hủy: lô \"{$it['name']}\" đã bán/xuất một phần (còn " . qty($it['remaining_qty']) . '/' . qty($it['quantity']) . ')');
                }
            }
            foreach ($items as $it) {
                StockMovement::apply((int) $it['product_id'], 'out', (float) $it['quantity'], 'purchase_cancel', $id, "Hủy phiếu nhập {$o['order_code']}: $reason", false);
                Database::exec('UPDATE purchase_items SET remaining_qty=0 WHERE id=?', [$it['id']]);
                Batch::syncExpiry((int) $it['product_id']);
            }
            Database::exec("UPDATE purchase_orders SET status='cancelled', note=CONCAT(COALESCE(note,''), ?) WHERE id=?", [" [Hủy: $reason]", $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Tồn đầu kỳ khi tạo sản phẩm có sẵn hàng: ghi thành 1 phiếu nhập (1 lô) để mọi hàng tồn đều thuộc một lô. */
    public static function openingBalance(int $productId, int $supplierId, float $qty, float $cost, string $expiry): void
    {
        $pdo = Database::pdo();
        $own = !$pdo->inTransaction();
        if ($own) $pdo->beginTransaction();
        try {
            $code = next_code('PN', 'purchase_orders', 'order_code');
            $oid = Database::insert('INSERT INTO purchase_orders (order_code,supplier_id,user_id,total,note) VALUES (?,?,?,?,?)',
                [$code, $supplierId ?: null, Auth::id(), $qty * $cost, 'Tồn đầu kỳ khi tạo sản phẩm']);
            Database::insert('INSERT INTO purchase_items (purchase_id,product_id,quantity,cost_price,total,expiry_date,remaining_qty) VALUES (?,?,?,?,?,?,?)',
                [$oid, $productId, $qty, $cost, $qty * $cost, $expiry ?: null, $qty]);
            StockMovement::apply($productId, 'in', $qty, 'initial', $oid, 'Tồn đầu kỳ khi tạo sản phẩm');
            Batch::syncExpiry($productId);
            if ($own) $pdo->commit();
        } catch (Throwable $e) {
            if ($own && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
