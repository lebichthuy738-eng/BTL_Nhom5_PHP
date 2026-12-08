<?php
/** MODULE B - Danh mục sản phẩm. */
class Category
{
    public static function all(): array
    {
        return Database::all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) AS product_count FROM categories c ORDER BY c.name');
    }
    public static function find(int $id): ?array { return Database::one('SELECT * FROM categories WHERE id=?', [$id]); }
    public static function save(int $id, string $name, string $desc): void
    {
        if ($id) Database::exec('UPDATE categories SET name=?, description=? WHERE id=?', [$name, $desc ?: null, $id]);
        else Database::insert('INSERT INTO categories (name,description) VALUES (?,?)', [$name, $desc ?: null]);
    }
    public static function productCount(int $id): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM products WHERE category_id=?', [$id]);
    }
    public static function delete(int $id): void { Database::exec('DELETE FROM categories WHERE id=?', [$id]); }
}
