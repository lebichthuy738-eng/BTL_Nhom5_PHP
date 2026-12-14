<?php
$title = 'Danh mục sản phẩm';
$isAdmin = Auth::isAdmin();
$isEdit = !empty($edit['id']);
$formOpen = !empty($edit);
$filterQuery = array_filter(['q' => get('q'), 'status' => get('status')], static fn($v) => $v !== '');
?>
<h2>🗂️ Danh mục sản phẩm</h2>
<?php if ($isAdmin): ?>
<details class="card" <?= $formOpen ? 'open' : '' ?>><summary><b><?= $isEdit ? 'Sửa danh mục' : '＋ Thêm danh mục mới' ?></b></summary>
  <form method="post" action="<?= url('categories/save') ?>" class="form cols"><?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
    <label>Tên danh mục *<input name="name" required maxlength="<?= Category::MAX_NAME ?>" value="<?= e($edit['name'] ?? '') ?>"></label>
    <label>Trạng thái<select name="active">
      <option value="1" <?= !isset($edit['active']) || (int) $edit['active'] === 1 ? 'selected' : '' ?>>Hoạt động</option>
      <option value="0" <?= isset($edit['active']) && (int) $edit['active'] === 0 ? 'selected' : '' ?>>Đã ẩn</option>
    </select></label>
    <label class="full">Mô tả<?= !$isEdit ? ' *' : '' ?><textarea name="description" rows="3" <?= !$isEdit ? 'required' : '' ?>><?= e($edit['description'] ?? '') ?></textarea></label>
    <div class="row full"><button class="btn primary">Lưu</button><?php if ($formOpen): ?><a class="btn" href="<?= url('categories/index') ?>">Hủy</a><?php endif; ?></div>
  </form>
</details>
<?php endif; ?>
<div class="card">
  <div class="head"><h3>Danh sách (<?= count($items) ?>)</h3><a class="btn" href="<?= url('categories/export', ['q' => get('q'), 'status' => get('status')]) ?>">⬇ Xuất Excel</a></div>
  <form class="filters" method="get"><input type="hidden" name="r" value="categories/index">
    <input name="q" placeholder="Tìm tên hoặc mô tả danh mục…" value="<?= e(get('q')) ?>">
    <select name="status">
      <option value="">Mọi trạng thái</option>
      <option value="active" <?= get('status') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
      <option value="hidden" <?= get('status') === 'hidden' ? 'selected' : '' ?>>Đã ẩn</option>
    </select>
    <button class="btn">Lọc</button><?php if (get('q') !== '' || get('status') !== ''): ?><a class="btn" href="<?= url('categories/index') ?>">Xóa lọc</a><?php endif; ?>
  </form>
  <div class="scroll"><table class="table"><thead><tr><th>Tên danh mục</th><th>Mô tả</th><th class="r">Số sản phẩm</th><th>Trạng thái</th><?php if ($isAdmin): ?><th></th><?php endif; ?></tr></thead><tbody>
    <?php foreach ($items as $c): ?><tr class="<?= $c['active'] ? '' : 'muted-row' ?>">
      <td><?= e($c['name']) ?></td><td><?= e($c['description']) ?></td><td class="r"><?= (int) $c['product_count'] ?></td>
      <td><span class="tag <?= $c['active'] ? 'ok' : 'off' ?>"><?= $c['active'] ? 'Hoạt động' : 'Ẩn' ?></span></td>
      <?php if ($isAdmin): ?><td class="actions"><a href="<?= url('categories/index', ['id' => $c['id']]) ?>">Sửa</a>
        <form method="post" action="<?= url('categories/toggle', $filterQuery) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="link"><?= $c['active'] ? 'Ẩn' : 'Hiện' ?></button></form>
        <form method="post" action="<?= url('categories/delete') ?>" data-confirm="Xóa danh mục này?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="link danger">Xóa</button></form></td><?php endif; ?></tr>
    <?php endforeach; if (!$items): ?><tr><td colspan="<?= $isAdmin ? 5 : 4 ?>" class="muted center">Không có danh mục phù hợp</td></tr><?php endif; ?>
  </tbody></table></div>
</div>
<script>
document.addEventListener('click', function (e) {
  if (e.target && e.target.closest('.pagination-clear-btn')) {
    e.preventDefault();
    e.stopImmediatePropagation();
    window.location.assign(<?= json_encode(url('categories/index')) ?>);
  }
}, true);
</script>
