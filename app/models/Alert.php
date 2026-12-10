<?php
/** MODULE C - Cảnh báo tồn kho thấp và hàng sắp hết hạn. */
class Alert
{
    public static function lowStock(): array
    {
        return Database::all('SELECT id,barcode,name,unit,stock,min_stock FROM products WHERE active=1 AND stock <= min_stock ORDER BY stock');
    }

    /** Cảnh báo hết hạn theo TỪNG LÔ còn hàng (không phải theo sản phẩm). */
    public static function expiring(): array
    {
        $days = (int) Setting::get('expiry_warning_days', 30);
        return Database::all(
            "SELECT i.id AS item_id, i.expiry_date, i.remaining_qty, o.order_code, p.id AS product_id, p.name, p.unit, p.barcode,
                    DATEDIFF(i.expiry_date, CURDATE()) AS days_left
             FROM purchase_items i JOIN purchase_orders o ON o.id=i.purchase_id AND o.status='completed'
             JOIN products p ON p.id=i.product_id
             WHERE p.active=1 AND i.remaining_qty > 0 AND i.expiry_date IS NOT NULL AND DATEDIFF(i.expiry_date, CURDATE()) <= ?
             ORDER BY i.expiry_date, p.name", [$days]);
    }

    public static function count(): int {
        return count(self::lowStock()) + count(self::expiring());
    }
}
