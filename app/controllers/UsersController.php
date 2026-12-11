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

        $oldUser = $id ? User::find($id) : null;
        if ($id && !$oldUser) {
            flash('Không tìm thấy tài khoản cần cập nhật', 'error');
            redirect('users/index');
        }
        $uploadedAvatar = $this->storeAvatarUpload();
        $d['avatar_path'] = $uploadedAvatar ?? ($oldUser['avatar_path'] ?? null);

        if ($id === 0) {
            if ($d['username'] === '' || strlen($d['password']) < 6 || $d['pin'] === '') {
                flash('Cần nhập tên đăng nhập, mật khẩu (≥6 ký tự) và mã PIN khôi phục', 'error');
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
            if ($uploadedAvatar !== null && $id === Auth::id()) {
                $_SESSION['user']['avatar_path'] = $uploadedAvatar;
            }
            if ($uploadedAvatar !== null) {
                $this->removeAvatar($oldUser['avatar_path'] ?? null);
            }
            flash('Đã cập nhật tài khoản');
        }
        redirect('users/index');
    }

    /** Chỉ lưu ảnh raster đã kiểm tra, giới hạn 3 MB. */
    private function storeAvatarUpload(): ?string
    {
        if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] === UPLOAD_ERR_NO_FILE) return null;
        $file = $_FILES['avatar'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024) {
            flash('Ảnh đại diện không hợp lệ hoặc vượt quá 3 MB', 'error');
            redirect('users/index');
        }
        $image = @getimagesize($file['tmp_name']);
        $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        if (!$image || !isset($extensions[$image[2]])) {
            flash('Chỉ chấp nhận ảnh JPG, PNG, GIF hoặc WEBP', 'error');
            redirect('users/index');
        }

        $directory = ROOT . '/public/uploads/avatars';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            flash('Không thể tạo thư mục lưu ảnh đại diện', 'error');
            redirect('users/index');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$image[2]];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
            flash('Không thể lưu ảnh đại diện. Hãy kiểm tra quyền ghi thư mục uploads.', 'error');
            redirect('users/index');
        }
        return 'uploads/avatars/' . $filename;
    }

    private function removeAvatar(?string $path): void
    {
        if ($path && strpos($path, 'uploads/avatars/') === 0) {
            $file = ROOT . '/public/' . $path;
            if (is_file($file)) unlink($file);
        }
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
            $u = User::find($id);
            User::delete($id);
            $this->removeAvatar($u['avatar_path'] ?? null);
            flash('Đã xóa tài khoản');
        }
        redirect('users/index');
    }
}
