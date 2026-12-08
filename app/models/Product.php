<?php
/** MODULE B - Sản phẩm. Dùng chung cho POS (tìm theo barcode) và Nhập hàng. */
class Product
{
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
        return Database::one('SELECT * FROM products WHERE barcode=?', [$code]);
    }

    public static function barcodeTaken(string $code, int $exceptId = 0): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM products WHERE barcode=? AND id<>?', [$code, $exceptId]);
    }

    /** Sản phẩm được phép bán (đang hoạt động) - dùng cho POS. */
    public static function sellable(): array
    {
        return Database::all('SELECT id,barcode,name,unit,sell_price,stock FROM products WHERE active=1 ORDER BY name');
    }

    public static function save(int $id, array $d): int
    {
        // HSD của sản phẩm là giá trị suy ra từ các lô (Batch::syncExpiry), nên khi sửa không ghi đè trực tiếp.
        $p = [$d['category_id'] ?: null, $d['supplier_id'] ?: null, $d['barcode'] ?: null, $d['name'], $d['unit'],
              $d['cost_price'], $d['sell_price'], $d['min_stock'], $d['active']];
        if ($id) {
            Database::exec('UPDATE products SET category_id=?,supplier_id=?,barcode=?,name=?,unit=?,cost_price=?,sell_price=?,min_stock=?,active=? WHERE id=?', [...$p, $id]);
            return $id;
        }
        array_splice($p, 8, 0, [(float) $d['stock'] > 0 ? ($d['expiry_date'] ?: null) : null]);
        $newId = Database::insert('INSERT INTO products (category_id,supplier_id,barcode,name,unit,cost_price,sell_price,min_stock,expiry_date,active) VALUES (?,?,?,?,?,?,?,?,?,?)', $p);
        if ((float) $d['stock'] > 0) {
            Purchase::openingBalance($newId, (int) $d['supplier_id'], (float) $d['stock'], (float) $d['cost_price'], (string) $d['expiry_date']);
        }
        return $newId;
    }

    /** Ẩn sản phẩm (xóa mềm): không còn hiện ở POS nhưng vẫn giữ lịch sử. */
    public static function setActive(int $id, int $active): void
    {
        Database::exec('UPDATE products SET active=? WHERE id=?', [$active, $id]);
    }
}
