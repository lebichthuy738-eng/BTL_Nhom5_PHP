<?php
/** MODULE B - Danh mục sản phẩm (Admin: CRUD, Staff: chỉ xem). */
class CategoriesController extends Controller
{
    public function index(): void
    {
        $edit = (Auth::isAdmin() && get('id') !== '') ? Category::find((int) get('id')) : null;
        $this->render('categories/index', [
            'items' => Category::search(get('q')),
            'edit' => $edit,
        ]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        if (trim(post('name')) === '') { flash('Vui lòng nhập tên danh mục', 'error'); redirect('categories/index'); }
        Category::save((int) post('id'), trim(post('name')), trim(post('description')));
        flash('Đã lưu danh mục');
        redirect('categories/index');
    }

    public function delete(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        if (Category::productCount($id) > 0) {
            flash('Không thể xóa danh mục vì còn sản phẩm đang sử dụng', 'error');
        } else {
            Category::delete($id);
            flash('Đã xóa danh mục');
        }
        redirect('categories/index');
    }

    /** Xuất danh sách danh mục đang hiển thị (có áp dụng từ khóa tìm kiếm). */
    public function export(): void
    {
        $rows = [['Tên danh mục', 'Mô tả', 'Số sản phẩm']];
        foreach (Category::search(get('q')) as $c) {
            $rows[] = [$c['name'], $c['description'], (int) $c['product_count']];
        }
        $name = 'danh-muc-' . date('Ymd');
        if (Xlsx::available() && get('format') !== 'csv') Xlsx::download($name, 'Danh mục', $rows);
        Xlsx::csv($name, $rows);
    }
}
