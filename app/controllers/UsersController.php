<?php
/** MODULE A - Quản lý tài khoản nhân viên (chỉ Admin). */
class UsersController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireAdmin();
    }

    public function index(): void
    {
        $edit = get('id') !== '' ? User::find((int) get('id')) : null;
        $this->render('users/index', ['users' => User::all(), 'edit' => $edit]);
    }

    public function save(): void
    {
        $this->requirePost();
        $id = (int) post('id');
        $d = ['name' => post('name'), 'username' => post('username'), 'password' => post('password'),
              'phone' => post('phone'), 'email' => post('email'), 'pin' => post('pin'),
              'question' => trim(post('question')), 'answer' => trim(post('answer'))];

        if ($d['name'] === '') {
            flash('Vui lòng nhập họ tên nhân viên', 'error');
            redirect('users/index', $id ? ['id' => $id] : []);
        }
        if ($d['pin'] !== '' && !preg_match('/^\d{6}$/', $d['pin'])) {
            flash('Mã PIN phải gồm đúng 6 chữ số', 'error');
            redirect('users/index', $id ? ['id' => $id] : []);
        }
        if ($d['question'] === '' || (!$id && $d['answer'] === '')) {
            flash('Vui lòng thiết lập câu hỏi và câu trả lời bảo mật', 'error');
            redirect('users/index', $id ? ['id' => $id] : []);
        }
        if (!$id && ($d['phone'] === '' || $d['email'] === '')) {
            flash('Vui lòng nhập số điện thoại và email nhân viên', 'error');
            redirect('users/index');
        }
        if (!$id && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            flash('Địa chỉ email không hợp lệ', 'error');
            redirect('users/index');
        }

        $oldUser = $id ? User::find($id) : null;
        if ($id && !$oldUser) {
            flash('Không tìm thấy tài khoản cần cập nhật', 'error');
            redirect('users/index');
        }
        if ($id === 0) {
            if ($d['username'] === '' || strlen($d['password']) < 6 || $d['pin'] === '') {
                flash('Cần nhập tên đăng nhập, mật khẩu (≥6 ký tự) và mã PIN khôi phục', 'error');
                redirect('users/index');
            }
            if (!User::isValidUsername($d['username'])) {
                flash('Tên đăng nhập chỉ gồm chữ, số và các ký tự _ . @ - (tối đa 50 ký tự)', 'error');
                redirect('users/index');
            }
            if (User::usernameTaken($d['username'])) {
                flash('Tên đăng nhập đã tồn tại.', 'error');
                redirect('users/index');
            }
            User::create($d);
            flash('Đã tạo tài khoản nhân viên');
        } else {
            if ($d['password'] !== '' && strlen($d['password']) < 6) {
                flash('Mật khẩu phải có ít nhất 6 ký tự', 'error');
                redirect('users/index', ['id' => $id]);
            }
            User::update($id, $d);
            flash('Đã cập nhật tài khoản');
        }
        redirect('users/index');
    }

    public function toggle(): void
    {
        $this->requirePost();
        $id = (int) post('id');
        $u = User::find($id);
        if ($u && $id !== Auth::id()) {
            User::setActive($id, $u['active'] ? 0 : 1);
            flash('Đã cập nhật trạng thái hoạt động');
        } else {
            flash('Không thể tự khóa tài khoản đang đăng nhập', 'error');
        }
        redirect('users/index');
    }

    public function delete(): void
    {
        $this->requirePost();
        $id = (int) post('id');
        if ($id === Auth::id()) {
            flash('Không thể xóa tài khoản đang đăng nhập', 'error');
        } elseif (User::hasTransactions($id)) {
            flash('Không thể xóa tài khoản này vì đã phát sinh dữ liệu giao dịch. Vui lòng chuyển sang trạng thái ngừng hoạt động.', 'error');
        } else {
            User::delete($id);
            flash('Đã xóa tài khoản');
        }
        redirect('users/index');
    }
}
