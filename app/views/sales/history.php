<?php
$title = 'Lịch sử đơn hàng';
$methods = ['cash' => 'Tiền mặt', 'transfer' => 'VietQR'];
?>
<div class="head">
  <h2>Lịch sử đơn hàng</h2>
  <a class="btn" href="<?= e(url('sales/export', $filters)) ?>"><?= Xlsx::available() ? 'Xuất Excel' : 'Xuất CSV' ?></a>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="sales/history">
    <label>Từ ngày <input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
    <label>Đến ngày <input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
    <label>Mã hóa đơn <input name="q" value="<?= e($filters['q']) ?>"></label>
    <label>Thanh toán
      <select name="method">
        <option value="">Tất cả</option>
        <?php foreach ($methods as $key => $label): ?>
          <option value="<?= $key ?>" <?= $filters['method'] === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn primary">Lọc</button>
    <a class="btn" href="<?= url('sales/history') ?>">Đặt lại</a>
  </form>
  <p><?= (int) $totals['orders'] ?> đơn · Tổng doanh thu <b><?= money($totals['amount']) ?></b></p>
  <div class="scroll"><table class="table">
    <thead><tr><th>Mã HĐ</th><th>Thời gian</th><th>Thu ngân</th><th>Thanh toán</th><th class="r">Tổng tiền</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($sales as $s): ?>
      <tr>
        <td><?= e($s['sale_code']) ?></td><td><?= date_vn($s['created_at'], true) ?></td>
        <td><?= e($s['user_name']) ?></td><td><?= $methods[$s['payment_method']] ?></td>
        <td class="r"><?= money($s['total']) ?></td>
        <td class="actions">
          <a href="<?= url('sales/detail', ['id' => $s['id']]) ?>">Chi tiết</a>
          <a href="<?= url('sales/invoice', ['id' => $s['id']]) ?>" target="_blank" rel="noopener">In / Lưu PDF</a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$sales): ?><tr><td colspan="6" class="muted center">Không tìm thấy đơn hàng phù hợp.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
    <nav class="row" aria-label="Phân trang đơn hàng">
      <?php if ($page > 1): ?><a class="btn" href="<?= e(url('sales/history', $filters + ['page' => $page - 1])) ?>">Trước</a><?php endif; ?>
      <span>Trang <?= $page ?> / <?= $pages ?></span>
      <?php if ($page < $pages): ?><a class="btn" href="<?= e(url('sales/history', $filters + ['page' => $page + 1])) ?>">Sau</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</div>
