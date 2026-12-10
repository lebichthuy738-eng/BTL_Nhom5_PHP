<?php
  $title = 'Phiếu ' . $o['order_code'];
  $cancelled = $o['status'] === 'cancelled';
?>
<div class="head">
  <h2>Phiếu nhập <?= e($o['order_code']) ?> <span class="tag <?= $cancelled ? 'off' : 'ok' ?>"><?= $cancelled ? 'Đã hủy' : 'Hoàn thành' ?></span></h2>
  <div>
    <a class="btn" href="<?= url('purchases/index') ?>">← Quay lại</a>
    <?php if (Auth::isAdmin() && !$cancelled): ?>
      <a class="btn primary" href="<?= url('purchases/edit', ['id' => $o['id']]) ?>">✏️ Sửa phiếu</a>
    <?php endif; ?>
  </div>
</div>
<div class="card">
  <p>Ngày: <b><?= date_vn($o['created_at'], true) ?></b> · Nhà cung cấp: <b><?= e($o['supplier_name']) ?></b> · Người lập: <b><?= e($o['user_name']) ?></b></p>
  <?php if ($o['note']): ?>
    <p>Ghi chú: <?= e($o['note']) ?></p>
  <?php endif; ?>
  <table class="table">
    <thead>
      <tr>
        <th>Mã vạch</th>
        <th>Sản phẩm</th>
        <th class="r">SL nhập</th>
        <th class="r">Còn lại (lô)</th>
        <th class="r">Giá nhập</th>
        <th>HSD</th>
        <th class="r">Thành tiền</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $i): ?>
        <tr>
          <td><?= e($i['barcode']) ?></td>
          <td><a href="<?= url('stock/detail', ['id' => $i['product_id']]) ?>"><?= e($i['name']) ?></a></td>
          <td class="r"><?= qty($i['quantity']) . ' ' . e($i['unit']) ?></td>
          <td class="r"><?= qty($i['remaining_qty']) ?></td>
          <td class="r"><?= money($i['cost_price']) ?></td>
          <td><?= date_vn($i['expiry_date']) ?></td>
          <td class="r"><?= money($i['total']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr>
        <th colspan="6" class="r">Tổng cộng</th>
        <th class="r"><?= money($o['total']) ?></th>
      </tr>
    </tfoot>
  </table>
</div>
<?php if (Auth::isAdmin() && !$cancelled): ?>
  <div class="card" id="huy">
    <h3>Hủy phiếu nhập</h3>
    <p class="muted">Hủy phiếu sẽ trừ lại số lượng đã nhập khỏi tồn kho. Không hủy được nếu hàng đã bán hết.</p>
    <form method="post" action="<?= url('purchases/cancel') ?>" class="filters" data-confirm="Hủy phiếu <?= e($o['order_code']) ?> và hoàn lại tồn kho?">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>">
      <input name="reason" placeholder="Lý do hủy phiếu *" required style="min-width:280px">
      <button class="btn danger-btn">Hủy phiếu</button>
    </form>
  </div>
<?php endif; ?>
