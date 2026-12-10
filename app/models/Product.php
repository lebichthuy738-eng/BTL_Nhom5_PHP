<?php
/** MODULE B - Sản phẩm. Dùng chung cho POS (tìm theo barcode) và Nhập hàng. */
class Product
{
    public static function listing(array $f): ListQuery
    {
        $query = new ListQuery("p.*, c.name AS category_name, s.name AS supplier_name, IF(p.active=1,'Bán','Ẩn') AS status_name, p.stock*p.cost_price AS cost_value",
            'products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN suppliers s ON s.id=p.supplier_id', 'p.name, p.id');
        if (($f['q'] ?? '') !== '') {
            $like = '%' . $f['q'] . '%';
            $query->where('p.name LIKE ? OR p.barcode LIKE ?', $like, $like);
        }
        foreach (['cat' => 'p.category_id', 'supplier' => 'p.supplier_id'] as $key => $column) {
            if (!empty($f[$key])) $query->where($column . '=?', (int) $f[$key]);
        }
        if (($f['status'] ?? '') === 'active') $query->where('p.active=1');
        if (($f['status'] ?? '') === 'hidden') $query->where('p.active=0');
        $stock = ['available' => 'p.stock > p.min_stock', 'low' => 'p.stock > 0 AND p.stock <= p.min_stock', 'empty' => 'p.stock <= 0'];
        if (isset($stock[$f['stock'] ?? ''])) $query->where($stock[$f['stock']]);
        $expiry = $f['expiry'] ?? '';
        if (in_array($expiry, ['valid', 'soon', 'expired', 'none'], true)) {
            $query->where('p.stock > 0');
            if ($expiry === 'none') $query->where('p.expiry_date IS NULL');
            if ($expiry === 'expired') $query->where('p.expiry_date < CURDATE()');
            if ($expiry === 'soon' || $expiry === 'valid') {
                $days = (int) Setting::get('expiry_warning_days', 30);
                $query->where($expiry === 'soon' ? 'DATEDIFF(p.expiry_date,CURDATE()) BETWEEN 0 AND ?' : 'DATEDIFF(p.expiry_date,CURDATE()) > ?', $days);
            }
        }
        if (($f['min_price'] ?? '') !== '') $query->where('p.sell_price >= ?', $f['min_price']);
        if (($f['max_price'] ?? '') !== '') $query->where('p.sell_price <= ?', $f['max_price']);
        return $query;
    }

    public static function find(int $id): ?array {
        return Database::one('SELECT * FROM products WHERE id=?', [$id]);
    }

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
