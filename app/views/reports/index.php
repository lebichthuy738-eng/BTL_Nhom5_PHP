<?php
  $title = 'Báo cáo & Thống kê';
  $max = max(array_map(fn($d) => (float) $d['revenue'], $days) ?: [1]);
?>
<div class="head">
  <h2>📈 Báo cáo & Thống kê</h2>
  <div>
    <a class="btn" href="<?= url('reports/export', ['type' => 'sales', 'from' => $from, 'to' => $to]) ?>">⬇ Xuất doanh thu (Excel)</a>
    <a class="btn" href="<?= url('reports/export', ['type' => 'inventory']) ?>">⬇ Xuất tồn kho (Excel)</a>
    <a class="btn" href="<?= url('reports/export', ['type' => 'sales', 'from' => $from, 'to' => $to, 'format' => 'csv']) ?>">⬇ CSV</a>
  </div>
</div>
<form class="filters card" method="get">
  <input type="hidden" name="r" value="reports/index">
  Từ <input type="date" name="from" value="<?= e($from) ?>"> đến <input type="date" name="to" value="<?= e($to) ?>"><button class="btn primary">Xem báo cáo</button>
</form>
<div class="stats">
  <div class="stat"><small>Doanh thu</small><b><?= money($sum['revenue']) ?></b></div>
  <div class="stat"><small>Giá vốn hàng bán</small><b><?= money($sum['cost']) ?></b></div>
  <div class="stat"><small>Lợi nhuận</small><b><?= money($sum['profit']) ?></b></div>
  <div class="stat"><small>Số đơn</small><b><?= (int) $sum['orders'] ?></b></div>
  <div class="stat"><small>Tiền mặt / VietQR</small><b><?= money($sum['cash']) ?> / <?= money($sum['transfer']) ?></b></div>
  <div class="stat"><small>Giá trị tồn kho (vốn)</small><b><?= money($inv['cost_value']) ?></b></div>
</div>
<div class="grid2">
  <div class="card">
    <div class="head"><h3>Doanh thu theo ngày</h3><a class="btn" href="<?= e(url('reports/export', ['type' => 'day', 'from' => $from, 'to' => $to])) ?>">⬇ Xuất Excel</a></div>
    <?php foreach ($days as $d): ?>
      <div class="bar"><span><?= date_vn($d['d']) ?></span><i style="width:<?= max(2, round($d['revenue'] / $max * 100)) ?>%"></i><em><?= money($d['revenue']) ?></em></div>
    <?php endforeach; ?>
    <?php if (!$days): ?>
      <p class="muted">Không có dữ liệu</p>
    <?php endif; ?>
  </div>
  <div class="card">
    <div class="head"><h3>Top sản phẩm bán chạy</h3><a class="btn" href="<?= e(url('reports/export', ['type' => 'top', 'from' => $from, 'to' => $to])) ?>">⬇ Xuất Excel</a></div>
    <table class="table">
      <thead>
        <tr>
          <th>Sản phẩm</th>
          <th class="r">SL</th>
          <th class="r">Doanh thu</th>
          <th class="r">Lợi nhuận</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($top as $t): ?>
          <tr>
            <td><?= e($t['name']) ?></td>
            <td class="r"><?= qty($t['qty']) ?></td>
            <td class="r"><?= money($t['revenue']) ?></td>
            <td class="r"><?= money($t['profit']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
