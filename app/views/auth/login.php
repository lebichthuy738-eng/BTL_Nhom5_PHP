<!DOCTYPE html>
<html lang="vi">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập - Red Mart</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/retail-theme.css') ?>">
  </head>
  <body class="auth-page">
    <form class="auth-card" method="post" action="<?= url('auth/login') ?>">
      <img class="auth-logo" src="<?= asset('images/redmart-logo.webp') ?>" alt="Red Mart">
      <p class="muted">Đăng nhập hệ thống quản lý bán hàng</p>
      <?php if ($f = flash()): ?>
        <div class="alert <?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
      <?php endif; ?>
      <?= csrf_field() ?>
      <label>Tên đăng nhập<input name="username" required autofocus value="<?= e(post('username')) ?>"></label>
      <label>Mật khẩu<input type="password" name="password" required></label>
      <button class="btn primary block">Đăng nhập</button>
      <p><a href="<?= url('auth/recover') ?>">Quên mật khẩu?</a></p>
    </form>
  </body>
</html>
