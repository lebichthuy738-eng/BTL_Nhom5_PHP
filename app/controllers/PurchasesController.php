<?php
/** MODULE C - Nhập hàng: danh sách, xem chi tiết, thêm, sửa, hủy phiếu (Admin: ghi, Staff: chỉ xem). */
class PurchasesController extends Controller
{
    /** DANH SÁCH + lọc theo ngày / nhà cung cấp / trạng thái */
    public function index(): void
    {
        $this->render('purchases/index', [
            'orders'    => Purchase::list(get('from'), get('to'), (int) get('supplier'), get('status')),
            'suppliers' => Supplier::all(),
        ]);
    }

    /** XEM CHI TIẾT */
    public function view(): void
    {
        $o = Purchase::find((int) get('id'));
        if (!$o) { flash('Không tìm thấy phiếu nhập', 'error'); redirect('purchases/index'); }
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
        if (!$supplier || !Supplier::exists($supplier)) { flash('Vui lòng chọn nhà cung cấp hợp lệ', 'error'); redirect('purchases/create'); }

        $submittedItems = $_POST['items'] ?? [];
        if (!is_array($submittedItems)) {
            flash('Danh sách sản phẩm nhập không hợp lệ', 'error');
            redirect('purchases/create');
        }
        $validatedItems = [];
        foreach ($submittedItems as $it) {
            if (!is_array($it)) {
                flash('Thông tin sản phẩm nhập không hợp lệ', 'error');
                redirect('purchases/create');
            }
            $pid = (int) ($it['product_id'] ?? 0);
            $barcode = trim((string) ($it['barcode'] ?? ''));
            if ($barcode === '') {
                flash('Mỗi dòng nhập phải có mã vạch sản phẩm', 'error');
                redirect('purchases/create');
            }
            if ($pid && !Product::find($pid)) {
                flash('Không tìm thấy sản phẩm trong dòng nhập', 'error');
                redirect('purchases/create');
            }

            $qtyRaw = trim((string) ($it['qty'] ?? ''));
            $costRaw = trim((string) ($it['cost'] ?? ''));
            $sellRaw = trim((string) ($it['sell'] ?? ''));
            if ($qtyRaw === '' || $costRaw === '' || $sellRaw === '' ||
                !is_numeric($qtyRaw) || !is_numeric($costRaw) || !is_numeric($sellRaw)) {
                flash('Vui lòng nhập đầy đủ số lượng, giá nhập và giá bán cho mọi sản phẩm', 'error');
                redirect('purchases/create');
            }
            $qty = (float) $qtyRaw;
            $cost = (float) $costRaw;
            $sell = (float) $sellRaw;
            $expiry = trim((string) ($it['expiry'] ?? ''));
            if ($qty <= 0 || $cost < 0 || $sell <= 0) {
                flash('Số lượng phải lớn hơn 0, giá nhập không âm và giá bán phải lớn hơn 0', 'error');
                redirect('purchases/create');
            }
            if (!$this->isValidExpiry($expiry)) {
                flash('Vui lòng nhập hạn sử dụng hợp lệ cho mọi sản phẩm', 'error');
                redirect('purchases/create');
            }
            $it['product_id'] = $pid;
            $it['barcode'] = $barcode;
            $it['qty'] = $qty;
            $it['cost'] = $cost;
            $it['sell'] = $sell;
            $it['expiry'] = $expiry;
            $validatedItems[] = $it;
        }

        $lines = [];
        foreach ($validatedItems as $it) {
            $pid = (int) ($it['product_id'] ?? 0);
            $barcode = trim($it['barcode'] ?? '');
            $qty = (float) ($it['qty'] ?? 0);
            $cost = (float) ($it['cost'] ?? 0);

            if (!$pid) {   // sản phẩm chưa tồn tại -> tạo mới ngay trong phiếu
                $existing = Product::findByBarcode($barcode);
                if ($existing) {
                    $pid = (int) $existing['id'];
                } elseif (trim($it['new_name'] ?? '') === '') {
                    flash("Mã vạch $barcode chưa có trong hệ thống, hãy nhập tên sản phẩm mới", 'error'); redirect('purchases/create');
                } else {
                    $newName = trim($it['new_name']);
                    $newProduct = [
                        'category_id' => (int) ($it['new_category'] ?? 0),
                        'supplier_id' => $supplier,
                        'barcode' => $barcode,
                        'name' => $newName,
                        'unit' => trim((string) ($it['new_unit'] ?? '')),
                        'cost_price' => $cost,
                        'sell_price' => (float) $it['sell'],
                        'stock' => 0,
                        'min_stock' => Setting::get('low_stock_threshold', '5'),
                        'expiry_date' => $it['expiry'],
                        'active' => 1,
                    ];
                    if ($err = Product::validate($newProduct)) {
                        flash($err, 'error');
                        redirect('purchases/create');
                    }
                    $pid = Product::save(0, $newProduct);
                }
            }
            $lines[] = ['product_id' => $pid, 'qty' => $qty, 'cost' => $cost, 'sell' => (float) $it['sell'], 'expiry' => $it['expiry']];
        }
        if (!$lines) { flash('Phiếu nhập chưa có sản phẩm nào', 'error'); redirect('purchases/create'); }

        $id = Purchase::create($supplier, $lines, post('note'), isset($_POST['update_cost']));
        flash('Nhập hàng thành công, tồn kho đã được cập nhật');
        redirect('purchases/view', ['id' => $id]);
    }

    /** SỬA - form */
    public function edit(): void
    {
        Auth::requireAdmin();
        $o = Purchase::find((int) get('id'));
        if (!$o || $o['status'] === 'cancelled') { flash('Phiếu không tồn tại hoặc đã hủy, không thể sửa', 'error'); redirect('purchases/index'); }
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
            $qty = (float) ($l['qty'] ?? 0); $cost = (float) ($l['cost'] ?? 0);
            if ($qty <= 0 || $cost < 0) { flash('Số lượng phải > 0 và giá nhập không âm', 'error'); redirect('purchases/edit', ['id' => $id]); }
            $expiry = trim($l['expiry'] ?? '');
            if (!$this->isValidExpiry($expiry)) {
                flash('Vui lòng nhập hạn sử dụng hợp lệ cho mọi sản phẩm', 'error');
                redirect('purchases/edit', ['id' => $id]);
            }
            $lines[(int) $itemId] = ['qty' => $qty, 'cost' => $cost, 'expiry' => $expiry];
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
        if (post('reason') === '') { flash('Vui lòng nhập lý do hủy phiếu', 'error'); redirect('purchases/view', ['id' => $id]); }
        try {
            Purchase::cancel($id, post('reason'));
            flash('Đã hủy phiếu nhập và hoàn lại tồn kho');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
        redirect('purchases/view', ['id' => $id]);
    }

    private function isValidExpiry(string $expiry): bool
    {
        $date = DateTime::createFromFormat('!Y-m-d', $expiry);
        return $date !== false && $date->format('Y-m-d') === $expiry;
    }
}
