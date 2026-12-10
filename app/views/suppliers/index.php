<?php
  $title = 'Nhà cung cấp';
  $isAdmin = Auth::isAdmin();
  $isEdit = !empty($edit);
?>
<h2>🚚 Nhà cung cấp</h2>
<?php if ($isAdmin): ?>
  <details class="card" <?= $isEdit ? 'open' : '' ?>>
    <summary><b><?= $isEdit ? 'Sửa nhà cung cấp' : '＋ Thêm nhà cung cấp mới' ?></b></summary>
    <form method="post" action="<?= url('suppliers/save') ?>" class="form cols">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
      <label>Tên nhà cung cấp *<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Người liên hệ<input name="contact_person" value="<?= e($edit['contact_person'] ?? '') ?>"></label>
      <label>Điện thoại<input name="phone" value="<?= e($edit['phone'] ?? '') ?>"></label>
      <label>Email<input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></label>
      <label>Địa chỉ<textarea name="address" rows="2"><?= e($edit['address'] ?? '') ?></textarea></label>
      <label>Ghi chú<textarea name="notes" rows="2"><?= e($edit['notes'] ?? '') ?></textarea></label>
      <label class="check"><input type="checkbox" name="active" value="1" <?= (!$isEdit || $edit['active']) ? 'checked' : '' ?>> Đang hoạt động</label>
      <div class="row full">
        <button class="btn primary">Lưu</button>
        <?php if ($isEdit): ?>
          <a class="btn" href="<?= url('suppliers/index') ?>">Hủy</a>
        <?php endif; ?>
      </div>
    </form>
  </details>
<?php endif; ?>
<div class="card">
  <div class="head">
    <h3>Danh sách (<?= $page['total'] ?>)</h3>
    <a class="btn" href="<?= url('suppliers/export', ['q' => get('q'), 'status' => get('status')]) ?>">⬇ Xuất Excel</a>
  </div>
  <form class="filters" method="get">
    <input type="hidden" name="r" value="suppliers/index">
    <input type="hidden" name="size" value="<?= $page['size'] ?>">
    <input name="q" placeholder="Tìm tên, người liên hệ, điện thoại hoặc email…" value="<?= e(get('q')) ?>">
    <select name="status">
      <option value="">Mọi trạng thái</option>
      <option value="active" <?= get('status') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
      <option value="inactive" <?= get('status') === 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động</option>
    </select>
    <button class="btn">Lọc</button>
    <?php if (get('q') !== '' || get('status') !== ''): ?>
      <a class="btn" href="<?= url('suppliers/index') ?>">Xóa lọc</a>
    <?php endif; ?>
  </form>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>Tên</th>
          <th>Liên hệ</th>
          <th>SĐT</th>
          <th>Trạng thái</th>
          <?php if ($isAdmin): ?>
            <th></th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $s): ?>
          <tr>
            <td><?= e($s['name']) ?></td>
            <td><?= e($s['contact_person']) ?></td>
            <td><?= e($s['phone']) ?></td>
            <td><span class="tag <?= $s['active'] ? 'ok' : 'off' ?>"><?= $s['active'] ? 'Hoạt động' : 'Ngừng' ?></span></td>
            <?php if ($isAdmin): ?>
              <td class="actions">
                <a href="<?= url('suppliers/index', ['id' => $s['id']]) ?>">Sửa</a>
                <form method="post" action="<?= url('suppliers/delete') ?>" data-confirm="Xóa nhà cung cấp này?">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="link danger">Xóa</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; if (!$items): ?>
        <tr>
          <td colspan="<?= $isAdmin ? 5 : 4 ?>" class="muted center">Không có nhà cung cấp phù hợp</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php list_pager($page, 'suppliers/index', 'nhà cung cấp', $filters); ?>
</div>
