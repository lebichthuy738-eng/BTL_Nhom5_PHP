<?php
$title = 'Lịch sử đơn hàng';
$methods = ['cash' => 'Tiền mặt', 'transfer' => 'VietQR'];
?>
<style nonce="<?= e(csp_nonce()) ?>">
.sales-history { container-type:inline-size; }
.sales-history .filters { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)) auto; align-items:end; }
.sales-history .filters :is(label,input,select) { min-width:0; width:100%; }
.sales-history .filters :is(input,select,.btn) { height:42px; }
.sales-history .filter-buttons { display:flex; gap:10px; }
.sales-history .filter-buttons .btn { display:flex; align-items:center; justify-content:center; }
.sales-history .actions a + a { margin-left:12px; }
.sales-history nav { justify-content:flex-end; margin:0 0 16px; flex-wrap:wrap; }
@container (max-width:890px) {
  .sales-history .filters { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .sales-history .filter-buttons { grid-column:1/-1; justify-content:flex-end; }
}
@container (max-width:680px) {
  .sales-history .table { display:block; min-width:0; }
  .sales-history thead { display:none; }
  .sales-history tbody { display:block; }
  .sales-history tr { display:grid; grid-template-columns:1fr auto; gap:4px 12px; padding:14px 0; border-top:1px solid var(--line); }
  .sales-history td { padding:0; border:0; overflow-wrap:anywhere; }
  .sales-history td:first-child, .sales-history td.r { font-weight:700; }
  .sales-history td.r { grid-area:1/2; }
  .sales-history td:nth-child(2) { grid-area:2/1; }
  .sales-history td:nth-child(4) { grid-area:2/2; text-align:right; }
  .sales-history td:nth-child(3), .sales-history .actions { grid-column:1/-1; }
  .sales-history .actions { margin-top:6px; }
}
@container (max-width:440px) {
  .sales-history .filter-buttons { gap:6px; }
  .sales-history .filter-buttons .btn { flex:auto; padding-inline:6px; }
}
@container (max-width:310px) {
  .sales-history .filters { grid-template-columns:1fr; }
}
</style>
<h2>Lịch sử đơn hàng</h2>
<div class="card sales-history">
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
    <div class="filter-buttons">
      <button class="btn primary">Lọc</button>
      <a class="btn" href="<?= url('sales/history') ?>">Đặt lại</a>
      <a class="btn" href="<?= e(url('sales/export', $filters)) ?>"><?= Xlsx::available() ? 'Xuất Excel' : 'Xuất CSV' ?></a>
    </div>
  </form>
  <p><?= (int) $totals['orders'] ?> đơn · Tổng doanh thu <b><?= money($totals['amount']) ?></b></p>
  <?php if ($pages > 1): ?>
    <nav class="pagination-controls" aria-label="Phân trang đơn hàng">
      <?php if ($page > 1): ?><a class="btn pagination-btn" href="<?= e(url('sales/history', $filters + ['page' => $page - 1])) ?>">Trước</a><?php else: ?><button class="btn pagination-btn" type="button" disabled>Trước</button><?php endif; ?>
      <form class="pagination-jump" method="get" action="<?= e(url('sales/history')) ?>">
        <input type="hidden" name="r" value="sales/history">
        <input type="hidden" name="from" value="<?= e($filters['from']) ?>">
        <input type="hidden" name="to" value="<?= e($filters['to']) ?>">
        <input type="hidden" name="q" value="<?= e($filters['q']) ?>">
        <input type="hidden" name="method" value="<?= e($filters['method']) ?>">
        <input type="number" class="pagination-page-input" name="page" min="1" max="<?= (int) $pages ?>" step="1" value="<?= (int) $page ?>" required aria-label="Số trang">
        <span class="pagination-page-total">/ <?= (int) $pages ?></span>
      </form>
      <?php if ($page < $pages): ?><a class="btn pagination-btn" href="<?= e(url('sales/history', $filters + ['page' => $page + 1])) ?>">Sau</a><?php else: ?><button class="btn pagination-btn" type="button" disabled>Sau</button><?php endif; ?>
    </nav>
  <?php endif; ?>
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
</div>
