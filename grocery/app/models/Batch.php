<?php
/**
 * MODULE C - Quản lý TỒN KHO THEO LÔ.
 * Mỗi dòng của phiếu nhập (purchase_items) là một lô, có hạn sử dụng (expiry_date) và số lượng còn lại (remaining_qty).
 * Khi bán / xuất kho, hệ thống tự trừ theo FEFO: lô hết hạn sớm nhất (và còn dùng được) được trừ trước.
 */
class Batch
{
    /** Điều kiện lô hợp lệ: thuộc phiếu nhập chưa hủy. */
    private const OPEN = "o.status='completed' AND i.remaining_qty > 0";

    /** Các lô còn hàng của 1 sản phẩm theo thứ tự FEFO: chưa hết hạn (HSD tăng dần) -> không có HSD -> đã hết hạn. */
    public static function open(int $productId, bool $lock = false): array
    {
        return Database::all(
            'SELECT i.id, i.remaining_qty, i.expiry_date FROM purchase_items i JOIN purchase_orders o ON o.id=i.purchase_id
             WHERE i.product_id=? AND ' . self::OPEN . '
             ORDER BY (i.expiry_date IS NOT NULL AND i.expiry_date < CURDATE()) ASC, (i.expiry_date IS NULL) ASC, i.expiry_date ASC, i.id ASC'
            . ($lock ? ' FOR UPDATE' : ''), [$productId]);
    }

    /** Trừ $qty khỏi các lô theo FEFO. Phần dư (nếu có) lấy từ tồn "không rõ lô" (do điều chỉnh tăng tay). */
    public static function deduct(int $productId, float $qty): void
    {
        $left = round($qty, 2);
        foreach (self::open($productId, true) as $lot) {
            if ($left <= 0) break;
            $take = min($left, (float) $lot['remaining_qty']);
            Database::exec('UPDATE purchase_items SET remaining_qty = remaining_qty - ? WHERE id=?', [$take, $lot['id']]);
            $left = round($left - $take, 2);
        }
        self::syncExpiry($productId);
    }

    /** products.expiry_date luôn = HSD gần nhất trong các lô còn hàng (dùng cho hiển thị nhanh). */
    public static function syncExpiry(int $productId): void
    {
        Database::exec(
            "UPDATE products SET expiry_date = (SELECT MIN(i.expiry_date) FROM purchase_items i JOIN purchase_orders o ON o.id=i.purchase_id
               WHERE i.product_id=products.id AND " . self::OPEN . " AND i.expiry_date IS NOT NULL) WHERE id=?", [$productId]);
    }

    /** Danh sách lô của 1 sản phẩm (cho trang chi tiết tồn kho). */
    public static function forProduct(int $productId): array
    {
        return Database::all(
            "SELECT i.id, i.purchase_id, i.quantity, i.remaining_qty, i.cost_price, i.expiry_date, o.order_code, o.created_at, o.status,
                    DATEDIFF(i.expiry_date, CURDATE()) AS days_left
             FROM purchase_items i JOIN purchase_orders o ON o.id=i.purchase_id
             WHERE i.product_id=? AND o.status='completed'
             ORDER BY (i.remaining_qty = 0) ASC, (i.expiry_date IS NULL) ASC, i.expiry_date ASC, i.id ASC", [$productId]);
    }

    /** Phần tồn không thuộc lô nào (phát sinh khi điều chỉnh tăng tồn bằng tay). */
    public static function unbatched(int $productId): float
    {
        $r = Database::one(
            "SELECT p.stock - COALESCE((SELECT SUM(i.remaining_qty) FROM purchase_items i JOIN purchase_orders o ON o.id=i.purchase_id
                WHERE i.product_id=p.id AND o.status='completed'),0) AS u FROM products p WHERE p.id=?", [$productId]);
        return max(0, round((float) ($r['u'] ?? 0), 2));
    }

    public static function find(int $itemId): ?array
    {
        return Database::one('SELECT i.*, p.name, p.unit, o.order_code FROM purchase_items i JOIN products p ON p.id=i.product_id
            JOIN purchase_orders o ON o.id=i.purchase_id WHERE i.id=?', [$itemId]);
    }

    /** SỬA hạn sử dụng của một lô (khi nhập sai HSD). */
    public static function setExpiry(int $itemId, string $date): void
    {
        $lot = self::find($itemId);
        if (!$lot) throw new DomainException('Không tìm thấy lô hàng');
        Database::exec('UPDATE purchase_items SET expiry_date=? WHERE id=?', [$date ?: null, $itemId]);
        self::syncExpiry((int) $lot['product_id']);
    }

    /** XÓA lô khỏi kho (hết hạn / hư hỏng): trừ đúng số còn lại của lô đó, có ghi lịch sử kho. */
    public static function dispose(int $itemId, string $reason = 'Hủy lô hết hạn / hư hỏng'): float
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $lot = Database::one("SELECT i.*, o.order_code, o.status FROM purchase_items i JOIN purchase_orders o ON o.id=i.purchase_id WHERE i.id=? FOR UPDATE", [$itemId]);
            if (!$lot || $lot['status'] !== 'completed') throw new DomainException('Không tìm thấy lô hàng');
            $rem = (float) $lot['remaining_qty'];
            if ($rem <= 0) throw new DomainException('Lô này không còn hàng để hủy');
            StockMovement::apply((int) $lot['product_id'], 'adjustment', -$rem, 'dispose', $itemId, $reason . " (lô {$lot['order_code']})", false);
            Database::exec('UPDATE purchase_items SET remaining_qty=0 WHERE id=?', [$itemId]);
            self::syncExpiry((int) $lot['product_id']);
            $pdo->commit();
            return $rem;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
