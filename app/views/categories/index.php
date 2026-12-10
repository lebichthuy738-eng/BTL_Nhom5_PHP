<?php
  $title = 'Danh mục sản phẩm';
  $isAdmin = Auth::isAdmin();
  $isEdit = !empty($edit);
?>
<h2>🗂️ Danh mục sản phẩm</h2>
<?php if ($isAdmin): ?>
  <details class="card" <?= $isEdit ? 'open' : '' ?>>
    <summary><b><?= $isEdit ? 'Sửa danh mục' : '＋ Thêm danh mục mới' ?></b></summary>
    <form method="post" action="<?= url('categories/save') ?>" class="form cols">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
      <label>Tên danh mục *<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Mô tả<textarea name="description" rows="3"><?= e($edit['description'] ?? '') ?></textarea></label>
      <div class="row full">
        <button class="btn primary">Lưu</button>
        <?php if ($isEdit): ?>
          <a class="btn" href="<?= url('categories/index') ?>">Hủy</a>
        <?php endif; ?>
      </div>
    </form>
  </details>
<?php endif; ?>
<div class="card">
  <div class="head">
    <h3>Danh sách (<?= $page['total'] ?>)</h3>
    <a class="btn" href="<?= url('categories/export', ['q' => get('q')]) ?>">⬇ Xuất Excel</a>
  </div>
  <form class="filters" method="get">
    <input type="hidden" name="r" value="categories/index">
    <input type="hidden" name="size" value="<?= $page['size'] ?>">
    <input name="q" placeholder="Tìm tên hoặc mô tả danh mục…" value="<?= e(get('q')) ?>">
    <button class="btn">Tìm kiếm</button>
    <?php if (get('q') !== ''): ?>
      <a class="btn" href="<?= url('categories/index') ?>">Xóa lọc</a>
    <?php endif; ?>
  </form>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>Tên danh mục</th>
          <th>Mô tả</th>
          <th class="r">Số sản phẩm</th>
          <?php if ($isAdmin): ?>
            <th></th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $c): ?>
          <tr>
            <td><?= e($c['name']) ?></td>
            <td><?= e($c['description']) ?></td>
            <td class="r"><?= (int) $c['product_count'] ?></td>
            <?php if ($isAdmin): ?>
              <td class="actions">
                <a href="<?= url('categories/index', ['id' => $c['id']]) ?>">Sửa</a>
                <form method="post" action="<?= url('categories/delete') ?>" data-confirm="Xóa danh mục này?">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="link danger">Xóa</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; if (!$items): ?>
        <tr>
          <td colspan="<?= $isAdmin ? 4 : 3 ?>" class="muted center">Không có danh mục phù hợp</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php list_pager($page, 'categories/index', 'danh mục', $filters); ?>
</div>
