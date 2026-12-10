<?php $title = 'Hóa đơn ' . $s['sale_code']; ?>
<div class="head">
  <h2>Hóa đơn <?= e($s['sale_code']) ?></h2>
  <div><a class="btn" href="<?= url('sales/history') ?>">← Quay lại</a> <a class="btn primary" target="_blank" href="<?= url('sales/invoice', ['id' => $s['id']]) ?>">In hóa đơn</a></div>
</div>
<div class="card">
  <p>Thời gian: <b><?= date_vn($s['created_at'], true) ?></b> · Thu ngân: <b><?= e($s['user_name']) ?></b> · Thanh toán: <b><?= $s['payment_method'] === 'cash' ? 'Tiền mặt' : 'VietQR' ?></b></p>
  <table class="table">
    <thead>
      <tr>
        <th>Sản phẩm</th>
        <th class="r">SL</th>
        <th class="r">Đơn giá</th>
        <th class="r">Thành tiền</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $i): ?>
        <tr>
          <td><?= e($i['name']) ?></td>
          <td class="r"><?= qty($i['quantity']) . ' ' . e($i['unit']) ?></td>
          <td class="r"><?= money($i['sell_price']) ?></td>
          <td class="r"><?= money($i['subtotal']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr>
        <th colspan="3" class="r">Tổng cộng</th>
        <th class="r"><?= money($s['total']) ?></th>
      </tr>
      <?php if ($s['payment_method'] === 'cash'): ?>
        <tr>
          <td colspan="3" class="r">Khách đưa</td>
          <td class="r"><?= money($s['amount_paid']) ?></td>
        </tr>
        <tr>
          <td colspan="3" class="r">Tiền thừa</td>
          <td class="r"><?= money($s['change_amount']) ?></td>
        </tr>
      <?php endif; ?>
    </tfoot>
  </table>
</div>
