<?php
  $title = 'Sản phẩm';
  $isAdmin = Auth::isAdmin();
  $isEdit = !empty($edit);
?>
<h2>📦 Sản phẩm</h2>
<?php if ($isAdmin): ?>
  <details class="card" <?= $isEdit ? 'open' : '' ?>>
    <summary><b><?= $isEdit ? 'Sửa sản phẩm' : '＋ Thêm sản phẩm mới' ?></b></summary>
    <form method="post" action="<?= url('products/save') ?>" class="form cols">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
      <label>Mã vạch<input name="barcode" id="barcode" autofocus value="<?= e($edit['barcode'] ?? '') ?>" placeholder="Quét hoặc nhập mã vạch"></label>
      <label>Tên sản phẩm *<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Danh mục
      <select name="category_id">
        <option value="">-- Chọn --</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= ($edit['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      </label>
      <label>Nhà cung cấp
      <select name="supplier_id">
        <option value="">-- Chọn --</option>
        <?php foreach ($suppliers as $s): ?>
          <option value="<?= $s['id'] ?>" <?= ($edit['supplier_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
      </label>
      <label>Đơn vị tính<input name="unit" value="<?= e($edit['unit'] ?? 'cái') ?>"></label>
      <label>Giá vốn<input type="number" step="any" min="0" name="cost_price" value="<?= e($edit['cost_price'] ?? 0) ?>"></label>
      <label>Giá bán *<input type="number" step="any" min="0" name="sell_price" required value="<?= e($edit['sell_price'] ?? 0) ?>"></label>
      <?php if (!$isEdit): ?>
        <label>Tồn kho ban đầu<input type="number" step="any" min="0" name="stock" value="0"></label>
      <?php else: ?>
        <label>Tồn kho hiện tại<input value="<?= qty($edit['stock']) ?> (đổi tại mục Tồn kho)" disabled></label>
      <?php endif; ?>
      <label>Tồn tối thiểu<input type="number" step="any" min="0" name="min_stock" value="<?= e($edit['min_stock'] ?? Setting::get('low_stock_threshold', '5')) ?>"></label>
      <?php if (!$isEdit): ?>
        <label>Hạn sử dụng của lô tồn đầu kỳ<input type="date" name="expiry_date"></label>
      <?php else: ?>
        <label>HSD gần nhất (theo lô)<input value="<?= e(date_vn($edit['expiry_date'])) ?: '—' ?> (sửa tại Tồn kho › Chi tiết)" disabled></label>
      <?php endif; ?>
      <label>Trạng thái
      <select name="active">
        <option value="1" <?= ($edit['active'] ?? 1) ? 'selected' : '' ?>>Hoạt động</option>
        <option value="0" <?= isset($edit['active']) && !$edit['active'] ? 'selected' : '' ?>>Ẩn</option>
      </select>
      </label>
      <div class="row full">
        <button class="btn primary">Lưu sản phẩm</button>
        <?php if ($isEdit): ?>
          <a class="btn" href="<?= url('products/index') ?>">Hủy</a>
        <?php endif; ?>
      </div>
    </form>
  </details>
<?php endif; ?>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="products/index">
    <input type="hidden" name="size" value="<?= $page['size'] ?>">
    <input name="q" placeholder="Tìm tên hoặc mã vạch…" value="<?= e(get('q')) ?>">
    <select name="cat">
      <option value="">Tất cả danh mục</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= $c['id'] ?>" <?= get('cat') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status">
      <option value="">Mọi trạng thái</option>
      <option value="active" <?= get('status') === 'active' ? 'selected' : '' ?>>Đang bán</option>
      <option value="hidden" <?= get('status') === 'hidden' ? 'selected' : '' ?>>Đã ẩn</option>
    </select>
    <button class="btn">Lọc</button>
    <details <?= array_filter(array_intersect_key($filters, array_flip(['supplier','stock','expiry','min_price','max_price'])), fn($v) => $v !== '') ? 'open' : '' ?>>
      <summary>Lọc nâng cao</summary>
      <div class="filters">
        <select name="supplier" aria-label="Nhà cung cấp">
          <option value="">Tất cả nhà cung cấp</option>
          <?php foreach ($filterSuppliers as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= $filters['supplier'] == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php require ROOT . '/app/views/stock/filter-fields.php'; ?>
        <input type="number" name="min_price" min="0" max="9999999999.99" step="0.01" placeholder="Giá bán tối thiểu" aria-label="Giá bán tối thiểu" value="<?= e($filters['min_price']) ?>">
        <input type="number" name="max_price" min="0" max="9999999999.99" step="0.01" placeholder="Giá bán tối đa" aria-label="Giá bán tối đa" value="<?= e($filters['max_price']) ?>">
      </div>
    </details>
    <a class="btn" href="<?= url('products/index') ?>">Đặt lại</a>
    <?php if ($error === ''): ?><a class="btn" href="<?= e(url('products/export', $filters)) ?>">⬇ Xuất Excel</a><?php endif; ?>
  </form>
  <?php if ($error !== ''): ?><p class="danger" role="alert"><?= e($error) ?></p><?php endif; ?>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>Mã vạch</th>
          <th>Tên</th>
          <th>Danh mục</th>
          <th>ĐVT</th>
          <th class="r">Giá vốn</th>
          <th class="r">Giá bán</th>
          <th class="r">Tồn</th>
          <th>HSD</th>
          <th>TT</th>
          <?= $isAdmin ? '<th></th>' : '' ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $p): ?>
          <tr class="<?= $p['active'] ? '' : 'muted-row' ?>">
            <td><?= e($p['barcode']) ?></td>
            <td><?= e($p['name']) ?></td>
            <td><?= e($p['category_name']) ?></td>
            <td><?= e($p['unit']) ?></td>
            <td class="r"><?= money($p['cost_price']) ?></td>
            <td class="r"><?= money($p['sell_price']) ?></td>
            <td class="r <?= $p['stock'] <= $p['min_stock'] ? 'danger' : '' ?>"><?= qty($p['stock']) ?></td>
            <td><?= date_vn($p['expiry_date']) ?></td>
            <td><span class="tag <?= $p['active'] ? 'ok' : 'off' ?>"><?= $p['active'] ? 'Bán' : 'Ẩn' ?></span></td>
            <?php if ($isAdmin): ?>
              <td class="actions">
                <a href="<?= url('products/index', ['id' => $p['id']]) ?>">Sửa</a>
                <form method="post" action="<?= url('products/toggle') ?>">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="link"><?= $p['active'] ? 'Ẩn' : 'Hiện' ?></button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php list_pager($page, 'products/index', 'sản phẩm', $filters); ?>
</div>
