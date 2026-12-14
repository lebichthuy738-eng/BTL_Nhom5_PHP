<?php
/** MODULE B - Nhà cung cấp (Admin: CRUD, Staff: chỉ xem & xuất). */
class SuppliersController extends Controller
{
    public function index(): void
    {
        $edit = null;
        if (Auth::isAdmin()) {
            $old = $_SESSION['old_supplier'] ?? null;
            unset($_SESSION['old_supplier']);
            if (get('id') !== '') {
                $edit = Supplier::find((int) get('id'));
                if ($edit && is_array($old) && (int) ($old['id'] ?? 0) === (int) $edit['id']) {
                    $edit = array_merge($edit, $old);
                }
            } elseif (is_array($old)) {
                $edit = $old;
            }
        }
        $this->render('suppliers/index', [
            'items' => Supplier::search(get('q'), get('status')),
            'edit'  => $edit,
        ]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        $d = [
            'id'             => $id,
            'name'           => post('name'),
            'contact_person' => post('contact_person'),
            'phone'          => post('phone'),
            'email'          => post('email'),
            'address'        => post('address'),
            'notes'          => post('notes'),
            'active'         => isset($_POST['active']) ? 1 : 0,
        ];
        if ($err = Supplier::validate($d, $id)) {
            $_SESSION['old_supplier'] = $d;
            flash($err, 'error');
            redirect('suppliers/index', $id ? ['id' => $id] : []);
        }
        Supplier::save($id, $d);
        flash($id ? 'Đã cập nhật nhà cung cấp' : 'Đã thêm nhà cung cấp mới');
        redirect('suppliers/index');
    }

    public function delete(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        if (Supplier::hasPurchases($id)) {
            flash('Không thể xóa nhà cung cấp đã có lịch sử nhập hàng. Hãy chỉnh sửa và bỏ chọn "Đang hoạt động".', 'error');
        } elseif (Supplier::productCount($id) > 0) {
            flash('Không thể xóa nhà cung cấp vì còn sản phẩm đang liên kết. Hãy chỉnh sửa và bỏ chọn "Đang hoạt động".', 'error');
        } else {
            Supplier::delete($id);
            flash('Đã xóa nhà cung cấp');
        }
        redirect('suppliers/index');
    }

    /** Export nhà cung cấp hiện có, áp dụng cùng từ khóa và trạng thái như trang danh sách. */
    public function export(): void
    {
        $rows = [['Tên nhà cung cấp', 'Người liên hệ', 'Điện thoại', 'Email', 'Địa chỉ', 'Ghi chú', 'Trạng thái']];
        foreach (Supplier::search(get('q'), get('status')) as $supplier) {
            $rows[] = [
                Supplier::safeCell($supplier['name']),
                Supplier::safeCell($supplier['contact_person']),
                Supplier::safeCell($supplier['phone']),
                Supplier::safeCell($supplier['email']),
                Supplier::safeCell($supplier['address']),
                Supplier::safeCell($supplier['notes']),
                $supplier['active'] ? 'Hoạt động' : 'Ngừng hoạt động',
            ];
        }
        $filename = 'danh_sach_nha_cung_cap';
        if (Xlsx::available() && get('format') !== 'csv') Xlsx::download($filename, 'Nhà cung cấp', $rows);
        Xlsx::csv($filename, $rows);
    }
}
