<?php
/** MODULE B - Quản lý sản phẩm (Admin: CRUD, Staff: chỉ xem). */
class ProductsController extends Controller
{
    public function index(): void
    {
        $edit = (Auth::isAdmin() && get('id') !== '') ? Product::find((int) get('id')) : null;
        $items = Product::search(get('q'), (int) get('cat'), get('status'));
        $this->render('products/index', [
            'items' => $items, 'edit' => $edit,
            'categories' => Category::all(), 'suppliers' => Supplier::all(true),
        ]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        $d = [
            'category_id' => (int) post('category_id'), 'supplier_id' => (int) post('supplier_id'),
            'barcode' => trim(post('barcode')), 'name' => trim(post('name')), 'unit' => trim(post('unit', 'cái')) ?: 'cái',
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

    /** Xuất danh sách sản phẩm theo bộ lọc đang chọn. */
    public function export(): void
    {
        $rows = [['Mã vạch', 'Tên sản phẩm', 'Danh mục', 'Nhà cung cấp', 'Đơn vị', 'Giá vốn', 'Giá bán', 'Tồn kho', 'Tồn tối thiểu', 'Hạn sử dụng', 'Trạng thái']];
        foreach (Product::search(get('q'), (int) get('cat'), get('status')) as $p) {
            $rows[] = [$p['barcode'], $p['name'], $p['category_name'], $p['supplier_name'], $p['unit'],
                (float) $p['cost_price'], (float) $p['sell_price'], (float) $p['stock'], (float) $p['min_stock'], $p['expiry_date'], $p['active'] ? 'Đang bán' : 'Đang ẩn'];
        }
        $name = 'san-pham-' . date('Ymd');
        if (Xlsx::available() && get('format') !== 'csv') Xlsx::download($name, 'Sản phẩm', $rows);
        Xlsx::csv($name, $rows);
    }

    /** AJAX: tìm sản phẩm theo mã vạch (dùng cho form nhập hàng và POS). */
    public function lookup(): void
    {
        $p = Product::findByBarcode(get('barcode'));
        $this->json($p ? ['found' => true, 'product' => $p] : ['found' => false]);
    }
}
