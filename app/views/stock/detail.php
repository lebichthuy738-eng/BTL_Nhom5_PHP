<?php $title = 'Chi tiết tồn kho'; $isAdmin = Auth::isAdmin(); $types = ['in' => 'Nhập', 'out' => 'Xuất', 'adjustment' => 'Điều chỉnh'];
$status = $p['stock'] <= 0 ? ['Hết hàng', 'off'] : ($p['stock'] <= $p['min_stock'] ? ['Sắp hết', 'warn'] : ['Đủ hàng', 'ok']); ?>
<div class="head">
  <h2>🏬 <?= e($p['name']) ?> <span class="tag <?= $status[1] ?>"><?= $status[0] ?></span></h2>
  <a class="btn" href="<?= url('stock/index') ?>">← Quay lại</a>
</div>
<div class="card">
  <div class="kv">
    <div><small>Mã vạch</small><b><?= e($p['barcode'] ?: '—') ?></b></div>
    <div><small>Tồn hiện tại</small><b><?= qty($p['stock']) . ' ' . e($p['unit']) ?></b></div>
    <div><small>Tồn tối thiểu</small><b><?= qty($p['min_stock']) ?></b></div>
    <div><small>HSD gần nhất (theo lô)</small><b><?= date_vn($p['expiry_date']) ?: '—' ?></b></div>
    <div><small>Giá vốn / Giá bán</small><b><?= money($p['cost_price']) ?> / <?= money($p['sell_price']) ?></b></div>
    <div><small>Giá trị tồn (vốn)</small><b><?= money($p['stock'] * $p['cost_price']) ?></b></div>
    <div><small>Tổng đã nhập</small><b class="okc">+<?= qty($sum['total_in']) ?></b></div>
    <div><small>Tổng đã xuất bán</small><b class="danger">−<?= qty($sum['total_out']) ?></b></div>
    <div><small>Tổng điều chỉnh</small><b><?= qty($sum['total_adjust']) ?></b></div>
  </div>
</div>
<?php if ($isAdmin): ?>
  <div class="grid2" id="sua">
    <div class="card">
      <h3>Sửa tồn kho tối thiểu</h3>
      <form method="post" action="<?= url('stock/limits') ?>" class="form">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
        <label>Tồn kho tối thiểu<input type="number" step="any" min="0" name="min_stock" value="<?= e($p['min_stock']) ?>" required></label>
        <button class="btn primary">Lưu</button>
      </form>
    </div>
    <div class="card">
      <h3>Điều chỉnh tồn kho</h3>
      <form method="post" action="<?= url('stock/adjust') ?>" class="form">
        <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $p['id'] ?>">
        <input type="hidden" name="back" value="detail">
        <label>Số lượng thay đổi (dùng dấu − để giảm)<input type="number" step="any" name="delta" required></label>
        <label>Lý do *<input name="reason" required placeholder="Kiểm kho, hư hỏng…"></label>
        <button class="btn primary">Áp dụng</button>
      </form>
    </div>
  </div>
<?php endif; ?>
<div class="card">
  <div class="head"><h3>Các lô hàng (<?= $lots['total'] ?>)</h3><a class="btn" href="<?= e(url('stock/export', ['type' => 'lots', 'id' => $p['id']])) ?>">⬇ Xuất Excel</a></div>
  <p class="muted">Bán hàng tự trừ lô <b>hết hạn sớm nhất còn dùng được</b> trước (FEFO). Lô đã hết hạn không bị trừ khi bán, hãy hủy khỏi kho.</p>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>Lô (phiếu nhập)</th>
          <th>Ngày nhập</th>
          <th class="r">SL nhập</th>
          <th class="r">Còn lại</th>
          <th>Hạn sử dụng</th>
          <th>Tình trạng</th>
          <?= $isAdmin ? '<th></th>' : '' ?>
        </tr>
      </thead>
      <tbody>
        <?php $warnDays = (int) Setting::get('expiry_warning_days', 30);
