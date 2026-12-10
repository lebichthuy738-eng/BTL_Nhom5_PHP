<?php
/** MODULE D - Lịch sử đơn hàng và hóa đơn in K80. */
class SalesController extends Controller
{
    private function filters(): array
    {
        $filters = list_filters(['from', 'to', 'q', 'method']);
        $filters['from'] = $filters['from'] ?: date('Y-m-01');
        $filters['to'] = $filters['to'] ?: date('Y-m-d');
        return $filters;
    }

    private function listing(array $f): ListQuery
    {
        return Sale::listing(Auth::isAdmin() ? null : Auth::id(), $f['from'], $f['to'], $f['q'], $f['method']);
    }

    public function history(): void
    {
        $filters = $this->filters();
        $page = $this->listing($filters)->page('', ', COALESCE(SUM(s.total),0) AS amount');
        $this->render('sales/history', ['filters' => $filters, 'sales' => $page['rows'], 'page' => $page,
            'from' => $filters['from'], 'to' => $filters['to']]);
    }

    public function export(): void
    {
        ListExport::sale($this->listing($this->filters())->rows());
    }

    public function detail(): void
    {
        $s = $this->mine((int) get('id'));
        $this->render('sales/detail', ['s' => $s, 'items' => Sale::items((int) $s['id'])]);
    }

    /** Hóa đơn khổ K80: mở cửa sổ in, người dùng có thể in nhiệt hoặc "Lưu thành PDF". */
    public function invoice(): void
    {
        $s = $this->mine((int) get('id'));
        $this->render('sales/invoice', ['s' => $s, 'items' => Sale::items((int) $s['id']), 'autoprint' => get('print', '1') === '1'], false);
    }

    private function mine(int $id): array
    {
        $s = Sale::find($id);
        if (!$s || (!Auth::isAdmin() && (int) $s['user_id'] !== Auth::id())) {
            http_response_code(404);
            exit('Không tìm thấy hóa đơn');
        }
        return $s;
    }
}
