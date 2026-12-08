<?php
$u = Auth::user();
$cur = $_GET['r'] ?? 'dashboard/index';
$nav = [
    ['dashboard/index', '📊', 'Tổng quan', false],
    ['pos/index', '🛒', 'Bán hàng POS', false],
    ['sales/history', '🧾', 'Lịch sử đơn hàng', false],
    ['categories/index', '🗂️', 'Danh mục', false],
    ['products/index', '📦', 'Sản phẩm', false],
    ['suppliers/index', '🚚', 'Nhà cung cấp', false],
    ['purchases/index', '📥', 'Nhập hàng', false],
    ['stock/index', '🏬', 'Tồn kho', false],
    ['alerts/index', '⚠️', 'Cảnh báo', false],
    ['reports/index', '📈', 'Báo cáo & Thống kê', true],
    ['users/index', '👥', 'Nhân viên', true],
    ['settings/index', '⚙️', 'Cài đặt', true],
];
$alertCount = Alert::count();
$f = flash();
?><!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Quản lý tạp hóa') ?> - <?= e(Setting::get('store_name', 'Tạp hóa')) ?></title>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
<aside class="sidebar">
  <div class="brand">🏪 <?= e(Setting::get('store_name', 'Tạp hóa')) ?></div>
  <nav>
  <?php foreach ($nav as [$route, $icon, $label, $adminOnly]):
      if ($adminOnly && !Auth::isAdmin()) continue;
      $active = explode('/', $cur)[0] === explode('/', $route)[0] ? 'active' : ''; ?>
    <a class="<?= $active ?>" href="<?= url($route) ?>"><span><?= $icon ?></span> <?= e($label) ?>
      <?php if ($route === 'alerts/index' && $alertCount > 0): ?><b class="badge"><?= $alertCount ?></b><?php endif; ?></a>
  <?php endforeach; ?>
  </nav>
  <div class="userbox">
    <div><?= e($u['name']) ?><small><?= $u['role'] === 'admin' ? 'Quản trị viên' : 'Nhân viên' ?></small></div>
    <a href="<?= url('auth/logout') ?>">Đăng xuất</a>
  </div>
</aside>
<main class="content">
  <?php if ($f): ?><div class="alert <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
  <?= $content ?>
</main>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
