<?php $title = 'Tồn kho'; $isAdmin = Auth::isAdmin(); $types = ['in' => 'Nhập', 'out' => 'Xuất', 'adjustment' => 'Điều chỉnh']; ?>
<style nonce="<?= e(csp_nonce()) ?>">
.stock-adjust, .stock-list { container-type:inline-size; }
.stock-adjust .form.cols { grid-template-columns:repeat(3,minmax(0,1fr)) auto; align-items:end; }
.stock-adjust label, .stock-adjust select { min-width:0; }
.stock-adjust .btn, .stock-list .filters .btn { height:42px; }
.stock-list .filters { flex-wrap:nowrap; }
.stock-list .filters input { min-width:0; width:min(100%,340px); }
.stock-list .actions .btn { display:inline-flex; align-items:center; justify-content:center; }
.stock-list .actions .btn + .btn { margin-left:6px; }
@container (max-width:870px) {
  .stock-adjust .form.cols { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .stock-adjust label:first-of-type { grid-column:1/-1; }
  .stock-adjust .btn { grid-column:1/-1; justify-self:end; }
}
@container (max-width:560px) {
  .stock-adjust .form.cols { grid-template-columns:1fr; }
  .stock-adjust .btn { justify-self:stretch; }
}
@container (max-width:780px) {
  .stock-list .table, .stock-list tbody { display:block; min-width:0; }
  .stock-list thead { display:none; }
  .stock-list tr { display:grid; grid-template-columns:1fr auto; align-items:center; gap:6px; padding:14px 0; border-top:1px solid var(--line); }
  .stock-list td { border:0; padding:0; overflow-wrap:anywhere; }
  .stock-list td:first-child { font-weight:600; }
  .stock-list td:nth-child(5) { grid-area:1/2; text-align:right; }
  .stock-list td:nth-child(2) { text-align:left; }
  .stock-list td:nth-child(2)::before { content:"Tồn: "; }
  .stock-list td:nth-child(3)::before { content:"Tối thiểu: "; }
  .stock-list td:nth-child(4), .stock-list .actions { grid-column:1/-1; }
  .stock-list td:nth-child(4)::before { content:"HSD: "; }
  .stock-list .actions { margin-top:4px; }
}
</style>
<h2>🏬 Quản lý tồn kho</h2>
<?php if ($isAdmin): ?>
<div class="card stock-adjust"><h3>Điều chỉnh tồn kho</h3>
  <form method="post" action="<?= url('stock/adjust') ?>" class="form cols"><?= csrf_field() ?>
    <label>Sản phẩm *<select name="product_id" required><option value="">-- Chọn --</option><?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?> (tồn <?= qty($p['stock']) ?>)</option><?php endforeach; ?></select></label>
    <label>Số lượng thay đổi * (dùng dấu − để giảm)<input type="number" step="any" name="delta" required placeholder="VD: 10 hoặc -3"></label>
    <label>Lý do điều chỉnh *<input name="reason" required placeholder="Kiểm kho, hư hỏng, thất thoát…"></label>
    <button class="btn primary">Áp dụng</button>
  </form></div>
<?php endif; ?>
<div class="card stock-list"><form class="filters" method="get"><input type="hidden" name="r" value="stock/index"><input name="q" placeholder="Tìm tên hoặc mã vạch…" value="<?= e(get('q')) ?>"><button class="btn">Tìm</button></form>
<div class="scroll"><table class="table"><thead><tr><th>Sản phẩm</th><th class="r">Tồn</th><th class="r">Tối thiểu</th><th>HSD</th><th>Tình trạng</th><th></th></tr></thead><tbody>
<?php foreach ($products as $p): $low = $p['stock'] <= $p['min_stock']; ?><tr><td><?= e($p['name']) ?></td><td class="r"><?= qty($p['stock']) . ' ' . e($p['unit']) ?></td><td class="r"><?= qty($p['min_stock']) ?></td><td><?= date_vn($p['expiry_date']) ?></td>
  <td><span class="tag <?= $p['stock'] <= 0 ? 'off' : ($low ? 'warn' : 'ok') ?>"><?= $p['stock'] <= 0 ? 'Hết hàng' : ($low ? 'Sắp hết' : 'Đủ hàng') ?></span></td>
  <td class="actions"><a class="link" href="<?= url('stock/detail', ['id' => $p['id']]) ?>">Chi tiết</a>
    <?php if ($isAdmin): ?><a class="link" href="<?= url('stock/detail', ['id' => $p['id']]) ?>#sua">Sửa / Điều chỉnh</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="card"><h3>30 biến động kho gần nhất</h3>
<div class="scroll"><table class="table"><thead><tr><th>Thời gian</th><th>Sản phẩm</th><th>Loại</th><th class="r">Thay đổi</th><th class="r">Trước</th><th class="r">Sau</th><th>Người thực hiện</th><th>Ghi chú</th></tr></thead><tbody>
<?php foreach ($history as $m): ?><tr><td><?= date_vn($m['created_at'], true) ?></td><td><?= e($m['product_name']) ?></td><td><?= $types[$m['type']] ?? $m['type'] ?></td>
<td class="r <?= $m['quantity'] < 0 ? 'danger' : 'okc' ?>"><?= ($m['quantity'] > 0 ? '+' : '') . qty($m['quantity']) ?></td><td class="r"><?= qty($m['before_stock']) ?></td><td class="r"><?= qty($m['after_stock']) ?></td><td><?= e($m['user_name']) ?></td><td><?= e($m['note']) ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
