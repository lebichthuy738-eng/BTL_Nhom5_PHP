<?php
/** MODULE B - Quản lý sản phẩm (Admin: CRUD, Staff: chỉ xem). */
class ProductsController extends Controller
{
    private function filters(): array
    {
        return list_filters(['q', 'cat', 'status', 'supplier', 'stock', 'expiry', 'min_price', 'max_price']);
    }

    private function priceError(array $f): string
    {
        foreach (['min_price', 'max_price'] as $key) {
            if ($f[$key] !== '' && !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $f[$key])) {
                return 'Giá phải từ 0 đến 9.999.999.999,99 đồng và có tối đa hai chữ số thập phân.';
            }
        }
        if ($f['min_price'] !== '' && $f['max_price'] !== '' && (float) $f['min_price'] > (float) $f['max_price']) {
            return 'Giá tối thiểu phải nhỏ hơn hoặc bằng giá tối đa.';
        }
        return '';
    }

    public function index(): void
    {
        $filters = $this->filters();
        $error = $this->priceError($filters);
        $query = Product::listing($filters);
        if ($error !== '') $query->where('1=0');
        $page = $query->page();
        $this->render('products/index', [
            'filters' => $filters, 'error' => $error, 'page' => $page, 'items' => $page['rows'],
            'edit' => Auth::isAdmin() && get('id') !== '' ? Product::find((int) get('id')) : null,
            'categories' => Category::all(), 'suppliers' => Supplier::all(true), 'filterSuppliers' => Supplier::all(),
        ]);
    }

    public function export(): void
    {
        $filters = $this->filters();
        if ($this->priceError($filters) !== '') redirect('products/index', $filters);
        ListExport::product(Product::listing($filters)->rows());
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        $d = [
            'category_id' => (int) post('category_id'), 'supplier_id' => (int) post('supplier_id'),
            'barcode' => post('barcode'), 'name' => post('name'), 'unit' => post('unit', 'cái') ?: 'cái',
            'cost_price' => (float) post('cost_price'), 'sell_price' => (float) post('sell_price'),
            'stock' => (float) post('stock'), 'min_stock' => post('min_stock') === '' ? (float) Setting::get('low_stock_threshold', '5') : (float) post('min_stock'),
            'expiry_date' => post('expiry_date'), 'active' => post('active', '1') === '1' ? 1 : 0,
        ];
        $back = $id ? ['id' => $id] : [];
        if ($d['name'] === '' || $d['sell_price'] < 0 || $d['cost_price'] < 0 || $d['stock'] < 0 || $d['min_stock'] < 0) {
            flash('Thông tin sản phẩm chưa đầy đủ hoặc không hợp lệ', 'error');
            redirect('products/index', $back);
        }
        if ($d['barcode'] !== '' && Product::barcodeTaken($d['barcode'], $id)) {
            flash('Mã vạch đã được sử dụng', 'error');
            redirect('products/index', $back);
        }
        Product::save($id, $d);
        flash($id ? 'Đã cập nhật sản phẩm' : 'Đã thêm sản phẩm mới');
        redirect('products/index');
    }

    /** Ẩn / hiện sản phẩm (Soft Delete). */
    public function toggle(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $p = Product::find((int) post('id'));
        if ($p) {
            Product::setActive((int) $p['id'], $p['active'] ? 0 : 1);
            flash($p['active'] ? 'Đã ẩn sản phẩm khỏi giao diện bán hàng' : 'Đã hiển thị lại sản phẩm');
        }
        redirect('products/index');
    }

    /** AJAX: tìm sản phẩm theo mã vạch (dùng cho form nhập hàng và POS). */
    public function lookup(): void
    {
        $p = Product::findByBarcode(get('barcode'));
        $this->json($p ? ['found' => true, 'product' => $p] : ['found' => false]);
    }
}
