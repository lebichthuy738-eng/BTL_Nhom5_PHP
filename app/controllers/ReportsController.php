<?php
/** MODULE E - Báo cáo & thống kê (Admin). Xuất Excel (.xlsx bằng ZipArchive), dự phòng CSV UTF-8 BOM. */
class ReportsController extends Controller
{
    public function __construct() {
        parent::__construct();
        Auth::requireAdmin();
    }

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
        if ($type === 'inventory') ListExport::inventory(Product::listing(['status' => 'active'])->rows());
        $period = "$from-$to";
        if (!preg_match('/^\d{4}-\d{2}-\d{2}-\d{4}-\d{2}-\d{2}$/D', $period)) $period = date('Ymd');
        if ($type === 'top') ListExport::top(Report::topProducts($from, $to), $period);
        if ($type === 'day') ListExport::day(Report::byDay($from, $to), $period);
        ListExport::sale(Sale::listing(null, $from, $to)->rows(), $period);
    }
}
