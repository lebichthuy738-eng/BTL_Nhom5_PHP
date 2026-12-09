<?php
/** MODULE B - Nhà cung cấp. */
class Supplier
{
    public static function all(bool $onlyActive = false): array
    {
        return Database::all('SELECT * FROM suppliers' . ($onlyActive ? ' WHERE active=1' : '') . ' ORDER BY name');
    }

    public static function search(string $q = '', string $status = ''): array
    {
        $sql = 'SELECT * FROM suppliers WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (name LIKE ? OR contact_person LIKE ? OR phone LIKE ? OR email LIKE ?)';
            $pattern = "%$q%";
            $params = [$pattern, $pattern, $pattern, $pattern];
        }
        if ($status === 'active') $sql .= ' AND active=1';
        if ($status === 'inactive') $sql .= ' AND active=0';
        return Database::all($sql . ' ORDER BY name', $params);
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
