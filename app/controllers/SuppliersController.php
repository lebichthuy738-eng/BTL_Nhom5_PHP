<?php
/** MODULE B - Nhà cung cấp. */
class SuppliersController extends Controller
{
    public function index(): void
    {
        $edit = (Auth::isAdmin() && get('id') !== '') ? Supplier::find((int) get('id')) : null;
        $this->render('suppliers/index', [
            'items' => Supplier::search(get('q'), get('status')),
            'edit' => $edit,
        ]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        $name = trim(post('name'));
        if ($name === '') { flash('Vui lòng nhập tên nhà cung cấp', 'error'); redirect('suppliers/index'); }
        if (Supplier::nameTaken($name, $id)) { flash('Tên nhà cung cấp đã được sử dụng', 'error'); redirect('suppliers/index', $id ? ['id' => $id] : []); }
        Supplier::save($id, [
            'name' => $name, 'contact_person' => post('contact_person'), 'phone' => post('phone'),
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

    /** Xuất danh sách nhà cung cấp theo từ khóa và trạng thái đang lọc. */
    public function export(): void
    {
        $rows = [['Tên nhà cung cấp', 'Người liên hệ', 'Điện thoại', 'Email', 'Địa chỉ', 'Ghi chú', 'Trạng thái']];
        foreach (Supplier::search(get('q'), get('status')) as $s) {
            $rows[] = [$s['name'], $s['contact_person'], $s['phone'], $s['email'], $s['address'], $s['notes'], $s['active'] ? 'Hoạt động' : 'Ngừng'];
        }
        $name = 'nha-cung-cap-' . date('Ymd');
        if (Xlsx::available() && get('format') !== 'csv') Xlsx::download($name, 'Nhà cung cấp', $rows);
        Xlsx::csv($name, $rows);
    }
}
