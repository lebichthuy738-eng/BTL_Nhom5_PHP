<?php
  $title = 'Lịch sử đơn hàng';
  $pm = ['cash' => 'Tiền mặt', 'transfer' => 'VietQR'];
  $sum = $page['stats']['amount'];
?>
<h2>🧾 Lịch sử đơn hàng</h2>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="sales/history">
    <input type="hidden" name="size" value="<?= $page['size'] ?>">
    Từ <input type="date" name="from" value="<?= e($from) ?>"> đến <input type="date" name="to" value="<?= e($to) ?>">
    <input name="q" placeholder="Mã hóa đơn…" value="<?= e(get('q')) ?>">
    <select name="method" aria-label="Mọi phương thức thanh toán">
      <option value="">Mọi phương thức thanh toán</option>
      <option value="cash" <?= $filters['method'] === 'cash' ? 'selected' : '' ?>>Tiền mặt</option>
      <option value="transfer" <?= $filters['method'] === 'transfer' ? 'selected' : '' ?>>VietQR</option>
    </select>
    <button class="btn">Lọc</button>
    <a class="btn" href="<?= e(url('sales/export', $filters)) ?>">⬇ Xuất Excel</a>
  </form>
  <p><?= $page['total'] ?> đơn · Tổng: <b><?= money($sum) ?></b></p>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>Mã HĐ</th>
          <th>Thời gian</th>
          <th>Thu ngân</th>
          <th>Thanh toán</th>
          <th class="r">Tổng tiền</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sales as $s): ?>
          <tr>
            <td><?= e($s['sale_code']) ?></td>
            <td><?= date_vn($s['created_at'], true) ?></td>
            <td><?= e($s['user_name']) ?></td>
            <td><?= $pm[$s['payment_method']] ?></td>
            <td class="r"><?= money($s['total']) ?></td>
            <td class="actions"><a href="<?= url('sales/detail', ['id' => $s['id']]) ?>">Chi tiết</a> <a href="<?= url('sales/invoice', ['id' => $s['id']]) ?>" target="_blank">In</a></td>
          </tr>
        <?php endforeach; if (!$sales): ?>
        <tr>
          <td colspan="6" class="muted center">Không có đơn hàng</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php list_pager($page, 'sales/history', 'hóa đơn', $filters); ?>
</div>
