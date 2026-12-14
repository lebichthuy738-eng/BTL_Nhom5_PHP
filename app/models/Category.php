<?php
/**
 * MODULE B - Danh mục sản phẩm (bảng categories).
 * Quy ước: danh mục ẩn (active = 0) không hiện khi thêm sản phẩm mới,
 * nhưng sản phẩm cũ vẫn hiển thị bình thường; danh mục còn sản phẩm không được xóa cứng.
 */
class Category
{
    public const MAX_NAME = 100;

    /** Lấy danh sách danh mục kèm số sản phẩm. Mặc định trả toàn bộ để tương thích ngược. */
    public static function all(bool $onlyActive = false): array
    {
        $where = $onlyActive ? ' WHERE c.active=1' : '';
        return Database::all(
            "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) AS product_count
             FROM categories c{$where} ORDER BY c.name"
        );
    }

    /** Danh mục cho dropdown thêm/sửa sản phẩm: chỉ lấy đang hoạt động, nhưng giữ lại $keepId nếu đang sửa SP cũ. */
    public static function forForm(int $keepId = 0): array
    {
        if ($keepId > 0) {
            return Database::all('SELECT * FROM categories WHERE active=1 OR id=? ORDER BY name', [$keepId]);
        }
        return Database::all('SELECT * FROM categories WHERE active=1 ORDER BY name');
    }

    public static function search(string $q = '', string $status = ''): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) AS product_count FROM categories c WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (c.name LIKE ? OR c.description LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        if ($status === 'active') $sql .= ' AND c.active=1';
        if ($status === 'hidden') $sql .= ' AND c.active=0';
        return Database::all($sql . ' ORDER BY c.name', $params);
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM categories WHERE id=?', [$id]);
    }

    public static function exists(int $id): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM categories WHERE id=?', [$id]);
    }

    public static function nameTaken(string $name, int $exceptId = 0): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM categories WHERE LOWER(name)=LOWER(?) AND id<>?', [trim($name), $exceptId]);
    }

    /** Kiểm tra dữ liệu đầu vào trước khi lưu danh mục; trả null nếu hợp lệ. */
    public static function validate(string $name, int $id = 0, string $description = ''): ?string
    {
        $name = trim($name);
        if ($name === '') return 'Vui lòng nhập tên danh mục';
        if (mb_strlen($name) > self::MAX_NAME) return 'Tên danh mục không được vượt quá ' . self::MAX_NAME . ' ký tự';
        if ($id === 0 && trim($description) === '') return 'Vui lòng nhập mô tả danh mục';
        if (self::nameTaken($name, $id)) return 'Tên danh mục đã tồn tại';
        return null;
    }

    public static function save(int $id, string $name, string $desc, int $active = 1): void
    {
        $name = trim($name);
        $descVal = trim($desc) ?: null;
        $activeVal = $active ? 1 : 0;
        if ($id) {
            Database::exec('UPDATE categories SET name=?, description=?, active=? WHERE id=?', [$name, $descVal, $activeVal, $id]);
        } else {
            Database::insert('INSERT INTO categories (name,description,active) VALUES (?,?,?)', [$name, $descVal, $activeVal]);
        }
    }

    public static function setActive(int $id, int $active): void
    {
        Database::exec('UPDATE categories SET active=? WHERE id=?', [$active ? 1 : 0, $id]);
    }

    public static function productCount(int $id): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM products WHERE category_id=?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::exec('DELETE FROM categories WHERE id=?', [$id]);
    }

    /** Chống CSV/Excel Formula Injection khi xuất file. */
    public static function safeCell($v): string
    {
        $s = (string) ($v ?? '');
        return preg_match('/^\s*[=+@-]/u', $s) ? "'" . $s : $s;
    }
}
