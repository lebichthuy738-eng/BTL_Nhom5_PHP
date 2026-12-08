<?php $title = 'Tổng quan'; $pm = ['cash' => 'Tiền mặt', 'transfer' => 'VietQR']; ?>
<h2>📊 Tổng quan <?= $admin ? '' : '- ca trực của bạn' ?></h2>
<div class="stats">
  <div class="stat"><small><?= $admin ? 'Doanh thu hôm nay' : 'Doanh thu ca của bạn' ?></small><b><?= money($today['revenue']) ?></b></div>
  <div class="stat"><small>Số đơn hôm nay</small><b><?= (int) $today['orders'] ?></b></div>
  <?php if ($admin): ?>
    <div class="stat"><small>Lợi nhuận hôm nay</small><b><?= money($today['profit']) ?></b></div>
    <div class="stat"><small>Doanh thu tháng này</small><b><?= money($month['revenue']) ?></b></div>
    <div class="stat"><small>Lợi nhuận ròng tháng này</small><b><?= money($month['profit']) ?></b></div>
    <a class="stat warn" href="<?= url('alerts/index') ?>"><small>Cảnh báo</small><b><?= $alerts['low'] ?> sắp hết · <?= $alerts['exp'] ?> sắp hết hạn</b></a>
  <?php else: ?>
    <div class="stat"><small>Tiền mặt đã thu</small><b><?= money($today['cash']) ?></b></div>
    <div class="stat"><small>VietQR đã thu</small><b><?= money($today['transfer']) ?></b></div>
  <?php endif; ?>
</div>
<div class="card"><h3><?= $admin ? '10 giao dịch gần nhất' : '10 hóa đơn gần nhất của bạn' ?></h3>
<div class="scroll"><table class="table"><thead><tr><th>Mã HĐ</th><th>Thời gian</th><?= $admin ? '<th>Thu ngân</th>' : '' ?><th>Thanh toán</th><th class="r">Tổng tiền</th></tr></thead><tbody>
<?php foreach ($recent as $s): ?><tr><td><a href="<?= url('sales/detail', ['id' => $s['id']]) ?>"><?= e($s['sale_code']) ?></a></td><td><?= date_vn($s['created_at'], true) ?></td><?= $admin ? '<td>' . e($s['user_name']) . '</td>' : '' ?><td><?= $pm[$s['payment_method']] ?></td><td class="r"><?= money($s['total']) ?></td></tr>
<?php endforeach; if (!$recent): ?><tr><td colspan="5" class="muted center">Chưa có giao dịch</td></tr><?php endif; ?></tbody></table></div></div>
