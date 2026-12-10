<?php
/** MODULE C - Nhập hàng: danh sách, xem chi tiết, thêm, sửa, hủy phiếu (Admin: ghi, Staff: chỉ xem). */
class PurchasesController extends Controller
{
    /** DANH SÁCH + lọc theo ngày / nhà cung cấp / trạng thái */
    private function filters(): array
    {
        return list_filters(['from', 'to', 'supplier', 'status', 'q']);
    }

    public function index(): void
    {
        $filters = $this->filters();
        $page = Purchase::listing($filters)->page();
        $this->render('purchases/index', ['orders' => $page['rows'], 'page' => $page,
            'filters' => $filters, 'suppliers' => Supplier::all()]);
    }

    public function export(): void
    {
        ListExport::purchase(Purchase::listing($this->filters())->rows());
    }

    public function view(): void
    {
        $o = Purchase::find((int) get('id'));
        if (!$o) {
            flash('Không tìm thấy phiếu nhập', 'error');
            redirect('purchases/index');
        }
        $this->render('purchases/view', ['o' => $o, 'items' => Purchase::items((int) $o['id'])]);
    }

    /** THÊM - form lập phiếu */
    public function create(): void
    {
        Auth::requireAdmin();
        $this->render('purchases/create', [
            'suppliers' => Supplier::all(true), 'categories' => Category::all(),
            'prefill'   => get('barcode'),   // đi từ trang Cảnh báo sang: tự điền sản phẩm cần nhập
        ]);
    }

    /** THÊM - lưu phiếu */
    public function store(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $supplier = (int) post('supplier_id');
        if (!$supplier) {
            flash('Vui lòng chọn nhà cung cấp', 'error');
            redirect('purchases/create');
        }

        $lines = [];
        foreach (($_POST['items'] ?? []) as $it) {
            $pid = (int) ($it['product_id'] ?? 0);
            $barcode = trim($it['barcode'] ?? '');
            $qty = (float) ($it['qty'] ?? 0);
            $cost = (float) ($it['cost'] ?? 0);
            if ($barcode === '' && !$pid) continue;
            if ($qty <= 0 || $cost < 0) {
                flash('Mỗi dòng cần có số lượng > 0 và giá nhập hợp lệ', 'error');
                redirect('purchases/create');
            }

            if (!$pid) {
                // sản phẩm chưa tồn tại -> tạo mới ngay trong phiếu
                $existing = Product::findByBarcode($barcode);
                if ($existing) {
                    $pid = (int) $existing['id'];
                } elseif (trim($it['new_name'] ?? '') === '') {
                    flash("Mã vạch $barcode chưa có trong hệ thống, hãy nhập tên sản phẩm mới", 'error');
                    redirect('purchases/create');
                } else {
                    $pid = Product::save(0, [
                        'category_id' => (int) ($it['new_category'] ?? 0), 'supplier_id' => $supplier, 'barcode' => $barcode,
                        'name' => trim($it['new_name']), 'unit' => trim($it['new_unit'] ?? '') ?: 'cái',
                        'cost_price' => $cost, 'sell_price' => (float) ($it['sell'] ?? 0), 'stock' => 0,
                        'min_stock' => (float) Setting::get('low_stock_threshold', '5'),
                        'expiry_date' => $it['expiry'] ?? '', 'active' => 1,
                    ]);
                }
            }
            $lines[] = ['product_id' => $pid, 'qty' => $qty, 'cost' => $cost, 'sell' => (float) ($it['sell'] ?? 0), 'expiry' => $it['expiry'] ?? ''];
        }
        if (!$lines) {
            flash('Phiếu nhập chưa có sản phẩm nào', 'error');
            redirect('purchases/create');
        }

        $id = Purchase::create($supplier, $lines, post('note'), isset($_POST['update_cost']));
        flash('Nhập hàng thành công, tồn kho đã được cập nhật');
        redirect('purchases/view', ['id' => $id]);
    }

    /** SỬA - form */
    public function edit(): void
    {
        Auth::requireAdmin();
        $o = Purchase::find((int) get('id'));
        if (!$o || $o['status'] === 'cancelled') {
            flash('Phiếu không tồn tại hoặc đã hủy, không thể sửa', 'error');
            redirect('purchases/index');
        }
        $this->render('purchases/edit', ['o' => $o, 'items' => Purchase::items((int) $o['id']), 'suppliers' => Supplier::all()]);
    }

    /** SỬA - lưu */
    public function update(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        $lines = [];
        foreach (($_POST['lines'] ?? []) as $itemId => $l) {
            $qty = (float) ($l['qty'] ?? 0);
            $cost = (float) ($l['cost'] ?? 0);
            if ($qty <= 0 || $cost < 0) {
                flash('Số lượng phải > 0 và giá nhập không âm', 'error');
                redirect('purchases/edit', ['id' => $id]);
            }
            $lines[(int) $itemId] = ['qty' => $qty, 'cost' => $cost, 'expiry' => trim($l['expiry'] ?? '')];
        }
        try {
            Purchase::update($id, (int) post('supplier_id'), post('note'), $lines);
            flash('Đã cập nhật phiếu nhập và điều chỉnh tồn kho tương ứng');
            redirect('purchases/view', ['id' => $id]);
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
            redirect('purchases/edit', ['id' => $id]);
        }
    }

    /** XÓA - hủy phiếu, hoàn lại tồn kho */
    public function cancel(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        if (post('reason') === '') {
            flash('Vui lòng nhập lý do hủy phiếu', 'error');
            redirect('purchases/view', ['id' => $id]);
        }
        try {
            Purchase::cancel($id, post('reason'));
            flash('Đã hủy phiếu nhập và hoàn lại tồn kho');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
        redirect('purchases/view', ['id' => $id]);
    }
}
