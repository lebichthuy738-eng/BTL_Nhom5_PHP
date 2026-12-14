<?php
/** MODULE B - Quản lý sản phẩm (Admin: CRUD + Ẩn/Hiện, Staff: chỉ xem & xuất). */
class ProductsController extends Controller
{
    public function index(): void
    {
        $edit = null;
        if (Auth::isAdmin()) {
            $old = $_SESSION['old_product'] ?? null;
            unset($_SESSION['old_product']);
            if (get('id') !== '') {
                $edit = Product::find((int) get('id'));
                if ($edit && is_array($old) && (int) ($old['id'] ?? 0) === (int) $edit['id']) {
                    $edit = array_merge($edit, $old);
                }
            } elseif (is_array($old)) {
                $edit = $old;
            }
        }
        $keepCat = !empty($edit['id']) ? (int) ($edit['category_id'] ?? 0) : 0;
        $keepSup = !empty($edit['id']) ? (int) ($edit['supplier_id'] ?? 0) : 0;
        $this->render('products/index', [
            'items'            => Product::search(get('q'), (int) get('cat'), get('status')),
            'edit'             => $edit,
            'filterCategories' => Category::all(false),
            'categories'       => Category::forForm($keepCat),
            'suppliers'        => Supplier::forForm($keepSup),
            'batchInfo'        => !empty($edit['id']) ? Product::openBatchSummary((int) $edit['id']) : ['count' => 0, 'lot' => null],
        ]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        $raw = [
            'id'          => $id,
            'category_id' => post('category_id'),
            'supplier_id' => post('supplier_id'),
            'barcode'     => post('barcode'),
            'name'        => post('name'),
            'unit'        => post('unit', 'cái') ?: 'cái',
            'cost_price'  => post('cost_price', '0'),
            'sell_price'  => post('sell_price'),
            'stock'       => post('stock', '0'),
            'min_stock'   => post('min_stock'),
            'expiry_date' => post('expiry_date'),
            'active'      => post('active', '1') === '1' ? 1 : 0,
        ];
        if ($err = Product::validate($raw, $id)) {
            $_SESSION['old_product'] = $raw;
            flash($err, 'error');
            redirect('products/index', $id ? ['id' => $id] : []);
        }
        $d = [
            'category_id' => (int) $raw['category_id'],
            'supplier_id' => (int) $raw['supplier_id'],
            'barcode'     => $raw['barcode'],
            'name'        => $raw['name'],
            'unit'        => $raw['unit'],
            'cost_price'  => $raw['cost_price'] === '' ? 0.0 : (float) $raw['cost_price'],
            'sell_price'  => (float) $raw['sell_price'],
            'stock'       => $raw['stock'] === '' ? 0.0 : (float) $raw['stock'],
            'min_stock'   => $raw['min_stock'] === '' ? (float) Setting::get('low_stock_threshold', '5') : (float) $raw['min_stock'],
            'expiry_date' => $raw['expiry_date'],
            'active'      => $raw['active'],
        ];
        Product::save($id, $d);
        $msg = $id ? 'Đã cập nhật sản phẩm' : 'Đã thêm sản phẩm mới';
        if ($d['sell_price'] < $d['cost_price']) {
            flash($msg . ' (Lưu ý: Giá bán đang thấp hơn giá vốn)', 'warning');
        } else {
            flash($msg);
        }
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
        $back = array_filter(['q' => get('q'), 'cat' => get('cat'), 'status' => get('status')], static fn($v) => $v !== '');
        redirect('products/index', $back);
    }

    /** Export danh sách sản phẩm theo đúng bộ lọc (q, cat, status) đang xem. */
    public function export(): void
    {
        $rows = [[
            'Mã vạch', 'Tên sản phẩm', 'Danh mục', 'Nhà cung cấp', 'Đơn vị tính',
            'Giá vốn', 'Giá bán', 'Tồn kho', 'Tồn tối thiểu', 'Hạn sử dụng', 'Trạng thái',
        ]];
        foreach (Product::search(get('q'), (int) get('cat'), get('status')) as $p) {
            $rows[] = [
                Product::safeCell($p['barcode']),
                Product::safeCell($p['name']),
                Product::safeCell($p['category_name']),
                Product::safeCell($p['supplier_name']),
                Product::safeCell($p['unit']),
                (float) $p['cost_price'],
                (float) $p['sell_price'],
                (float) $p['stock'],
                (float) $p['min_stock'],
                $p['expiry_date'] ? date_vn($p['expiry_date']) : '',
                $p['active'] ? 'Đang bán' : 'Đã ẩn',
            ];
        }
        $filename = 'danh_sach_san_pham';
        if (Xlsx::available() && get('format') !== 'csv') Xlsx::download($filename, 'Sản phẩm', $rows);
        Xlsx::csv($filename, $rows);
    }

    /** AJAX: sinh mã vạch nội bộ 13 số cho hàng rời không có mã nhà sản xuất. */
    public function generateBarcode(): void
    {
        Auth::requireAdmin();
        $this->json(['barcode' => Product::generateBarcode()]);
    }

    /** AJAX: tìm sản phẩm theo mã vạch (dùng cho form nhập hàng và POS). */
    public function lookup(): void
    {
        $code = get('barcode');
        if ($code === '') $this->json(['found' => false]);
        $p = Product::findByBarcode($code);
        $this->json($p ? ['found' => true, 'product' => $p] : ['found' => false]);
    }
}
