<?php
/** MODULE A - Đăng nhập, đăng xuất, khôi phục mật khẩu. */
class AuthController extends Controller
{
    protected bool $public = true;

    public function login(): void
    {
        if (Auth::check()) redirect('dashboard/index');
        $error = '';
        $username = get('username');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $username = post('username');
            $key = $this->attemptKey($username);
            $failed = (int) ($_SESSION['login_failures'][$key] ?? 0);
            if ($failed >= 3) {
                flash('Tài khoản đã nhập sai mật khẩu 3 lần. Vui lòng khôi phục tài khoản.', 'error');
                redirect('auth/recover', ['username' => $username]);
            }

            $u = User::findByUsername($username);
            if ($u && $u['active'] && password_verify(post('password'), $u['password'])) {
                unset($_SESSION['login_failures'][$key]);
                Auth::login($u);
                redirect('dashboard/index');
            }

            $failed++;
            $_SESSION['login_failures'][$key] = $failed;
            if ($failed >= 3) {
                flash('Bạn đã nhập sai thông tin đăng nhập 3 lần. Hãy xác minh bằng mã PIN để khôi phục tài khoản.', 'error');
                redirect('auth/recover', ['username' => $username]);
            }
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng. Bạn còn ' . (3 - $failed) . ' lần thử.';
        }
        $this->render('auth/login', compact('error', 'username'), false);
    }

    private function attemptKey(string $username): string
    {
        return hash('sha256', mb_strtolower(trim($username)));
    }

    public function logout(): void
    {
        Auth::logout();
        session_start();
        flash('Đã đăng xuất');
        redirect('auth/login');
    }

    /** Khôi phục mật khẩu bằng tên đăng nhập, PIN và mật khẩu mới. */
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
            $key = $this->attemptKey($username);
            if (post('step') === '1') {
                if (!$u || !$u['active']) {
                    $error = 'Không tìm thấy tài khoản đang hoạt động.';
                } elseif (empty($u['security_question']) || empty($u['security_answer'])) {
                    $error = 'Tài khoản chưa thiết lập câu hỏi bảo mật. Vui lòng liên hệ Admin.';
                } else {
                    $step = 2; $question = $u['security_question'];
                }
            } else {
                $step = 2;
                $question = $u['security_question'] ?? '';
                $_SESSION['rec_try'] = ($_SESSION['rec_try'] ?? 0) + 1;
                $new = post('new_password');
                if ($_SESSION['rec_try'] > 5) {
                    $error = 'Bạn đã thử quá nhiều lần. Vui lòng thử lại sau.';
                } elseif (!$u || !$u['active']) {
                    $error = 'Không tìm thấy tài khoản đang hoạt động.';
                } elseif (!$answerValid) {
                    $_SESSION['recovery_failures'][$key]++;
                    $error = 'Câu trả lời bảo mật không chính xác.';
                } elseif (!password_verify(post('pin'), $u['recovery_pin'] ?? '')) {
                    $_SESSION['recovery_failures'][$key]++;
                    $error = 'Mã PIN không chính xác. Vui lòng kiểm tra lại.';
                } elseif (strlen($new) < 6) {
                    $error = 'Mật khẩu mới phải có ít nhất 6 ký tự';
                } else {
                    User::setPassword((int) $u['id'], $new);
                    unset($_SESSION['recovery_failures'][$key], $_SESSION['login_failures'][$key]);
                    flash('Đặt lại mật khẩu thành công. Hãy đăng nhập.');
                    redirect('auth/login');
                }
            }
        }
        $this->render('auth/recover', compact('step', 'error', 'question', 'username'), false);
    }
}
