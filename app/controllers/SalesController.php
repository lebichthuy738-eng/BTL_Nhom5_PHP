<?php
/** MODULE D - Lịch sử đơn hàng và hóa đơn in K80. */
class SalesController extends Controller
{
    public function history(): void
    {
        $from = get('from') ?: date('Y-m-01');
        $to = get('to') ?: date('Y-m-d');
        $sales = Sale::history(Auth::isAdmin() ? null : Auth::id(), $from, $to, get('q'));
        $this->render('sales/history', compact('sales', 'from', 'to'));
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
