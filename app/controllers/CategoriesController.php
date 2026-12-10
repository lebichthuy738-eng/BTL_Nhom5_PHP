<?php
/** MODULE B - Danh mục sản phẩm (Admin: CRUD, Staff: chỉ xem). */
class CategoriesController extends Controller
{
    public function index(): void
    {
        $edit = Auth::isAdmin() && get('id') !== '' ? Category::find((int) get('id')) : null;
        $filters = list_filters(['q']);
        $page = Category::listing($filters['q'])->page();
        $this->render('categories/index', ['filters' => $filters, 'page' => $page, 'items' => $page['rows'], 'edit' => $edit]);
    }

    public function export(): void
    {
        $filters = list_filters(['q']);
        ListExport::category(Category::listing($filters['q'])->rows());
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        if (post('name') === '') {
            flash('Vui lòng nhập tên danh mục', 'error');
            redirect('categories/index');
        }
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

}
