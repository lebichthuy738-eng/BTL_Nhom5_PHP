<?php
/**
 * MODULE B - Sản phẩm (bảng products).
 * Dùng chung cho POS (sellable), Nhập hàng (findByBarcode, save) và Tồn kho/Báo cáo (search, find).
 * Quy ước HSD: nếu sản phẩm có lô còn hàng (remaining_qty > 0), sửa HSD sẽ đồng bộ qua Batch::setExpiry()
 * vào lô cận hạn nhất đang quyết định HSD hiển thị, giữ nguyên remaining_qty (FEFO) và không ghi nhiễu stock_movements.
 */
class Product
{
    public const MAX_BARCODE = 50;
    public const MAX_NAME    = 200;
    public const MAX_UNIT    = 20;
    public const MAX_PRICE   = 9999999999.99;
    public const MAX_STOCK   = 99999999.99;

    public static function search(string $q = '', int $cat = 0, string $status = ''): array
    {
        $sql = 'SELECT p.*, c.name AS category_name, s.name AS supplier_name
                FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN suppliers s ON s.id=p.supplier_id WHERE 1=1';
        $p = [];
        if ($q !== '') { $sql .= ' AND (p.name LIKE ? OR p.barcode LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
        if ($cat) { $sql .= ' AND p.category_id=?'; $p[] = $cat; }
        if ($status === 'active') $sql .= ' AND p.active=1';
        if ($status === 'hidden') $sql .= ' AND p.active=0';
        return Database::all($sql . ' ORDER BY p.name', $p);
    }

    public static function find(int $id): ?array { return Database::one('SELECT * FROM products WHERE id=?', [$id]); }

    public static function findByBarcode(string $code): ?array
    {
        $code = trim($code);
        if ($code === '') return null;
        return Database::one('SELECT * FROM products WHERE barcode=?', [$code]);
    }

    public static function barcodeTaken(string $code, int $exceptId = 0): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM products WHERE barcode=? AND id<>?', [trim($code), $exceptId]);
    }

