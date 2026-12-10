<?php
/** MODULE B - Nhà cung cấp. */
class Supplier
{
    public static function all(bool $onlyActive = false): array
    {
        return Database::all('SELECT * FROM suppliers' . ($onlyActive ? ' WHERE active=1' : '') . ' ORDER BY name');
    }

    public static function listing(string $q, string $status): ListQuery
    {
        $query = new ListQuery("*, IF(active=1,'Hoạt động','Ngừng hoạt động') AS status_name", 'suppliers', 'name, id');
        if ($q !== '') $query->where('name LIKE ? OR contact_person LIKE ? OR phone LIKE ? OR email LIKE ?', "%$q%", "%$q%", "%$q%", "%$q%");
        if ($status === 'active' || $status === 'inactive') $query->where('active=?', (int) ($status === 'active'));
        return $query;
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM suppliers WHERE id=?', [$id]);
    }

    public static function nameTaken(string $name, int $exceptId = 0): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM suppliers WHERE LOWER(name)=LOWER(?) AND id<>?', [$name, $exceptId]);
    }

    public static function save(int $id, array $d): void
    {
        $p = [$d['name'], $d['contact_person'] ?: null, $d['phone'] ?: null, $d['email'] ?: null, $d['address'] ?: null, $d['notes'] ?: null, $d['active']];
        if ($id) Database::exec('UPDATE suppliers SET name=?,contact_person=?,phone=?,email=?,address=?,notes=?,active=? WHERE id=?', [...$p, $id]);
        else Database::insert('INSERT INTO suppliers (name,contact_person,phone,email,address,notes,active) VALUES (?,?,?,?,?,?,?)', $p);
    }

    public static function hasPurchases(int $id): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM purchase_orders WHERE supplier_id=?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::exec('DELETE FROM suppliers WHERE id=?', [$id]);
    }
}