foreach ($batches as $b):
  if ($b['remaining_qty'] <= 0) $bs = ['Đã hết', 'off'];
  elseif ($b['expiry_date'] === null) $bs = ['Không có HSD', 'ok'];
  elseif ($b['days_left'] < 0) $bs = ['Đã hết hạn', 'off'];
  elseif ($b['days_left'] <= $warnDays) $bs = ['Sắp hết hạn (' . $b['days_left'] . ' ngày)', 'warn'];
  else $bs = ['Còn hạn', 'ok']; ?>
        <tr class="<?= $b['remaining_qty'] <= 0 ? 'muted-row' : '' ?>">
          <td><a href="<?= url('purchases/view', ['id' => $b['purchase_id']]) ?>"><?= e($b['order_code']) ?></a></td>
          <td><?= date_vn($b['created_at']) ?></td>
          <td class="r"><?= qty($b['quantity']) ?></td>
          <td class="r"><b><?= qty($b['remaining_qty']) ?></b></td>
          <td>
            <?php if ($isAdmin): ?>
              <form class="inline" method="post" action="<?= url('stock/batchExpiry') ?>">
                <?= csrf_field() ?><input type="hidden" name="item_id" value="<?= $b['id'] ?>">
                <input type="date" style="width:140px" name="expiry_date" value="<?= e($b['expiry_date']) ?>">
                <button class="btn sm">Sửa</button>
              </form>
            <?php else: ?>
              <?= date_vn($b['expiry_date']) ?: '—' ?>
            <?php endif; ?>
          </td>
          <td><span class="tag <?= $bs[1] ?>"><?= $bs[0] ?></span></td>
          <?php if ($isAdmin): ?>
            <td>
              <?php if ($b['remaining_qty'] > 0): ?>
                <form method="post" action="<?= url('stock/batchDispose') ?>" data-confirm="Hủy phần còn lại của lô này khỏi kho?">
                  <?= csrf_field() ?><input type="hidden" name="item_id" value="<?= $b['id'] ?>"><button class="btn sm danger-btn">🗑 Hủy lô</button>
                </form>
              <?php endif; ?>
            </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; if ($unbatched > 0): ?>
        <tr>
          <td colspan="3"><i>Tồn không rõ lô (do điều chỉnh tăng tay)</i></td>
          <td class="r"><b><?= qty($unbatched) ?></b></td>
          <td colspan="<?= $isAdmin ? 3 : 2 ?>" class="muted">Được trừ sau cùng</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php list_pager($lots, 'stock/detail', 'lô hàng', ['id' => $p['id']] + [$moves['pageKey'] => $moves['number'], $moves['sizeKey'] => $moves['size']]); ?>
</div>
<div class="card">
  <div class="head"><h3>Lịch sử biến động (<?= $moves['total'] ?>)</h3><a class="btn" href="<?= e(url('stock/export', ['type' => 'history', 'id' => $p['id']])) ?>">⬇ Xuất Excel</a></div>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Thời gian</th>
          <th>Loại</th>
          <th class="r">Thay đổi</th>
          <th class="r">Trước</th>
          <th class="r">Sau</th>
          <th>Người thực hiện</th>
          <th>Ghi chú</th>
          <?= $isAdmin ? '<th></th>' : '' ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($history as $m): $canRevert = $isAdmin && $m['type'] === 'adjustment' && $m['reference_type'] === 'adjust' && !StockMovement::isReverted((int) $m['id']); ?>
        <tr>
          <td><?= $m['id'] ?></td>
          <td><?= date_vn($m['created_at'], true) ?></td>
          <td><?= $types[$m['type']] ?? $m['type'] ?></td>
          <td class="r <?= $m['quantity'] < 0 ? 'danger' : 'okc' ?>"><?= ($m['quantity'] > 0 ? '+' : '') . qty($m['quantity']) ?></td>
          <td class="r"><?= qty($m['before_stock']) ?></td>
          <td class="r"><?= qty($m['after_stock']) ?></td>
          <td><?= e($m['user_name']) ?></td>
          <td><?= e($m['note']) ?></td>
          <?php if ($isAdmin): ?>
            <td>
              <?php if ($canRevert): ?>
                <form method="post" action="<?= url('stock/revert') ?>" data-confirm="Hoàn tác điều chỉnh này?">
                  <?= csrf_field() ?><input type="hidden" name="movement_id" value="<?= $m['id'] ?>"><button class="btn sm danger-btn">↩ Hoàn tác</button>
                </form>
              <?php endif; ?>
            </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php list_pager($moves, 'stock/detail', 'biến động', ['id' => $p['id']] + [$lots['pageKey'] => $lots['number'], $lots['sizeKey'] => $lots['size']]); ?>
</div>
