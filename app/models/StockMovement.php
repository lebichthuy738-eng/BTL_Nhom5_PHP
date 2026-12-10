<?php
/** MODULE C - Biến động kho: mọi thay đổi tồn kho đều đi qua hàm apply() để ghi lịch sử. */
class StockMovement
{
    /**
     * @param string $type 'in' | 'out' | 'adjustment' (adjustment: $qty có dấu +/-)
     * @param bool $autoBatch true: giảm tồn thì tự trừ lô theo FEFO; false: người gọi tự cập nhật lô
     * @return array [before, after, clamped]
     */
    public static function apply(int $productId, string $type, float $qty, ?string $refType, ?int $refId, ?string $note = null, bool $autoBatch = true): array
    {
        $pdo = Database::pdo();
        $own = !$pdo->inTransaction();
        if ($own) $pdo->beginTransaction();
        try {
            $row = Database::one('SELECT stock FROM products WHERE id=? FOR UPDATE', [$productId]);
            if (!$row) throw new RuntimeException('Sản phẩm không tồn tại');
            $before = (float) $row['stock'];
            $delta = $type === 'out' ? -abs($qty) : ($type === 'in' ? abs($qty) : $qty);
            $after = $before + $delta;
            $clamped = false;
            if ($after < 0) {
                $after = 0;
                $clamped = true;
            }   // không cho tồn kho âm
            Database::exec('UPDATE products SET stock=? WHERE id=?', [$after, $productId]);
            // Giảm tồn (bán, điều chỉnh âm) -> trừ các lô theo FEFO. Nơi gọi tự xử lý lô riêng thì truyền $autoBatch = false.
            if ($autoBatch && $after < $before) Batch::deduct($productId, $before - $after);
            Database::insert(
                'INSERT INTO stock_movements (product_id,user_id,type,quantity,before_stock,after_stock,reference_type,reference_id,note)
                 VALUES (?,?,?,?,?,?,?,?,?)',
                [$productId, Auth::id(), $type, $after - $before, $before, $after, $refType, $refId, $note]);
            if ($own) $pdo->commit();
            return [$before, $after, $clamped];
        } catch (Throwable $e) {
            if ($own && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function listing(int $productId = 0): ListQuery
    {
        $query = new ListQuery("m.*, p.name AS product_name, p.unit, u.name AS user_name, CASE m.type WHEN 'in' THEN 'Nhập' WHEN 'out' THEN 'Xuất' ELSE 'Điều chỉnh' END AS type_name",
            'stock_movements m JOIN products p ON p.id=m.product_id LEFT JOIN users u ON u.id=m.user_id', 'm.id DESC');
        if ($productId) $query->where('m.product_id=?', $productId);
        return $query;
    }

    public static function find(int $id): ?array {
        return Database::one('SELECT * FROM stock_movements WHERE id=?', [$id]);
    }

    /** Tổng nhập / xuất / điều chỉnh của 1 sản phẩm (cho trang chi tiết tồn kho). */
    public static function summary(int $productId): array
    {
        return Database::one("SELECT
            COALESCE(SUM(CASE WHEN type='in' THEN quantity END),0) AS total_in,
            COALESCE(SUM(CASE WHEN type='out' THEN -quantity END),0) AS total_out,
            COALESCE(SUM(CASE WHEN type='adjustment' THEN quantity END),0) AS total_adjust
            FROM stock_movements WHERE product_id=?", [$productId]);
    }

    /** Đã có bản hoàn tác của dòng nhật ký này chưa? */
    public static function isReverted(int $movementId): bool
    {
        return (bool) Database::value("SELECT COUNT(*) FROM stock_movements WHERE reference_type='revert' AND reference_id=?", [$movementId]);
    }

    /**
     * XÓA có kiểm soát: nhật ký kho không bao giờ bị xóa/sửa trực tiếp.
     * Với dòng "điều chỉnh tay", ta tạo một dòng điều chỉnh ngược dấu để hoàn tác.
     */
    public static function revert(int $movementId): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $m = self::find($movementId);
            if (!$m || $m['type'] !== 'adjustment' || $m['reference_type'] !== 'adjust') {
                throw new DomainException('Chỉ hoàn tác được các dòng điều chỉnh tồn kho thủ công');
            }
            if (self::isReverted($movementId)) throw new DomainException('Dòng điều chỉnh này đã được hoàn tác');
            $stock = (float) Database::value('SELECT stock FROM products WHERE id=? FOR UPDATE', [$m['product_id']]);
            $back = -(float) $m['quantity'];
            if ($stock + $back < 0) throw new DomainException('Không thể hoàn tác vì tồn kho hiện tại không đủ');
            self::apply((int) $m['product_id'], 'adjustment', $back, 'revert', $movementId, "Hoàn tác điều chỉnh #$movementId");
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
