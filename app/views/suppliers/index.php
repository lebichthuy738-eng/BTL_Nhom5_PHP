<?php $title = 'Nhà cung cấp'; $isAdmin = Auth::isAdmin(); $isEdit = !empty($edit); ?>
<h2>🚚 Nhà cung cấp</h2>
<div class="<?= $isAdmin ? 'grid2' : '' ?>">
<?php if ($isAdmin): ?>
  <div class="card"><h3><?= $isEdit ? 'Sửa nhà cung cấp' : 'Thêm nhà cung cấp' ?></h3>
    <form method="post" action="<?= url('suppliers/save') ?>" class="form"><?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
      <label>Tên nhà cung cấp *<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Người liên hệ<input name="contact_person" value="<?= e($edit['contact_person'] ?? '') ?>"></label>
      <label>Điện thoại<input name="phone" value="<?= e($edit['phone'] ?? '') ?>"></label>
      <label>Email<input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></label>
      <label>Địa chỉ<textarea name="address" rows="2"><?= e($edit['address'] ?? '') ?></textarea></label>
      <label>Ghi chú<textarea name="notes" rows="2"><?= e($edit['notes'] ?? '') ?></textarea></label>
      <label class="check"><input type="checkbox" name="active" value="1" <?= (!$isEdit || $edit['active']) ? 'checked' : '' ?>> Đang hoạt động</label>
      <div class="row"><button class="btn primary">Lưu</button><?php if ($isEdit): ?><a class="btn" href="<?= url('suppliers/index') ?>">Hủy</a><?php endif; ?></div>
    </form></div>
<?php endif; ?>
  <div class="card"><h3>Danh sách (<?= count($items) ?>)</h3>
    <table class="table"><thead><tr><th>Tên</th><th>Liên hệ</th><th>SĐT</th><th>Trạng thái</th><?= $isAdmin ? '<th></th>' : '' ?></tr></thead><tbody>
    <?php foreach ($items as $s): ?><tr><td><?= e($s['name']) ?></td><td><?= e($s['contact_person']) ?></td><td><?= e($s['phone']) ?></td>
      <td><span class="tag <?= $s['active'] ? 'ok' : 'off' ?>"><?= $s['active'] ? 'Hoạt động' : 'Ngừng' ?></span></td>
      <?php if ($isAdmin): ?><td class="actions"><a href="<?= url('suppliers/index', ['id' => $s['id']]) ?>">Sửa</a>
        <form method="post" action="<?= url('suppliers/delete') ?>" data-confirm="Xóa nhà cung cấp này?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="link danger">Xóa</button></form></td><?php endif; ?></tr>
    <?php endforeach; ?></tbody></table></div>
</div>
