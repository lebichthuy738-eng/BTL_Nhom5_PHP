<?php
/** MODULE B - Nhà cung cấp. */
class SuppliersController extends Controller
{
    public function index(): void
    {
        $edit = (Auth::isAdmin() && get('id') !== '') ? Supplier::find((int) get('id')) : null;
        $this->render('suppliers/index', ['items' => Supplier::search(get('q'), get('status')), 'edit' => $edit]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        if (post('name') === '') { flash('Vui lòng nhập tên nhà cung cấp', 'error'); redirect('suppliers/index'); }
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

    /** Export nhà cung cấp hiện có, áp dụng cùng từ khóa và trạng thái như trang danh sách. */
    public function export(): void
    {
        $rows = [['Tên nhà cung cấp', 'Người liên hệ', 'Đi��n thoại', 'Email', 'Địa chỉ', 'Ghi chú', 'Trạng thái']];
        foreach (Supplier::search(get('q'), get('status')) as $supplier) {
            $rows[] = [
                $supplier['name'], $supplier['contact_person'], $supplier['phone'], $supplier['email'],
                $supplier['address'], $supplier['notes'], $supplier['active'] ? 'Hoạt động' : 'Ngừng hoạt động',
            ];
        }
        $filename = 'danh_sach_nha_cung_cap';
        if (Xlsx::available() && get('format') !== 'csv') Xlsx::download($filename, 'Nhà cung cấp', $rows);
        Xlsx::csv($filename, $rows);
    }
}
