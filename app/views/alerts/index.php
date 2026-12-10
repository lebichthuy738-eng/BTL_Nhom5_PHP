<?php
  $title = 'Cảnh báo';
  $isAdmin = Auth::isAdmin();
  $q = ['type' => $type];
?>
<h2>⚠️ Cảnh báo</h2>
<div class="tabs">
  <a class="<?= $type === '' ? 'on' : '' ?>" href="<?= url('alerts/index') ?>">Tất cả (<?= $counts['low'] + $counts['exp'] ?>)</a>
  <a class="<?= $type === 'low' ? 'on' : '' ?>" href="<?= url('alerts/index', ['type' => 'low']) ?>">Sắp hết hàng (<?= $counts['low'] ?>)</a>
  <a class="<?= $type === 'expiring' ? 'on' : '' ?>" href="<?= url('alerts/index', ['type' => 'expiring']) ?>">Lô sắp hết hạn (<?= $counts['exp'] ?>)</a>
</div>
<?php if (!$low && !$expiring): ?>
  <div class="card center muted">Không có cảnh báo</div>
<?php endif; ?>
<?php if ($low): ?>
  <div class="card">
    <h3>Sản phẩm sắp hết hàng (<?= count($low) ?>)</h3>
    <div class="scroll">
      <table class="table">
        <thead>
          <tr>
            <th>Sản phẩm</th>
            <th class="r">Tồn</th>
            <th>Tồn tối thiểu</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($low as $p): ?>
            <tr>
              <td><a href="<?= url('stock/detail', ['id' => $p['id']]) ?>"><?= e($p['name']) ?></a><br><small class="muted"><?= e($p['barcode']) ?></small></td>
              <td class="r danger"><?= qty($p['stock']) . ' ' . e($p['unit']) ?></td>
              <td>
                <?php if ($isAdmin): ?>
                  <form class="inline" method="post" action="<?= url('alerts/updateMin', $q) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <input type="number" step="any" min="0" name="min_stock" value="<?= e($p['min_stock']) ?>">
                    <button class="btn sm primary">✏️ Sửa</button>
                  </form>
                <?php else: ?>
                  <?= qty($p['min_stock']) ?>
                <?php endif; ?>
              </td>
              <td class="actions">
                <?php if ($isAdmin): ?>
                  <a class="btn sm primary" href="<?= url('purchases/create', ['barcode' => $p['barcode']]) ?>">📥 Nhập thêm</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php if ($expiring): ?>
  <div class="card">
    <h3>Lô hàng sắp / đã hết hạn (<?= count($expiring) ?>)</h3>
    <div class="scroll">
      <table class="table">
        <thead>
          <tr>
            <th>Sản phẩm</th>
            <th>Lô (phiếu nhập)</th>
            <th class="r">Còn lại</th>
            <th>Hạn sử dụng</th>
            <th>Còn lại (ngày)</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($expiring as $p): ?>
            <tr>
              <td><a href="<?= url('stock/detail', ['id' => $p['product_id']]) ?>"><?= e($p['name']) ?></a><br><small class="muted"><?= e($p['barcode']) ?></small></td>
              <td><?= e($p['order_code']) ?></td>
              <td class="r"><?= qty($p['remaining_qty']) . ' ' . e($p['unit']) ?></td>
              <td>
                <?php if ($isAdmin): ?>
                  <form class="inline" method="post" action="<?= url('alerts/updateExpiry', $q) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="item_id" value="<?= $p['item_id'] ?>">
                    <input type="date" style="width:140px" name="expiry_date" value="<?= e($p['expiry_date']) ?>">
                    <button class="btn sm primary">✏️ Sửa</button>
                  </form>
                <?php else: ?>
                  <?= date_vn($p['expiry_date']) ?>
                <?php endif; ?>
              </td>
              <td class="<?= $p['days_left'] < 0 ? 'danger' : 'warnc' ?>"><?= $p['days_left'] < 0 ? 'Đã hết hạn ' . abs($p['days_left']) . ' ngày' : $p['days_left'] . ' ngày' ?></td>
              <td class="actions">
                <?php if ($isAdmin): ?>
                  <form class="inline" method="post" action="<?= url('alerts/dispose', $q) ?>" data-confirm="Hủy <?= qty($p['remaining_qty']) ?> <?= e($p['unit']) ?> của lô <?= e($p['order_code']) ?> khỏi kho?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="item_id" value="<?= $p['item_id'] ?>"><button class="btn sm danger-btn">🗑 Hủy lô khỏi kho</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
