<?php
/** MODULE A - Đăng nhập, đăng xuất, khôi phục mật khẩu. */
class AuthController extends Controller
{
    protected bool $public = true;

    public function login(): void
    {
        if (Auth::check()) redirect('dashboard/index');
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $username = post('username');
            $u = User::findByUsername($username);
            if (!$u) {
                $error = 'Tài khoản không tồn tại';
            } elseif (!$u['active']) {
                $error = 'Tài khoản đã bị ngừng hoạt động';
            } elseif (!password_verify(post('password'), $u['password'])) {
                $error = 'Mật khẩu không đúng';
            } else {
                Auth::login($u);
                redirect('dashboard/index');
            }
        }
        $this->render('auth/login', compact('error'), false);
    }

    public function logout(): void
    {
        Auth::logout();
        session_start();
        flash('Đã đăng xuất');
        redirect('auth/login');
    }

    /** Khôi phục mật khẩu: bước 1 nhập tên đăng nhập -> bước 2 trả lời câu hỏi bảo mật + PIN + mật khẩu mới. */
    public function recover(): void
    {
        $step = 1;
        $error = '';
        $question = '';
        $username = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $username = post('username');
            $u = User::findByUsername($username);
            if (post('step') === '1') {
                if (!$u || !$u['security_question']) {
                    $error = 'Tài khoản không tồn tại hoặc chưa thiết lập khôi phục';
                } else {
                    $step = 2;
                    $question = $u['security_question'];
                }
            } else {
                $step = 2;
                $question = $u['security_question'] ?? '';
                $_SESSION['rec_try'] = ($_SESSION['rec_try'] ?? 0) + 1;
                $new = post('new_password');
                if ($_SESSION['rec_try'] > 5) {
                    $error = 'Bạn đã thử quá nhiều lần. Vui lòng thử lại sau.';
                } elseif (!$u || !password_verify(mb_strtolower(post('answer')), $u['security_answer'] ?? '')
                          || !password_verify(post('pin'), $u['recovery_pin'] ?? '')) {
                    $error = 'Xác thực thất bại: sai câu trả lời bảo mật hoặc mã PIN';
                } elseif (strlen($new) < 6) {
                    $error = 'Mật khẩu mới phải có ít nhất 6 ký tự';
                } else {
                    User::setPassword((int) $u['id'], $new);
                    unset($_SESSION['rec_try']);
                    flash('Đặt lại mật khẩu thành công. Hãy đăng nhập.');
                    redirect('auth/login');
                }
            }
        }
        $this->render('auth/recover', compact('step', 'error', 'question', 'username'), false);
    }
}
