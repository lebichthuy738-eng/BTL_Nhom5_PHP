<?php
/** MODULE B - Danh mục sản phẩm (Admin: CRUD, Staff: chỉ xem). */
class CategoriesController extends Controller
{
    public function index(): void
    {
        $edit = (Auth::isAdmin() && get('id') !== '') ? Category::find((int) get('id')) : null;
        $this->render('categories/index', ['items' => Category::search(get('q')), 'edit' => $edit]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        if (post('name') === '') { flash('Vui lòng nhập tên danh mục', 'error'); redirect('categories/index'); }
        Category::save((int) post('id'), post('name'), post('description'));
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

    /** Export danh mục hiện có, áp dụng cùng từ khóa như trang danh sách. */
    public function export(): void
    {
        $rows = [['Tên danh mục', 'Mô tả', 'Số sản phẩm']];
        foreach (Category::search(get('q')) as $category) {
            $rows[] = [$category['name'], $category['description'], (int) $category['product_count']];
        }
        $filename = 'danh_sach_danh_muc';
        if (Xlsx::available() && get('format') !== 'csv') Xlsx::download($filename, 'Danh mục', $rows);
        Xlsx::csv($filename, $rows);
    }
}
