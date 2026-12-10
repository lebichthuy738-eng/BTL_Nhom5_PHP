<?php
  $title = 'Nhập hàng';
  $st = ['completed' => ['Hoàn thành', 'ok'], 'cancelled' => ['Đã hủy', 'off']];
?>
<div class="head">
  <h2>📥 Lịch sử nhập hàng</h2>
  <?php if (Auth::isAdmin()): ?>
    <a class="btn primary" href="<?= url('purchases/create') ?>">＋ Lập phiếu nhập</a>
  <?php endif; ?>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="purchases/index">
    <input type="hidden" name="size" value="<?= $page['size'] ?>">
    <input name="q" placeholder="Mã phiếu nhập…" value="<?= e($filters['q']) ?>">
    Từ <input type="date" name="from" value="<?= e(get('from')) ?>"> đến <input type="date" name="to" value="<?= e(get('to')) ?>">
    <select name="supplier">
      <option value="">Mọi nhà cung cấp</option>
      <?php foreach ($suppliers as $s): ?>
        <option value="<?= $s['id'] ?>" <?= get('supplier') == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status">
      <option value="">Mọi trạng thái</option>
      <option value="completed" <?= get('status') === 'completed' ? 'selected' : '' ?>>Hoàn thành</option>
      <option value="cancelled" <?= get('status') === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
    </select>
    <button class="btn">Lọc</button>
    <a class="btn" href="<?= e(url('purchases/export', $filters)) ?>">⬇ Xuất Excel</a>
  </form>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>Mã phiếu</th>
          <th>Ngày</th>
          <th>Nhà cung cấp</th>
          <th>Người lập</th>
          <th class="r">Tổng tiền</th>
          <th>Trạng thái</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr class="<?= $o['status'] === 'cancelled' ? 'muted-row' : '' ?>">
            <td><?= e($o['order_code']) ?></td>
            <td><?= date_vn($o['created_at'], true) ?></td>
            <td><?= e($o['supplier_name']) ?></td>
            <td><?= e($o['user_name']) ?></td>
            <td class="r"><?= money($o['total']) ?></td>
            <td><span class="tag <?= $st[$o['status']][1] ?>"><?= $st[$o['status']][0] ?></span></td>
            <td class="actions">
              <a class="btn sm" href="<?= url('purchases/view', ['id' => $o['id']]) ?>">👁 Chi tiết</a>
              <?php if (Auth::isAdmin() && $o['status'] === 'completed'): ?>
                <a class="btn sm primary" href="<?= url('purchases/edit', ['id' => $o['id']]) ?>">✏️ Sửa</a>
                <a class="btn sm danger-btn" href="<?= url('purchases/view', ['id' => $o['id']]) ?>#huy">🗑 Hủy</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; if (!$orders): ?>
        <tr>
          <td colspan="7" class="muted center">Không có phiếu nhập nào</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php list_pager($page, 'purchases/index', 'phiếu nhập', $filters); ?>
</div>
