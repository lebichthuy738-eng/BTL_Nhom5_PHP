<?php
/** MODULE B - Danh mục sản phẩm (Admin: CRUD + Ẩn/Hiện, Staff: chỉ xem & xuất). */
class CategoriesController extends Controller
{
    public function index(): void
    {
        $edit = null;
        if (Auth::isAdmin()) {
            $old = $_SESSION['old_category'] ?? null;
            unset($_SESSION['old_category']);
            if (get('id') !== '') {
                $edit = Category::find((int) get('id'));
                if ($edit && is_array($old) && (int) ($old['id'] ?? 0) === (int) $edit['id']) {
                    $edit = array_merge($edit, $old);
                }
            } elseif (is_array($old)) {
                $edit = $old;
            }
        }
        $this->render('categories/index', [
            'items' => Category::search(get('q'), get('status')),
            'edit'  => $edit,
        ]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        $d = [
            'id'          => $id,
            'name'        => post('name'),
            'description' => post('description'),
            'active'      => post('active', '1') === '1' ? 1 : 0,
        ];
        if ($err = Category::validate($d['name'], $id, $d['description'])) {
            $_SESSION['old_category'] = $d;
            flash($err, 'error');
            redirect('categories/index', $id ? ['id' => $id] : []);
        }
        Category::save($id, $d['name'], $d['description'], $d['active']);
        flash($id ? 'Đã cập nhật danh mục' : 'Đã thêm danh mục mới');
        redirect('categories/index');
    }

    /** Ẩn / hiện danh mục: danh mục ẩn không hiện khi thêm sản phẩm mới nhưng sản phẩm cũ giữ nguyên. */
    public function toggle(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $c = Category::find((int) post('id'));
        if ($c) {
            Category::setActive((int) $c['id'], $c['active'] ? 0 : 1);
            flash($c['active'] ? 'Đã ẩn danh mục khỏi danh sách chọn sản phẩm mới' : 'Đã hiển thị lại danh mục');
        }
        $back = array_filter(['q' => get('q'), 'status' => get('status')], static fn($v) => $v !== '');
        redirect('categories/index', $back);
    }

    public function delete(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        if (Category::productCount($id) > 0) {
            flash('Không thể xóa danh mục vì còn sản phẩm đang sử dụng. Bạn có thể bấm "Ẩn" để ngừng dùng cho sản phẩm mới.', 'error');
        } else {
            Category::delete($id);
            flash('Đã xóa danh mục');
        }
        redirect('categories/index');
    }

    /** Export danh mục hiện có, áp dụng cùng từ khóa và trạng thái như trang danh sách. */
    public function export(): void
    {
        $rows = [['Tên danh mục', 'Mô tả', 'Số sản phẩm', 'Trạng thái']];
        foreach (Category::search(get('q'), get('status')) as $category) {
            $rows[] = [
                Category::safeCell($category['name']),
                Category::safeCell($category['description']),
                (int) $category['product_count'],
                $category['active'] ? 'Hoạt động' : 'Đã ẩn',
            ];
        }
        $filename = 'danh_sach_danh_muc';
        if (Xlsx::available() && get('format') !== 'csv') Xlsx::download($filename, 'Danh mục', $rows);
        Xlsx::csv($filename, $rows);
    }
}
