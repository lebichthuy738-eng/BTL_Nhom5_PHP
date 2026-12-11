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
            'method' => get('method'),
        ];
    }

    private function listing(array $f): array
    {
        // Admin và nhân viên đều được xem, lọc và xuất lịch sử toàn cửa hàng.
        return Sale::listing(null, $f['from'], $f['to'], $f['q'], $f['method']);
    }

    public function history(): void
    {
        $filters = $this->filters();
        $from = $filters['from'];
        $to = $filters['to'];
        $sales = $this->listing($filters);
        $this->render('sales/history', compact('sales', 'from', 'to'));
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
