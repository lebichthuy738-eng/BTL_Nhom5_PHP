<?php
/** MODULE D - Lịch sử đơn hàng và hóa đơn in K80. */
class SalesController extends Controller
{
    private function filters(): array
    {
        $from = get('from') ?: date('Y-m-01');
        $to = get('to') ?: date('Y-m-d');
        if ($from > $to) [$from, $to] = [$to, $from];

        return [
            'from' => $from,
            'to' => $to,
            'q' => get('q'),
            'method' => in_array(get('method'), ['cash', 'transfer'], true) ? get('method') : '',
        ];
    }

    public function history(): void
    {
        // Admin và nhân viên đều xem và xuất đơn của toàn cửa hàng.
        $filters = $this->filters();
        $totals = Sale::posTotals(null, ...$filters);
        $size = 20;
        $pages = max(1, (int) ceil($totals['orders'] / $size));
        $page = min($pages, max(1, (int) get('page')));
        $sales = Sale::posRows(null, ...($filters + ['limit' => $size, 'offset' => ($page - 1) * $size]));
        $this->render('sales/history', compact('sales', 'filters', 'totals', 'pages', 'page'));
    }

    public function export(): void
    {
        $filters = $this->filters();
        $sales = Sale::posRows(null, ...$filters);
        $rows = [['STT', 'Mã hóa đơn', 'Thời gian', 'Thu ngân', 'Thanh toán', 'Tổng tiền (đ)']];
        $sum = 0;
        foreach ($sales as $i => $sale) {
            $name = (string) $sale['user_name'];
            if (preg_match('/^\s*[=+@-]/u', $name)) $name = "'" . $name;
            $rows[] = [$i + 1, $sale['sale_code'], $sale['created_at'], $name,
                $sale['payment_method'] === 'cash' ? 'Tiền mặt' : 'VietQR', (float) $sale['total']];
            $sum += $sale['total'];
        }
        $rows[] = ['', '', '', '', 'Tổng cộng', round($sum, 2)];
        $filename = 'don-hang-' . date('Ymd-His');
        if (Xlsx::available()) Xlsx::download($filename, 'Đơn hàng', $rows);
        else Xlsx::csv($filename, $rows);
    }

    public function detail(): void
    {
        $s = $this->findSale((int) get('id'));
        $this->render('sales/detail', ['s' => $s, 'items' => Sale::items((int) $s['id'])]);
    }

    /** Hóa đơn khổ K80: mở cửa sổ in, người dùng có thể in nhiệt hoặc "Lưu thành PDF". */
    public function invoice(): void
    {
        $s = $this->findSale((int) get('id'));
        $this->render('sales/invoice', ['s' => $s, 'items' => Sale::items((int) $s['id']), 'autoprint' => get('print', '1') === '1'], false);
    }

    private function findSale(int $id): array
    {
        $s = Sale::find($id);
        if (!$s) {
            http_response_code(404);
            exit('Không tìm thấy hóa đơn');
        }
        return $s;
    }
}
