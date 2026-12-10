<!DOCTYPE html>
<html lang="vi">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Khôi phục mật khẩu - Red Mart</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/retail-theme.css') ?>">
  </head>
  <body class="auth-page">
    <form class="auth-card" method="post" action="<?= url('auth/recover') ?>">
      <img class="auth-logo" src="<?= asset('images/redmart-logo.webp') ?>" alt="Red Mart">
      <h1>Khôi phục mật khẩu</h1>
      <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
      <?php endif; ?>
      <?= csrf_field() ?>
      <?php if ($step === 1): ?>
        <input type="hidden" name="step" value="1">
        <label>Tên đăng nhập<input name="username" required autofocus></label>
        <button class="btn primary block">Tiếp tục</button>
      <?php else: ?>
        <input type="hidden" name="step" value="2">
        <input type="hidden" name="username" value="<?= e($username) ?>">
        <p><b>Câu hỏi bảo mật:</b> <?= e($question) ?></p>
        <label>Câu trả lời<input name="answer" required autofocus></label>
        <label>Mã PIN (6 số)<input name="pin" inputmode="numeric" maxlength="6" pattern="\d{6}" required></label>
        <label>Mật khẩu mới<input type="password" name="new_password" minlength="6" required></label>
        <button class="btn primary block">Đặt lại mật khẩu</button>
      <?php endif; ?>
      <p><a href="<?= url('auth/login') ?>">← Quay lại đăng nhập</a></p>
    </form>
  </body>
</html>
