<?php
/** MODULE E - Báo cáo & thống kê (Admin). Xuất Excel (.xlsx bằng ZipArchive), dự phòng CSV UTF-8 BOM. */
class ReportsController extends Controller
{
    public function __construct() { parent::__construct(); Auth::requireAdmin(); }

    private function range(): array
    {
        $from = get('from') ?: date('Y-m-01');
        $to = get('to') ?: date('Y-m-d');
        if ($from > $to) [$from, $to] = [$to, $from];
        return [$from, $to];
    }

    public function index(): void
    {
        [$from, $to] = $this->range();
        $this->render('reports/index', [
            'from' => $from, 'to' => $to,
            'sum' => Report::summary($from, $to), 'days' => Report::byDay($from, $to),
            'top' => Report::topProducts($from, $to), 'inv' => Report::inventoryValue(),
        ]);
    }

    public function export(): void
    {
        [$from, $to] = $this->range();
        $type = get('type', 'sales');
        if ($type === 'inventory') {
            $rows = [['Mã vạch', 'Sản phẩm', 'ĐVT', 'Tồn kho', 'Giá vốn', 'Giá bán', 'Giá trị tồn (vốn)']];
            foreach (Product::search('', 0, 'active') as $p) {
                $rows[] = [$p['barcode'], $p['name'], $p['unit'], (float) $p['stock'], (float) $p['cost_price'], (float) $p['sell_price'], (float) $p['stock'] * (float) $p['cost_price']];
            }
            $name = 'ton-kho-' . date('Ymd');
        } else {
            $rows = [['Mã HĐ', 'Thời gian', 'Thu ngân', 'Thanh toán', 'Tổng tiền']];
            foreach (Sale::history(null, $from, $to) as $s) {
                $rows[] = [$s['sale_code'], $s['created_at'], $s['user_name'], $s['payment_method'] === 'cash' ? 'Tiền mặt' : 'VietQR', (float) $s['total']];
            }
            $name = "doanh-thu-$from-$to";
        }
        if (Xlsx::available() && get('format') !== 'csv') Xlsx::download($name, 'Báo cáo', $rows);
        Xlsx::csv($name, $rows);
    }
}
