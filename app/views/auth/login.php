<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập - Red Mart</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/retail-theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">

  
</head>

<body class="auth-page">
  <main class="login-layout">
    <section class="login-intro">
      <div class="brand-row">
        <img src="<?= asset('images/redmart-logo.webp') ?>" alt="Red Mart">
        <span class="brand-divider" aria-hidden="true"></span>
        <span class="brand-caption">QUẢN LÝ BÁN HÀNG</span>
      </div>

      <div class="intro-copy">
        <p class="intro-kicker">HỆ THỐNG QUẢN LÝ CỬA HÀNG</p>
        <h1>Chào mừng bạn trở lại</h1>
        <p>Quản lý bán hàng, hàng hóa và hoạt động cửa hàng tại một nơi.</p>
        <div class="intro-highlights" aria-label="Tính năng hệ thống">
          <div class="intro-highlight"><span class="highlight-icon">01</span><span><strong>Bán hàng</strong><small>Thao tác nhanh tại quầy</small></span></div>
          <div class="intro-highlight"><span class="highlight-icon">02</span><span><strong>Hàng hóa</strong><small>Nắm tình hình tồn kho</small></span></div>
          <div class="intro-highlight"><span class="highlight-icon">03</span><span><strong>Báo cáo</strong><small>Theo dõi hoạt động cửa hàng</small></span></div>
        </div>
      </div>

      <p class="intro-footer">
        <span aria-hidden="true"></span>
        Bán hàng · Hàng hóa · Báo cáo
      </p>
    </section>

    <section class="login-content">
      <form class="login-form" method="post" action="<?= url('auth/login') ?>">
        <p class="form-kicker">TÀI KHOẢN RED MART</p>
        <h2>Đăng nhập</h2>
        <p class="form-subtitle">Nhập thông tin để tiếp tục vào hệ thống.</p>

        <?php $f = ($_SERVER['REQUEST_METHOD'] === 'GET') ? flash() : null; if ($f): ?>
          <div class="auth-alert <?= e($f['type']) ?>" role="status">
            <?= e($f['msg']) ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
          <div class="auth-alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <?= csrf_field() ?>

        <label class="login-field">
          <span>Tên đăng nhập</span>
          <input
            name="username"
            autocomplete="username"
            maxlength="50"
            required
            autofocus
            value="<?= e($username ?? '') ?>">
        </label>

        <label class="login-field">
          <span>Mật khẩu</span>
          <span class="password-input-wrap">
            <input
              type="password"
              name="password"
              autocomplete="current-password"
              required>
            <button class="password-toggle" type="button" aria-label="Hiện mật khẩu" aria-pressed="false" data-password-toggle>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </span>
        </label>

        <button class="login-button" type="submit">
          Đăng nhập <span aria-hidden="true">→</span>
        </button>

        <p class="recover-link">
          Quên mật khẩu? <a href="<?= url('auth/recover') ?>">Khôi phục tài khoản</a>
        </p>

        <p class="secure-note">
          <span aria-hidden="true">✓</span>
          Đăng nhập an toàn · Red Mart
        </p>
      </form>
    </section>
  </main>
<script src="<?= asset('js/auth.js') ?>"></script>
</body>
</html>
