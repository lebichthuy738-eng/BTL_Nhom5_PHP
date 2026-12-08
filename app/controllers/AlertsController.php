<?php
/** MODULE C - Cảnh báo: xem, lọc và xử lý ngay (nhập thêm / sửa ngưỡng / sửa HSD / hủy hàng hết hạn). */
class AlertsController extends Controller
{
    public function index(): void
    {
        $type = in_array(get('type'), ['low', 'expiring'], true) ? get('type') : '';
        $this->render('alerts/index', [
            'type' => $type,
            'low' => $type === 'expiring' ? [] : Alert::lowStock(),
            'expiring' => $type === 'low' ? [] : Alert::expiring(),
            'counts' => ['low' => count(Alert::lowStock()), 'exp' => count(Alert::expiring())],
        ]);
    }

    /** SỬA ngưỡng tồn tối thiểu ngay tại cảnh báo */
    public function updateMin(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $min = post('min_stock');
        if (!Product::find((int) post('id')) || !is_numeric($min) || (float) $min < 0) {
            flash('Tồn kho tối thiểu không hợp lệ', 'error');
        } else {
            Database::exec('UPDATE products SET min_stock=? WHERE id=?', [(float) $min, (int) post('id')]);
            flash('Đã cập nhật tồn kho tối thiểu');
        }
        redirect('alerts/index', ['type' => get('type')]);
    }

    /** SỬA hạn sử dụng của MỘT LÔ (khi nhập sai HSD) */
    public function updateExpiry(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        try {
            Batch::setExpiry((int) post('item_id'), post('expiry_date'));
            flash('Đã cập nhật hạn sử dụng của lô');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
        redirect('alerts/index', ['type' => get('type')]);
    }

    /** XÓA lô hết hạn khỏi kho: chỉ trừ đúng số còn lại của lô đó, có ghi lịch sử kho */
    public function dispose(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        try {
            $lot = Batch::find((int) post('item_id'));
            $qty = Batch::dispose((int) post('item_id'));
            flash('Đã hủy ' . qty($qty) . ' ' . ($lot['unit'] ?? '') . ' "' . ($lot['name'] ?? '') . '" của lô ' . ($lot['order_code'] ?? '') . ' khỏi kho');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
        redirect('alerts/index', ['type' => get('type')]);
    }
}
