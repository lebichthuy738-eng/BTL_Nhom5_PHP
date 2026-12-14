<?php
$title = 'Sản phẩm';
$isAdmin = Auth::isAdmin();
$isEdit = !empty($edit['id']);
$formOpen = !empty($edit);
$filterQuery = array_filter(['q' => get('q'), 'cat' => get('cat'), 'status' => get('status')], static fn($v) => $v !== '');
$batchCount = (int) ($batchInfo['count'] ?? 0);
$targetLot = $batchInfo['lot'] ?? null;
?>
<h2>📦 Sản phẩm</h2>
<?php if ($isAdmin): ?>
<details class="card" <?= $formOpen ? 'open' : '' ?>><summary><b><?= $isEdit ? 'Sửa sản phẩm' : '＋ Thêm sản phẩm mới' ?></b></summary>
  <form method="post" action="<?= url('products/save') ?>" class="form cols"><?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
    <label><span class="row" style="justify-content:space-between"><span>Mã vạch *</span><button type="button" class="link" id="genBarcodeBtn" data-url="<?= e(url('products/generateBarcode')) ?>">+ Tạo mã</button></span>
      <input name="barcode" id="barcode" required maxlength="<?= Product::MAX_BARCODE ?>" autofocus value="<?= e($edit['barcode'] ?? '') ?>" placeholder="Quét hoặc nhập mã vạch"></label>
    <label>Tên sản phẩm *<input name="name" required maxlength="<?= Product::MAX_NAME ?>" value="<?= e($edit['name'] ?? '') ?>"></label>
    <label>Danh mục<?= !$isEdit ? ' *' : '' ?><select name="category_id" <?= !$isEdit ? 'required' : '' ?>><option value="">-- Chọn --</option>
      <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= ($edit['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) . (!$c['active'] ? ' (Đã ẩn)' : '') ?></option><?php endforeach; ?></select></label>
    <label>Nhà cung cấp<?= !$isEdit ? ' *' : '' ?><select name="supplier_id" <?= !$isEdit ? 'required' : '' ?>><option value="">-- Chọn --</option>
      <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>" <?= ($edit['supplier_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) . (!$s['active'] ? ' (Ngừng HĐ)' : '') ?></option><?php endforeach; ?></select></label>
    <label>Đơn vị tính<?= !$isEdit ? ' *' : '' ?><input name="unit" maxlength="<?= Product::MAX_UNIT ?>" <?= !$isEdit ? 'required' : '' ?> value="<?= e($edit['unit'] ?? 'cái') ?>"></label>
    <label>Giá vốn<?= !$isEdit ? ' *' : '' ?><input type="number" step="any" min="0" name="cost_price" <?= !$isEdit ? 'required' : '' ?> value="<?= e($edit['cost_price'] ?? 0) ?>"></label>
    <label>Giá bán *<input type="number" step="any" min="0.01" name="sell_price" required value="<?= e($edit['sell_price'] ?? '') ?>"></label>
    <?php if (!$isEdit): ?><label>Tồn kho ban đầu *<input type="number" step="any" min="0" name="stock" required value="<?= e($edit['stock'] ?? 0) ?>"></label>
    <?php else: ?><label>Tồn kho hiện tại<input value="<?= qty($edit['stock']) ?> (đổi tại mục Tồn kho)" disabled></label><?php endif; ?>
    <label>Tồn tối thiểu<?= !$isEdit ? ' *' : '' ?><input type="number" step="any" min="0" name="min_stock" <?= !$isEdit ? 'required' : '' ?> value="<?= e($edit['min_stock'] ?? Setting::get('low_stock_threshold', '5')) ?>"></label>
    <label><?= $isEdit ? 'Hạn sử dụng (gần nhất theo lô)' : 'Hạn sử dụng *' ?><input type="date" name="expiry_date" <?= !$isEdit ? 'required' : '' ?> value="<?= e($edit['expiry_date'] ?? '') ?>">
      <?php if ($isEdit && $batchCount > 1 && $targetLot): ?><small class="muted" style="font-weight:400">Đang có <?= $batchCount ?> lô còn hàng — sửa tại đây áp dụng cho lô <?= e($targetLot['order_code']) ?>. <a href="<?= url('stock/detail', ['id' => (int) $edit['id']]) ?>">Xem từng lô</a></small>
      <?php elseif ($isEdit && $batchCount === 1 && $targetLot): ?><small class="muted" style="font-weight:400">Đồng bộ trực tiếp với lô <?= e($targetLot['order_code']) ?>.</small><?php endif; ?>
    </label>
    <label>Trạng thái<select name="active"><option value="1" <?= !isset($edit['active']) || (int) $edit['active'] === 1 ? 'selected' : '' ?>>Hoạt động</option><option value="0" <?= isset($edit['active']) && (int) $edit['active'] === 0 ? 'selected' : '' ?>>Ẩn</option></select></label>
    <div class="row full"><button class="btn primary">Lưu sản phẩm</button><?php if ($formOpen): ?><a class="btn" href="<?= url('products/index') ?>">Hủy</a><?php endif; ?></div>
  </form></details>
<?php endif; ?>
<div class="card">
  <div class="head"><h3>Danh sách (<?= count($items) ?>)</h3><a class="btn" href="<?= url('products/export', ['q' => get('q'), 'cat' => get('cat'), 'status' => get('status')]) ?>">⬇ Xuất Excel</a></div>
  <form class="filters" method="get"><input type="hidden" name="r" value="products/index">
    <input name="q" placeholder="Tìm tên hoặc mã vạch…" value="<?= e(get('q')) ?>">
    <select name="cat"><option value="">Tất cả danh mục</option><?php foreach ($filterCategories as $c): ?><option value="<?= $c['id'] ?>" <?= get('cat') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) . (!$c['active'] ? ' (Đã ẩn)' : '') ?></option><?php endforeach; ?></select>
    <select name="status"><option value="">Mọi trạng thái</option><option value="active" <?= get('status') === 'active' ? 'selected' : '' ?>>Đang bán</option><option value="hidden" <?= get('status') === 'hidden' ? 'selected' : '' ?>>Đã ẩn</option></select>
    <button class="btn">Lọc</button><?php if (get('q') !== '' || get('cat') !== '' || get('status') !== ''): ?><a class="btn" href="<?= url('products/index') ?>">Xóa lọc</a><?php endif; ?></form>
  <div class="scroll"><table class="table"><thead><tr><th>Mã vạch</th><th>Tên</th><th>Danh mục</th><th>ĐVT</th><th class="r">Giá vốn</th><th class="r">Giá bán</th><th class="r">Tồn</th><th>HSD</th><th>TT</th><?= $isAdmin ? '<th></th>' : '' ?></tr></thead><tbody>
  <?php foreach ($items as $p): ?><tr class="<?= $p['active'] ? '' : 'muted-row' ?>">
    <td><?= e($p['barcode']) ?></td><td><?= e($p['name']) ?></td><td><?= e($p['category_name']) ?></td><td><?= e($p['unit']) ?></td>
    <td class="r"><?= money($p['cost_price']) ?></td><td class="r"><?= money($p['sell_price']) ?></td>
    <td class="r <?= $p['stock'] <= $p['min_stock'] ? 'danger' : '' ?>"><?= qty($p['stock']) ?></td><td><?= date_vn($p['expiry_date']) ?></td>
    <td><span class="tag <?= $p['active'] ? 'ok' : 'off' ?>"><?= $p['active'] ? 'Bán' : 'Ẩn' ?></span></td>
    <?php if ($isAdmin): ?><td class="actions"><a href="<?= url('products/index', ['id' => $p['id']]) ?>">Sửa</a>
      <form method="post" action="<?= url('products/toggle', $filterQuery) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="link"><?= $p['active'] ? 'Ẩn' : 'Hiện' ?></button></form></td><?php endif; ?>
  </tr><?php endforeach; if (!$items): ?><tr><td colspan="<?= $isAdmin ? 10 : 9 ?>" class="muted center">Không có sản phẩm phù hợp</td></tr><?php endif; ?></tbody></table></div>
</div>
<?php if ($isAdmin): ?>
<script>
(function () {
  var btn = document.getElementById('genBarcodeBtn');
  var input = document.getElementById('barcode');
  if (!btn || !input) return;
  btn.addEventListener('click', function () {
    btn.disabled = true;
    fetch(btn.dataset.url, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d && d.barcode) {
          input.value = d.barcode;
          input.dispatchEvent(new Event('input', { bubbles: true }));
          input.focus();
        }
      })
      .finally(function () { btn.disabled = false; });
  });
})();
</script>
<?php endif; ?>
