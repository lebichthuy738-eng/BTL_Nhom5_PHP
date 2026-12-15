<?php
/** MODULE B - Danh mục sản phẩm (Admin: CRUD, Staff: chỉ xem & xuất). */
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
            'items' => Category::search(get('q')),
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
        ];
        if ($err = Category::validate($d['name'], $id, $d['description'])) {
            $_SESSION['old_category'] = $d;
            flash($err, 'error');
            redirect('categories/index', $id ? ['id' => $id] : []);
        }
        Category::save($id, $d['name'], $d['description']);
        flash($id ? 'Đã cập nhật danh mục' : 'Đã thêm danh mục mới');
        redirect('categories/index');
    }

    public function delete(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int) post('id');
        if (Category::productCount($id) > 0) {
            flash('Không thể xóa danh mục vì còn sản phẩm đang sử dụng.', 'error');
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
            $rows[] = [
                Category::safeCell($category['name']),
                Category::safeCell($category['description']),
                (int) $category['product_count'],
            ];
        }
        $filename = 'danh_sach_danh_muc';
        if (Xlsx::available() && get('format') !== 'csv') Xlsx::download($filename, 'Danh mục', $rows);
        Xlsx::csv($filename, $rows);
    }
}
