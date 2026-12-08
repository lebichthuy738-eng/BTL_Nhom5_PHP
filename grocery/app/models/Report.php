<?php
/** MODULE E - Truy vấn thống kê cho Dashboard và Báo cáo. */
class Report
{
    /** Tổng hợp doanh thu / giá vốn / lợi nhuận / số đơn trong khoảng ngày (tuỳ chọn lọc theo nhân viên). */
    public static function summary(string $from, string $to, ?int $userId = null): array
    {
        $w = ' WHERE DATE(s.created_at) BETWEEN ? AND ?' . ($userId ? ' AND s.user_id=?' : '');
        $p = $userId ? [$from, $to, $userId] : [$from, $to];
        $sales = Database::one("SELECT COUNT(*) AS orders, COALESCE(SUM(s.total),0) AS revenue,
            COALESCE(SUM(CASE WHEN s.payment_method='cash' THEN s.total END),0) AS cash,
            COALESCE(SUM(CASE WHEN s.payment_method='transfer' THEN s.total END),0) AS transfer FROM sales s $w", $p);
        $cost = (float) Database::value("SELECT COALESCE(SUM(i.cost_price*i.quantity),0) FROM sale_items i JOIN sales s ON s.id=i.sale_id $w", $p);
        $sales['cost'] = $cost;
        $sales['profit'] = (float) $sales['revenue'] - $cost;
        return $sales;
    }

    public static function byDay(string $from, string $to): array
    {
        return Database::all("SELECT DATE(s.created_at) AS d, COUNT(*) AS orders, SUM(s.total) AS revenue,
              SUM(s.total) - COALESCE(SUM((SELECT SUM(i.cost_price*i.quantity) FROM sale_items i WHERE i.sale_id=s.id)),0) AS profit
            FROM sales s WHERE DATE(s.created_at) BETWEEN ? AND ? GROUP BY DATE(s.created_at) ORDER BY d", [$from, $to]);
    }

    public static function topProducts(string $from, string $to, int $limit = 10): array
    {
        return Database::all("SELECT p.name, p.unit, SUM(i.quantity) AS qty, SUM(i.subtotal) AS revenue, SUM(i.subtotal - i.cost_price*i.quantity) AS profit
            FROM sale_items i JOIN sales s ON s.id=i.sale_id JOIN products p ON p.id=i.product_id
            WHERE DATE(s.created_at) BETWEEN ? AND ? GROUP BY p.id, p.name, p.unit ORDER BY revenue DESC LIMIT " . (int) $limit, [$from, $to]);
    }

    public static function inventoryValue(): array
    {
        return Database::one('SELECT COUNT(*) AS items, COALESCE(SUM(stock*cost_price),0) AS cost_value, COALESCE(SUM(stock*sell_price),0) AS sell_value FROM products WHERE active=1');
    }

    public static function recentSales(?int $userId, int $limit = 10): array
    {
        return Database::all('SELECT s.*, u.name AS user_name FROM sales s LEFT JOIN users u ON u.id=s.user_id'
            . ($userId ? ' WHERE s.user_id=?' : '') . ' ORDER BY s.id DESC LIMIT ' . (int) $limit, $userId ? [$userId] : []);
    }
}
