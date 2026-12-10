<?php
  $title = 'Tồn kho';
  $isAdmin = Auth::isAdmin();
  $types = ['in' => 'Nhập', 'out' => 'Xuất', 'adjustment' => 'Điều chỉnh'];
?>
<h2>🏬 Quản lý tồn kho</h2>
<?php if ($isAdmin): ?>
  <div class="card">
    <h3>Điều chỉnh tồn kho</h3>
    <form method="post" action="<?= url('stock/adjust') ?>" class="form cols">
      <?= csrf_field() ?>
      <label>Sản phẩm *
      <select name="product_id" required>
        <option value="">-- Chọn --</option>
        <?php foreach ($choices as $p): ?>
          <option value="<?= $p['id'] ?>"><?= e($p['name']) ?> (tồn <?= qty($p['stock']) ?>)</option>
        <?php endforeach; ?>
      </select>
      </label>
      <label>Số lượng thay đổi * (dùng dấu − để giảm)<input type="number" step="any" name="delta" required placeholder="VD: 10 hoặc -3"></label>
      <label>Lý do điều chỉnh *<input name="reason" required placeholder="Kiểm kho, hư hỏng, thất thoát…"></label>
      <div class="row full"><button class="btn primary">Áp dụng</button></div>
    </form>
  </div>
<?php endif; ?>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="stock/index">
    <input type="hidden" name="size" value="<?= $page['size'] ?>">
    <input name="q" placeholder="Tìm tên hoặc mã vạch…" value="<?= e(get('q')) ?>">
    <?php require ROOT . '/app/views/stock/filter-fields.php'; ?>
    <button class="btn">Tìm</button>
    <a class="btn" href="<?= e(url('stock/export', $filters)) ?>">⬇ Xuất Excel</a>
  </form>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>Sản phẩm</th>
          <th class="r">Tồn</th>
          <th class="r">Tối thiểu</th>
          <th>HSD</th>
          <th>Tình trạng</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): $low = $p['stock'] <= $p['min_stock']; ?>
        <tr>
          <td><?= e($p['name']) ?></td>
          <td class="r"><?= qty($p['stock']) . ' ' . e($p['unit']) ?></td>
          <td class="r"><?= qty($p['min_stock']) ?></td>
          <td><?= date_vn($p['expiry_date']) ?></td>
          <td><span class="tag <?= $p['stock'] <= 0 ? 'off' : ($low ? 'warn' : 'ok') ?>"><?= $p['stock'] <= 0 ? 'Hết hàng' : ($low ? 'Sắp hết' : 'Đủ hàng') ?></span></td>
          <td class="actions">
            <a class="btn sm" href="<?= url('stock/detail', ['id' => $p['id']]) ?>">👁 Chi tiết</a>
            <?php if ($isAdmin): ?>
              <a class="btn sm primary" href="<?= url('stock/detail', ['id' => $p['id']]) ?>#sua">✏️ Sửa / Điều chỉnh</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php list_pager($page, 'stock/index', 'sản phẩm', $filters + [$moves['pageKey'] => $moves['number'], $moves['sizeKey'] => $moves['size']]); ?>
</div>
<div class="card">
  <div class="head"><h3>Lịch sử biến động kho</h3><a class="btn" href="<?= e(url('stock/export', ['type' => 'history'])) ?>">⬇ Xuất Excel</a></div>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>Thời gian</th>
          <th>Sản phẩm</th>
          <th>Loại</th>
          <th class="r">Thay đổi</th>
          <th class="r">Trước</th>
          <th class="r">Sau</th>
          <th>Người thực hiện</th>
          <th>Ghi chú</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($history as $m): ?>
          <tr>
            <td><?= date_vn($m['created_at'], true) ?></td>
            <td><?= e($m['product_name']) ?></td>
            <td><?= $types[$m['type']] ?? $m['type'] ?></td>
            <td class="r <?= $m['quantity'] < 0 ? 'danger' : 'okc' ?>"><?= ($m['quantity'] > 0 ? '+' : '') . qty($m['quantity']) ?></td>
            <td class="r"><?= qty($m['before_stock']) ?></td>
            <td class="r"><?= qty($m['after_stock']) ?></td>
            <td><?= e($m['user_name']) ?></td>
            <td><?= e($m['note']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php list_pager($moves, 'stock/index', 'biến động', $filters + [$page['pageKey'] => $page['number'], $page['sizeKey'] => $page['size']]); ?>
</div>
