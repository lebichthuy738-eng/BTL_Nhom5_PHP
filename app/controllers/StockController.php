<?php
/** MODULE C - Tồn kho: danh sách, chi tiết, điều chỉnh, sửa ngưỡng/HSD, hoàn tác (Admin: ghi, Staff: chỉ xem). */
class StockController extends Controller
{
    /** DANH SÁCH tồn kho + lịch sử gần đây */
    public function index(): void
    {
        $this->render('stock/index', [
            'products' => Product::search(get('q'), 0, 'active'),
            'history'  => StockMovement::history(0, 30),
        ]);
    }

    /** XEM CHI TIẾT tồn kho của 1 sản phẩm */
    public function detail(): void
    {
        $p = Product::find((int) get('id'));
        if (!$p) { flash('Không tìm thấy sản phẩm', 'error'); redirect('stock/index'); }
        $this->render('stock/detail', [
            'p' => $p, 'sum' => StockMovement::summary((int) $p['id']), 'history' => StockMovement::history((int) $p['id'], 200),
            'batches' => Batch::forProduct((int) $p['id']), 'unbatched' => Batch::unbatched((int) $p['id']),
        ]);
    }

    /** THÊM biến động: điều chỉnh tồn kho thủ công (có lý do) */
    public function adjust(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $pid = (int) post('product_id');
        $delta = (float) post('delta');
        $reason = post('reason');
        $back = $pid && post('back') === 'detail' ? ['stock/detail', ['id' => $pid]] : ['stock/index', []];
        if (!Product::find($pid) || $delta == 0.0 || $reason === '') {
            flash('Cần chọn sản phẩm, nhập số lượng thay đổi (khác 0) và lý do điều chỉnh', 'error');
            redirect($back[0], $back[1]);
        }
        [$before, $after, $clamped] = StockMovement::apply($pid, 'adjustment', $delta, 'adjust', null, $reason);
        if ($clamped) flash('Tồn kho sau điều chỉnh nhỏ hơn 0 nên đã được đặt về 0. Sản phẩm đã hết hàng!', 'warning');
        else flash('Đã điều chỉnh tồn kho: ' . qty($before) . ' → ' . qty($after));
        redirect($back[0], $back[1]);
    }

    /** SỬA thông số kho của sản phẩm: tồn tối thiểu (HSD sửa theo từng lô, xem batchExpiry) */
    public function limits(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        $min = post('min_stock');
        if (!Product::find($id) || !is_numeric($min) || (float) $min < 0) {
            flash('Tồn kho tối thiểu không được nhỏ hơn 0', 'error');
            redirect('stock/detail', ['id' => $id]);
        }
        Database::exec('UPDATE products SET min_stock=? WHERE id=?', [(float) $min, $id]);
        flash('Đã cập nhật tồn kho tối thiểu');
        redirect('stock/detail', ['id' => $id]);
    }

    /** XÓA có kiểm soát: hoàn tác một dòng điều chỉnh (tạo dòng ngược dấu, không xóa nhật ký) */
    public function revert(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $m = StockMovement::find((int) post('movement_id'));
        try {
            StockMovement::revert((int) post('movement_id'));
            flash('Đã hoàn tác điều chỉnh tồn kho');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
        redirect('stock/detail', ['id' => (int) ($m['product_id'] ?? 0)]);
    }

    /** SỬA hạn sử dụng của một lô */
    public function batchExpiry(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $lot = Batch::find((int) post('item_id'));
        try {
            Batch::setExpiry((int) post('item_id'), post('expiry_date'));
            flash('Đã cập nhật hạn sử dụng của lô');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
        redirect('stock/detail', ['id' => (int) ($lot['product_id'] ?? 0)]);
    }

    /** XÓA (hủy) phần còn lại của một lô khỏi kho */
    public function batchDispose(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $lot = Batch::find((int) post('item_id'));
        try {
            $qty = Batch::dispose((int) post('item_id'), post('reason') ?: 'Hủy lô hết hạn / hư hỏng');
            flash('Đã hủy ' . qty($qty) . ' khỏi kho');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
        redirect('stock/detail', ['id' => (int) ($lot['product_id'] ?? 0)]);
    }
}
