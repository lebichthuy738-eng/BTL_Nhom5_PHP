<?php $title = 'Nhà cung cấp'; $isAdmin = Auth::isAdmin(); $isEdit = !empty($edit); ?>
<link rel="stylesheet" href="<?= asset('css/module.css') ?>">
<div class="module-page">
  <header class="module-heading"><div><p class="eyebrow">QUẢN LÝ ĐỐI TÁC</p><h2>Nhà cung cấp</h2><p class="module-subtitle">Lưu thông tin liên hệ và theo dõi trạng thái các nhà cung cấp.</p></div><?php if ($isAdmin): ?><a class="btn primary" href="#supplier-form">＋ Thêm nhà cung cấp</a><?php endif; ?></header>
  <?php if ($isAdmin): ?>
  <details class="card module-form" id="supplier-form" <?= $isEdit ? 'open' : '' ?>><summary><?= $isEdit ? 'Sửa thông tin nhà cung cấp' : 'Thêm nhà cung cấp mới' ?></summary>
    <form method="post" action="<?= url('suppliers/save') ?>" class="form module-form-grid supplier-form-grid"><?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
      <label>Tên nhà cung cấp <span class="required-mark">*</span><input name="name" required maxlength="180" placeholder="Tên doanh nghiệp / cửa hàng" value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Người liên hệ<input name="contact_person" placeholder="Họ tên người phụ trách" value="<?= e($edit['contact_person'] ?? '') ?>"></label>
      <label>Điện thoại<input name="phone" type="tel" placeholder="Số điện thoại" value="<?= e($edit['phone'] ?? '') ?>"></label>
      <label>Email<input type="email" name="email" placeholder="email@example.com" value="<?= e($edit['email'] ?? '') ?>"></label>
      <label>Địa chỉ<textarea name="address" rows="2" placeholder="Địa chỉ nhà cung cấp..."><?= e($edit['address'] ?? '') ?></textarea></label>
      <label>Ghi chú<textarea name="notes" rows="2" placeholder="Thông tin bổ sung..."><?= e($edit['notes'] ?? '') ?></textarea></label>
      <label class="check supplier-active"><input type="checkbox" name="active" value="1" <?= (!$isEdit || $edit['active']) ? 'checked' : '' ?>> Đang hoạt động</label>
      <div class="row module-form-actions"><button class="btn primary">Lưu nhà cung cấp</button><?php if ($isEdit): ?><a class="btn" href="<?= url('suppliers/index') ?>">Hủy</a><?php endif; ?></div>
    </form>
  </details><?php endif; ?>
  <section class="card module-list"><div class="list-heading"><div><h3>Danh sách nhà cung cấp</h3><span class="muted"><?= count($items) ?> nhà cung cấp</span></div><div class="export-actions">
    <a class="btn" href="<?= url('suppliers/export', ['q' => get('q'), 'status' => get('status')]) ?>">↓ Xuất Excel</a><a class="btn btn-subtle" href="<?= url('suppliers/export', ['q' => get('q'), 'status' => get('status'), 'format' => 'csv']) ?>">CSV</a>
  </div></div>
    <form class="module-filters" method="get"><input type="hidden" name="r" value="suppliers/index"><label class="search-field"><span aria-hidden="true">⌕</span><input name="q" placeholder="Tìm tên, người liên hệ, điện thoại hoặc email..." value="<?= e(get('q')) ?>"></label>
      <select name="status"><option value="">Mọi trạng thái</option><option value="active" <?= get('status') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option><option value="inactive" <?= get('status') === 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động</option></select><button class="btn">Lọc</button><?php if (get('q') !== '' || get('status') !== ''): ?><a class="btn btn-subtle" href="<?= url('suppliers/index') ?>">Xóa lọc</a><?php endif; ?></form>
    <div class="scroll module-table-wrap"><table class="table module-table"><thead><tr><th>Nhà cung cấp</th><th>Liên hệ</th><th>Điện thoại</th><th>Email</th><th>Trạng thái</th><?php if ($isAdmin): ?><th class="actions-heading">Thao tác</th><?php endif; ?></tr></thead><tbody>
      <?php foreach ($items as $s): ?><tr><td><strong><?= e($s['name']) ?></strong><small class="table-secondary"><?= e($s['address'] ?: '') ?></small></td><td><?= e($s['contact_person'] ?: '—') ?></td><td><?= e($s['phone'] ?: '—') ?></td><td><?= e($s['email'] ?: '—') ?></td><td><span class="tag <?= $s['active'] ? 'ok' : 'off' ?>"><?= $s['active'] ? 'Hoạt động' : 'Ngừng' ?></span></td>
        <?php if ($isAdmin): ?><td class="actions"><a class="btn sm" href="<?= url('suppliers/index', ['id' => $s['id']]) ?>">Sửa</a><form method="post" action="<?= url('suppliers/delete') ?>" data-confirm="Xóa nhà cung cấp này?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn sm danger-btn">Xóa</button></form></td><?php endif; ?></tr>
      <?php endforeach; if (!$items): ?><tr><td colspan="<?= $isAdmin ? 6 : 5 ?>" class="empty-state">Không tìm thấy nhà cung cấp phù hợp.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
</div>
