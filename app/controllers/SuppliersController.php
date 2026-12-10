<?php
/** MODULE B - Nhà cung cấp. */
class SuppliersController extends Controller
{
    public function index(): void
    {
        $edit = Auth::isAdmin() && get('id') !== '' ? Supplier::find((int) get('id')) : null;
        $filters = list_filters(['q', 'status']);
        $page = Supplier::listing($filters['q'], $filters['status'])->page();
        $this->render('suppliers/index', ['filters' => $filters, 'page' => $page, 'items' => $page['rows'], 'edit' => $edit]);
    }

    public function export(): void
    {
        $filters = list_filters(['q', 'status']);
        ListExport::supplier(Supplier::listing($filters['q'], $filters['status'])->rows());
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        if (post('name') === '') {
            flash('Vui lòng nhập tên nhà cung cấp', 'error');
            redirect('suppliers/index');
        }
        Supplier::save($id, [
            'name' => post('name'), 'contact_person' => post('contact_person'), 'phone' => post('phone'),
            'email' => post('email'), 'address' => post('address'), 'notes' => post('notes'),
            'active' => isset($_POST['active']) ? 1 : 0,
        ]);
        flash('Đã lưu nhà cung cấp');
        redirect('suppliers/index');
    }

    public function delete(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        if (Supplier::hasPurchases($id)) {
            flash('Không thể xóa nhà cung cấp đã có lịch sử nhập hàng. Hãy chỉnh sửa và bỏ chọn "Đang hoạt động".', 'error');
        } else {
            Supplier::delete($id);
            flash('Đã xóa nhà cung cấp');
        }
        redirect('suppliers/index');
    }

}
