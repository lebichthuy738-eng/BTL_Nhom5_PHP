<!DOCTYPE html>
<html lang="vi">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Khôi phục mật khẩu - Red Mart</title>
    <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
  </head>
  <body class="auth-page">
    <?php $f = ($_SERVER['REQUEST_METHOD'] === 'GET') ? flash() : null; ?>
    <main class="login-layout">
      <section class="login-intro">
        <div class="brand-row">
          <img src="<?= asset('images/redmart-logo.webp') ?>" alt="Red Mart">
          <span class="brand-divider" aria-hidden="true"></span>
          <span class="brand-caption">QUẢN LÝ BÁN HÀNG</span>
        </div>
        <div class="intro-copy">
          <p class="intro-kicker">HỖ TRỢ TÀI KHOẢN</p>
          <h1>Lấy lại quyền truy cập</h1>
          <p>Xác minh thông tin bảo mật để đặt lại mật khẩu và tiếp tục sử dụng hệ thống.</p>
          <div class="intro-highlights" aria-label="Các bước khôi phục">
            <div class="intro-highlight"><span class="highlight-icon">01</span><span><strong>Xác minh tài khoản</strong><small>Dùng tên đăng nhập của bạn</small></span></div>
            <div class="intro-highlight"><span class="highlight-icon">02</span><span><strong>Kiểm tra bảo mật</strong><small>Câu trả lời và mã PIN đã thiết lập</small></span></div>
            <div class="intro-highlight"><span class="highlight-icon">03</span><span><strong>Tạo mật khẩu mới</strong><small>Sẵn sàng đăng nhập trở lại</small></span></div>
          </div>
        </div>
        <p class="intro-footer"><span aria-hidden="true"></span>Khôi phục tài khoản Red Mart</p>
      </section>
      <section class="login-content">
        <form class="login-form" method="post" action="<?= url('auth/recover') ?>">
          <p class="form-kicker">BƯỚC <?= $step === 1 ? '1 / 2' : '2 / 2' ?></p>
          <h2>Khôi phục mật khẩu</h2>
          <p class="form-subtitle"><?= $step === 1 ? 'Nhập tên đăng nhập để xác minh tài khoản.' : 'Trả lời câu hỏi bảo mật và xác minh mã PIN.' ?></p>
          <?php if ($f): ?><div class="auth-alert <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
          <?php if ($error): ?><div class="auth-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
          <?= csrf_field() ?>
          <?php if ($step === 1): ?>
            <label class="login-field"><span>Tên đăng nhập</span><input name="username" autocomplete="username" maxlength="50" value="<?= e($username) ?>" required autofocus></label>
            <button class="login-button" type="submit">Tiếp tục <span aria-hidden="true">→</span></button>
          <?php else: ?>
            <input type="hidden" name="step" value="2">
            <input type="hidden" name="username" value="<?= e($username) ?>">
            <div class="security-question-panel"><span>CÂU HỎI BẢO MẬT</span><strong><?= e($question) ?></strong></div>
            <label class="login-field"><span>Câu trả lời bảo mật</span><input name="answer" autocomplete="off" required autofocus placeholder="Nhập câu trả lời đã thiết lập"></label>
            <label class="login-field"><span>Mã PIN khôi phục (6 số)</span><input name="pin" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" required></label>
            <label class="login-field">
              <span>Mật khẩu mới</span>
              <span class="password-input-wrap">
                <input type="password" name="new_password" autocomplete="new-password" minlength="6" required placeholder="Ít nhất 6 ký tự">
                <button class="password-toggle" type="button" aria-label="Hiện mật khẩu" aria-pressed="false" data-password-toggle>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
              </span>
            </label>
            <button class="login-button" type="submit">Đặt lại mật khẩu <span aria-hidden="true">→</span></button>
          <?php endif; ?>
          <p class="recover-link"><a href="<?= url('auth/login') ?>">← Quay lại đăng nhập</a></p>
          <p class="secure-note"><span aria-hidden="true">✓</span>Thông tin khôi phục được bảo vệ · Red Mart</p>
        </form>
      </section>
    </main>
  <script src="<?= asset('js/auth.js') ?>"></script>
  </body>
</html>
