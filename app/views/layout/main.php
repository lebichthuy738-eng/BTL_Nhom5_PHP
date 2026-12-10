<?php
$u = Auth::user();
$cur = $_GET['r'] ?? 'dashboard/index';
$nav = [
    ['dashboard/index', 'layout-dashboard', 'Tổng quan', false],
    ['pos/index', 'shopping-cart', 'Bán hàng POS', false],
    ['sales/history', 'receipt-text', 'Lịch sử đơn hàng', false],
    ['categories/index', 'folders', 'Danh mục', false],
    ['products/index', 'package', 'Sản phẩm', false],
    ['suppliers/index', 'truck', 'Nhà cung cấp', false],
    ['purchases/index', 'package-plus', 'Nhập hàng', false],
    ['stock/index', 'warehouse', 'Tồn kho', false],
    ['alerts/index', 'triangle-alert', 'Cảnh báo', false],
    ['reports/index', 'chart-no-axes-column-increasing', 'Báo cáo & Thống kê', true],
    ['users/index', 'users', 'Nhân viên', true],
    ['settings/index', 'settings', 'Cài đặt', true],
];
$icons = [
    'layout-dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
    'shopping-cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
    'receipt-text' => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
    'folders' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7l-2-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2z"/><path d="M2 10h20"/>',
    'package' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="M3 8v9l9 5 9-5V8M12 13v9"/>',
    'truck' => '<path d="M10 17h4V5H2v12h3"/><path d="M14 9h5l3 4v4h-2"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="16.5" cy="17.5" r="2.5"/>',
    'package-plus' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="M3 8v9l9 5 4-2.2M12 13v9M19 11v6M16 14h6"/>',
    'warehouse' => '<path d="m3 9 9-6 9 6v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21v-8h6v8M3 9h18"/>',
    'triangle-alert' => '<path d="m10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/>',
    'chart-no-axes-column-increasing' => '<path d="M5 21V10m7 11V3m7 18v-7"/>',
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
    'settings' => '<path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/><path d="m19.4 15 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.8 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.8-1l-1.7.7-1.4-2.4 1.4-1.1a8 8 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.8-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.8 1l1.7-.7 1.4 2.4-1.4 1.1a8 8 0 0 1 0 2Z"/>',
];
$alertCount = Alert::count();
$f = flash();
// Remove only a decorative emoji/symbol at the beginning of each main page heading.
$content = preg_replace_callback('~(<h2\b[^>]*>)(.*?)(</h2>)~isu', static function ($match) {
    $inner = preg_replace('~^\s*(?:[\p{So}\p{Sk}]\x{FE0F}?\s*)+~u', '', $match[2]);
    return $match[1] . $inner . $match[3];
}, $content);
?>
<!DOCTYPE html>
<html lang="vi">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Quản lý cửa hàng') ?> - Red Mart</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/redmart-favicon.svg')) ?>?v=1">
    <link rel="alternate icon" type="image/webp" href="<?= e(asset('images/redmart-logo.webp')) ?>?v=1">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/retail-theme.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/motion.css') ?>">
    <style>
      .topbar {
        background-image:linear-gradient(90deg,rgba(255,255,255,.97) 0%,rgba(255,255,255,.92) 48%,rgba(255,255,255,.48) 100%),url("<?= e(asset('images/pngtree-a-well-stocked-supermarket-produce-aisle-with-variety-of-fruits-and-image_16926227.jpg')) ?>");
        background-size:cover;
        background-position:center 55%;
      }
      @media(max-width:600px) {
        .topbar {
          background-position:center;
          background-image:linear-gradient(90deg,rgba(255,255,255,.96),rgba(255,255,255,.82)),url("<?= e(asset('images/pngtree-a-well-stocked-supermarket-produce-aisle-with-variety-of-fruits-and-image_16926227.jpg')) ?>")
        }
      }
    </style>
  </head>
  <body class="app-shell">
    <aside class="sidebar">
      <a class="brand" href="<?= url('dashboard/index') ?>" aria-label="Red Mart - Trang tổng quan">
        <img class="brand-logo" src="<?= asset('images/redmart-logo.webp') ?>" alt="Red Mart">
      </a>
      <div class="nav-caption">KHÔNG GIAN LÀM VIỆC</div>
      <nav aria-label="Điều hướng chính">
        <?php foreach ($nav as [$route, $icon, $label, $adminOnly]):
          if ($adminOnly && !Auth::isAdmin()) continue;
          $active = explode('/', $cur)[0] === explode('/', $route)[0] ? 'active' : ''; ?>
          <a class="<?= $active ?>" href="<?= url($route) ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icons[$icon] ?></svg>
            <span><?= e($label) ?></span>
            <?php if ($route === 'alerts/index' && $alertCount > 0): ?>
              <b class="badge"><?= $alertCount ?></b>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="userbox">
        <img class="user-avatar" src="<?= e(asset('images/images.jpg')) ?>" alt="Ảnh đại diện" style="object-fit:cover">
        <div class="user-details"><strong><?= e($u['name']) ?></strong><small><?= $u['role'] === 'admin' ? 'Quản trị viên' : 'Nhân viên' ?></small></div>
        <a class="logout-link" href="<?= url('auth/logout') ?>">Đăng xuất</a>
      </div>
    </aside>
    <main class="content">
      <header class="topbar">
        <div>
          <span class="topbar-kicker">RED MART · HỆ THỐNG QUẢN LÝ SIÊU THỊ</span>
          <h1><?= e($title ?? 'Tổng quan') ?></h1>
        </div>
        <div class="topbar-user"><?= e($u['name']) ?></div>
      </header>
      <?php if ($f): ?>
        <div class="alert <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
      <?php endif; ?>
      <?= $content ?>
    </main>
    <script src="<?= asset('js/app.js') ?>"></script>
  </body>
</html>