    public static function nameTaken(string $name, int $exceptId = 0): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM products WHERE LOWER(name)=LOWER(?) AND id<>?', [trim($name), $exceptId]);
    }

    /** Sinh mã vạch nội bộ 13 số chuẩn EAN-13 tiền tố 200 (chưa tồn tại trong CSDL). */
    public static function generateBarcode(): string
    {
        $seq = (int) Database::value("SELECT MAX(CAST(SUBSTRING(barcode, 4, 9) AS UNSIGNED)) FROM products WHERE barcode REGEXP '^200[0-9]{10}$'") + 1;
        do {
            $base = '200' . str_pad((string) $seq, 9, '0', STR_PAD_LEFT);
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += ((int) $base[$i]) * ($i % 2 === 0 ? 1 : 3);
            }
            $code = $base . ((10 - ($sum % 10)) % 10);
            $seq++;
        } while (self::barcodeTaken($code));
        return $code;
    }

    /** Sản phẩm được phép bán (đang hoạt động) - dùng cho POS. */
    public static function sellable(): array
    {
        return Database::all('SELECT id,barcode,name,unit,sell_price,stock FROM products WHERE active=1 ORDER BY name');
    }

    /**
     * Thông tin các lô còn hàng của 1 sản phẩm.
     * Lô đầu tiên ($lot) chính là lô quyết định products.expiry_date (HSD gần nhất, hoặc lô mở cũ nhất nếu chưa có HSD).
     */
    public static function openBatchSummary(int $productId): array
    {
        $lots = Database::all(
            "SELECT i.id, i.expiry_date, i.remaining_qty, o.order_code
             FROM purchase_items i JOIN purchase_orders o ON o.id=i.purchase_id
             WHERE i.product_id=? AND o.status='completed' AND i.remaining_qty > 0
             ORDER BY (i.expiry_date IS NULL) ASC, i.expiry_date ASC, i.id ASC",
            [$productId]
        );
        return ['count' => count($lots), 'lot' => $lots[0] ?? null];
    }

    /** Kiểm tra dữ liệu form Quản lý sản phẩm trước khi lưu; trả null nếu hợp lệ. */
    public static function validate(array $raw, int $id = 0): ?string
    {
        $barcode = trim((string) ($raw['barcode'] ?? ''));
        if ($barcode === '') return 'Vui lòng nhập hoặc tạo mã vạch sản phẩm';
        if (mb_strlen($barcode) > self::MAX_BARCODE) return 'Mã vạch không được vượt quá ' . self::MAX_BARCODE . ' ký tự';
        if (self::barcodeTaken($barcode, $id)) return 'Mã vạch đã được sử dụng';

        $name = trim((string) ($raw['name'] ?? ''));
        if ($name === '') return 'Vui lòng nhập tên sản phẩm';
        if (mb_strlen($name) > self::MAX_NAME) return 'Tên sản phẩm không được vượt quá ' . self::MAX_NAME . ' ký tự';
        if (self::nameTaken($name, $id)) return 'Tên sản phẩm đã tồn tại';

        $unit = trim((string) ($raw['unit'] ?? ''));
        if ($id === 0 && $unit === '') return 'Vui lòng nhập đơn vị tính';
        $unit = $unit ?: 'cái';
        if (mb_strlen($unit) > self::MAX_UNIT) return 'Đơn vị tính không được vượt quá ' . self::MAX_UNIT . ' ký tự';

        $catId = (int) ($raw['category_id'] ?? 0);
        if ($id === 0 && !$catId) return 'Vui lòng chọn danh mục';
        if ($catId > 0 && !Category::exists($catId)) return 'Danh mục đã chọn không tồn tại';

        $supId = (int) ($raw['supplier_id'] ?? 0);
        if ($id === 0 && !$supId) return 'Vui lòng chọn nhà cung cấp';
        if ($supId > 0 && !Supplier::exists($supId)) return 'Nhà cung cấp đã chọn không tồn tại';

        $costRaw = trim((string) ($raw['cost_price'] ?? ''));
        if ($id === 0 && $costRaw === '') return 'Vui lòng nhập giá vốn';
        $costRaw = $costRaw === '' ? '0' : $costRaw;
        if (!is_numeric($costRaw) || (float) $costRaw < 0 || (float) $costRaw > self::MAX_PRICE) {
            return 'Giá vốn không hợp lệ (phải là số ≥ 0)';
        }

        $sellRaw = trim((string) ($raw['sell_price'] ?? ''));
        if ($sellRaw === '' || !is_numeric($sellRaw) || (float) $sellRaw <= 0 || (float) $sellRaw > self::MAX_PRICE) {
            return 'Giá bán phải là số lớn hơn 0';
        }

        if ($id === 0) {
            $stockRaw = trim((string) ($raw['stock'] ?? ''));
            if ($stockRaw === '') return 'Vui lòng nhập tồn kho ban đầu';
            if (!is_numeric($stockRaw) || (float) $stockRaw < 0 || (float) $stockRaw > self::MAX_STOCK) {
                return 'Tồn kho ban đầu không hợp lệ (phải là số ≥ 0)';
            }
        }

        $minRaw = trim((string) ($raw['min_stock'] ?? ''));
        if ($id === 0 && $minRaw === '') return 'Vui lòng nhập tồn tối thiểu';
        if ($minRaw !== '' && (!is_numeric($minRaw) || (float) $minRaw < 0 || (float) $minRaw > self::MAX_STOCK)) {
            return 'Tồn tối thiểu không hợp lệ (phải là số ≥ 0)';
        }

        $exp = trim((string) ($raw['expiry_date'] ?? ''));
        if ($id === 0 && $exp === '') return 'Vui lòng nhập hạn sử dụng';
        if ($exp !== '') {
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $exp, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return 'Hạn sử dụng không đúng định dạng ngày hợp lệ';
            }
        }

        return null;
    }

    public static function save(int $id, array $d): int
    {
        $pdo = Database::pdo();
        $own = !$pdo->inTransaction();
        if ($own) $pdo->beginTransaction();
        try {
            $p = [
                $d['category_id'] ?: null,
                $d['supplier_id'] ?: null,
                trim((string) ($d['barcode'] ?? '')) ?: null,
                trim((string) $d['name']),
                trim((string) ($d['unit'] ?? '')) ?: 'cái',
                $d['cost_price'],
                $d['sell_price'],
                $d['min_stock'],
                !empty($d['active']) ? 1 : 0,
            ];
            if ($id) {
                Database::exec(
                    'UPDATE products SET category_id=?,supplier_id=?,barcode=?,name=?,unit=?,cost_price=?,sell_price=?,min_stock=?,active=? WHERE id=?',
                    [...$p, $id]
                );
                if (array_key_exists('expiry_date', $d)) {
                    $exp = trim((string) ($d['expiry_date'] ?? ''));
                    $summary = self::openBatchSummary($id);
                    if ($summary['lot']) {
                        Batch::setExpiry((int) $summary['lot']['id'], $exp);
                    } else {
                        Database::exec('UPDATE products SET expiry_date=? WHERE id=?', [$exp ?: null, $id]);
                    }
                }
                if ($own) $pdo->commit();
                return $id;
            }

            $exp = trim((string) ($d['expiry_date'] ?? ''));
            array_splice($p, 8, 0, [$exp ?: null]);
            $newId = Database::insert(
                'INSERT INTO products (category_id,supplier_id,barcode,name,unit,cost_price,sell_price,min_stock,expiry_date,active) VALUES (?,?,?,?,?,?,?,?,?,?)',
                $p
            );
            if ((float) ($d['stock'] ?? 0) > 0) {
                Purchase::openingBalance($newId, (int) $d['supplier_id'], (float) $d['stock'], (float) $d['cost_price'], $exp);
            }
            if ($own) $pdo->commit();
            return $newId;
        } catch (Throwable $e) {
            if ($own && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /** Ẩn sản phẩm (xóa mềm): không còn hiện ở POS nhưng vẫn giữ lịch sử. */
    public static function setActive(int $id, int $active): void
    {
        Database::exec('UPDATE products SET active=? WHERE id=?', [$active ? 1 : 0, $id]);
    }

    /** Chống CSV/Excel Formula Injection khi xuất file. */
    public static function safeCell($v): string
    {
        $s = (string) ($v ?? '');
        return preg_match('/^\s*[=+@-]/u', $s) ? "'" . $s : $s;
    }
}
