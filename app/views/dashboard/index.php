<?php
  $title = 'Tổng quan';
  $pm = ['cash' => 'Tiền mặt', 'transfer' => 'VietQR'];
?>
<section class="dashboard-intro">
  <div>
    <p class="eyebrow">BẢNG ĐIỀU KHIỂN</p>
    <h2>Siêu Thị Red Mart</h2>
    <p class="muted">Tổng hợp hoạt động cửa hàng trong ngày và các giao dịch gần đây.</p>
  </div>
  <a class="btn primary" href="<?= url('pos/index') ?>">Bắt đầu bán hàng</a>
</section>
<div class="stats stats-dashboard">
  <div class="stat"><small><?= $admin ? 'Doanh thu hôm nay' : 'Doanh thu ca của bạn' ?></small><b><?= money($today['revenue']) ?></b></div>
  <div class="stat"><small>Số đơn hôm nay</small><b><?= (int) $today['orders'] ?></b></div>
  <?php if ($admin): ?>
    <div class="stat"><small>Lợi nhuận hôm nay</small><b><?= money($today['profit']) ?></b></div>
    <div class="stat"><small>Doanh thu tháng này</small><b><?= money($month['revenue']) ?></b></div>
    <div class="stat"><small>Lợi nhuận ròng tháng này</small><b><?= money($month['profit']) ?></b></div>
    <a class="stat warn" href="<?= url('alerts/index') ?>"><small>Cảnh báo cần xử lý</small><b><?= (int) $alerts['low'] ?> sắp hết · <?= (int) $alerts['exp'] ?> sắp hết hạn</b><span class="stat-link">Xem danh sách cảnh báo →</span></a>
  <?php else: ?>
    <div class="stat"><small>Tiền mặt đã thu</small><b><?= money($today['cash']) ?></b></div>
    <div class="stat"><small>VietQR đã thu</small><b><?= money($today['transfer']) ?></b></div>
  <?php endif; ?>
</div>
<section class="card">
  <div class="section-heading">
    <div>
      <h3><?= $admin ? 'Giao dịch gần đây' : 'Hóa đơn gần nhất của bạn' ?></h3>
      <p class="muted">Các hóa đơn mới nhất được ghi nhận trong hệ thống.</p>
    </div>
    <a class="btn" href="<?= url('sales/history') ?>">Xem lịch sử</a>
  </div>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>Mã hóa đơn</th>
          <th>Thời gian</th>
          <?= $admin ? '<th>Thu ngân</th>' : '' ?>
          <th>Thanh toán</th>
          <th class="r">Tổng tiền</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recent as $s): ?>
          <tr>
            <td><a href="<?= url('sales/detail', ['id' => $s['id']]) ?>"><strong><?= e($s['sale_code']) ?></strong></a></td>
            <td><?= date_vn($s['created_at'], true) ?></td>
            <?= $admin ? '<td>' . e($s['user_name']) . '</td>' : '' ?>
            <td><span class="tag ok"><?= e($pm[$s['payment_method']] ?? $s['payment_method']) ?></span></td>
            <td class="r"><strong><?= money($s['total']) ?></strong></td>
          </tr>
        <?php endforeach; if (!$recent): ?>
        <tr>
          <td colspan="5" class="muted center">Chưa có giao dịch</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
