<?php
/**
 * MODULE B - Nhà cung cấp (bảng suppliers).
 * Quy ước: không trùng tên (không phân biệt hoa/thường); không xóa cứng nếu đã có phiếu nhập
 * hoặc đang gắn với sản phẩm (chuyển sang trạng thái ngừng hoạt động thay thế).
 */
class Supplier
{
    public const MAX_NAME    = 200;
    public const MAX_CONTACT = 100;
    public const MAX_PHONE   = 20;
    public const MAX_EMAIL   = 100;

    public static function all(bool $onlyActive = false): array
    {
        return Database::all('SELECT * FROM suppliers' . ($onlyActive ? ' WHERE active=1' : '') . ' ORDER BY name');
    }

    /** NCC cho dropdown thêm/sửa sản phẩm: chỉ lấy đang hoạt động, nhưng giữ lại $keepId nếu đang sửa SP cũ. */
    public static function forForm(int $keepId = 0): array
    {
        if ($keepId > 0) {
            return Database::all('SELECT * FROM suppliers WHERE active=1 OR id=? ORDER BY name', [$keepId]);
        }
        return Database::all('SELECT * FROM suppliers WHERE active=1 ORDER BY name');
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

    public static function exists(int $id): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM suppliers WHERE id=?', [$id]);
    }

    public static function nameTaken(string $name, int $exceptId = 0): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM suppliers WHERE LOWER(name)=LOWER(?) AND id<>?', [trim($name), $exceptId]);
    }

    /** Kiểm tra dữ liệu đầu vào trước khi lưu nhà cung cấp; trả null nếu hợp lệ. */
    public static function validate(array $d, int $id = 0): ?string
    {
        $name = trim((string) ($d['name'] ?? ''));
        if ($name === '') return 'Vui lòng nhập tên nhà cung cấp';
        if (mb_strlen($name) > self::MAX_NAME) return 'Tên nhà cung cấp không được vượt quá ' . self::MAX_NAME . ' ký tự';
        if (self::nameTaken($name, $id)) return 'Tên nhà cung cấp đã tồn tại';

        $contact = trim((string) ($d['contact_person'] ?? ''));
        if ($id === 0 && $contact === '') return 'Vui lòng nhập người liên hệ';
        if ($contact !== '' && mb_strlen($contact) > self::MAX_CONTACT) {
            return 'Tên người liên hệ không được vượt quá ' . self::MAX_CONTACT . ' ký tự';
        }

        $phone = trim((string) ($d['phone'] ?? ''));
        if ($id === 0 && $phone === '') return 'Vui lòng nhập số điện thoại';
        if ($phone !== '') {
            $cleanPhone = (string) preg_replace('/[\s.\-]+/', '', $phone);
            if (mb_strlen($phone) > self::MAX_PHONE || !preg_match('/^(0|\+84)\d{8,10}$/', $cleanPhone)) {
                return 'Số điện thoại không hợp lệ (gồm 9–11 chữ số, bắt đầu bằng 0 hoặc +84)';
            }
        }

        $email = trim((string) ($d['email'] ?? ''));
        if ($id === 0 && $email === '') return 'Vui lòng nhập email';
        if ($email !== '') {
            if (mb_strlen($email) > self::MAX_EMAIL || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return 'Địa chỉ email không hợp lệ';
            }
        }

        if ($id === 0 && trim((string) ($d['address'] ?? '')) === '') return 'Vui lòng nhập địa chỉ';

        return null;
    }

    public static function save(int $id, array $d): void
    {
        $p = [
            trim((string) $d['name']),
            trim((string) ($d['contact_person'] ?? '')) ?: null,
            trim((string) ($d['phone'] ?? '')) ?: null,
            trim((string) ($d['email'] ?? '')) ?: null,
            trim((string) ($d['address'] ?? '')) ?: null,
            trim((string) ($d['notes'] ?? '')) ?: null,
            !empty($d['active']) ? 1 : 0,
        ];
        if ($id) {
            Database::exec('UPDATE suppliers SET name=?,contact_person=?,phone=?,email=?,address=?,notes=?,active=? WHERE id=?', [...$p, $id]);
        } else {
            Database::insert('INSERT INTO suppliers (name,contact_person,phone,email,address,notes,active) VALUES (?,?,?,?,?,?,?)', $p);
        }
    }

    public static function hasPurchases(int $id): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM purchase_orders WHERE supplier_id=?', [$id]);
    }

    public static function productCount(int $id): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM products WHERE supplier_id=?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::exec('DELETE FROM suppliers WHERE id=?', [$id]);
    }

    /** Chống CSV/Excel Formula Injection khi xuất file. */
    public static function safeCell($v): string
    {
        $s = (string) ($v ?? '');
        return preg_match('/^\s*[=+@-]/u', $s) ? "'" . $s : $s;
    }
}
