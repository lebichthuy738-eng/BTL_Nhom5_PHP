<?php $title = 'Danh mục sản phẩm'; $isAdmin = Auth::isAdmin(); $isEdit = !empty($edit); ?>
<h2>🗂️ Danh mục sản phẩm</h2>
<div class="<?= $isAdmin ? 'grid2' : '' ?>">
<?php if ($isAdmin): ?>
  <div class="card"><h3><?= $isEdit ? 'Sửa danh mục' : 'Thêm danh mục' ?></h3>
    <form method="post" action="<?= url('categories/save') ?>" class="form"><?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
      <label>Tên danh mục *<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Mô tả<textarea name="description" rows="3"><?= e($edit['description'] ?? '') ?></textarea></label>
      <div class="row"><button class="btn primary">Lưu</button><?php if ($isEdit): ?><a class="btn" href="<?= url('categories/index') ?>">Hủy</a><?php endif; ?></div>
    </form></div>
<?php endif; ?>
  <div class="card"><h3>Danh sách (<?= count($items) ?>)</h3>
    <table class="table"><thead><tr><th>Tên</th><th>Mô tả</th><th>Số SP</th><?= $isAdmin ? '<th></th>' : '' ?></tr></thead><tbody>
    <?php foreach ($items as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= e($c['description']) ?></td><td><?= (int) $c['product_count'] ?></td>
      <?php if ($isAdmin): ?><td class="actions"><a href="<?= url('categories/index', ['id' => $c['id']]) ?>">Sửa</a>
        <form method="post" action="<?= url('categories/delete') ?>" data-confirm="Xóa danh mục này?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="link danger">Xóa</button></form></td><?php endif; ?></tr>
    <?php endforeach; ?></tbody></table></div>
</div>
