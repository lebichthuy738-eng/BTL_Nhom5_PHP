<?php $title = 'Danh mục sản phẩm'; $isAdmin = Auth::isAdmin(); $isEdit = !empty($edit); ?>
<link rel="stylesheet" href="<?= asset('css/module.css') ?>">
<div class="module-page">
  <header class="module-heading">
    <div><p class="eyebrow">QUẢN LÝ HÀNG HÓA</p><h2>Danh mục sản phẩm</h2><p class="module-subtitle">Phân loại sản phẩm để tra cứu và quản lý thuận tiện.</p></div>
    <?php if ($isAdmin): ?><a class="btn primary" href="#category-form">＋ Thêm danh mục</a><?php endif; ?>
  </header>
  <?php if ($isAdmin): ?>
  <details class="card module-form" id="category-form" <?= $isEdit ? 'open' : '' ?>><summary><?= $isEdit ? 'Sửa danh mục' : 'Thêm danh mục mới' ?></summary>
    <form method="post" action="<?= url('categories/save') ?>" class="form module-form-grid"><?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
      <label>Tên danh mục <span class="required-mark">*</span><input name="name" required maxlength="150" placeholder="Ví dụ: Đồ uống" value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Mô tả<textarea name="description" rows="2" placeholder="Mô tả ngắn về danh mục..."><?= e($edit['description'] ?? '') ?></textarea></label>
      <div class="row module-form-actions"><button class="btn primary">Lưu danh mục</button><?php if ($isEdit): ?><a class="btn" href="<?= url('categories/index') ?>">Hủy</a><?php endif; ?></div>
    </form>
  </details><?php endif; ?>
  <section class="card module-list">
    <div class="list-heading"><div><h3>Danh sách danh mục</h3><span class="muted"><?= count($items) ?> danh mục</span></div><div class="export-actions">
      <a class="btn" href="<?= url('categories/export', ['q' => get('q')]) ?>">↓ Xuất Excel</a><a class="btn btn-subtle" href="<?= url('categories/export', ['q' => get('q'), 'format' => 'csv']) ?>">CSV</a>
    </div></div>
    <form class="module-filters" method="get"><input type="hidden" name="r" value="categories/index"><label class="search-field"><span aria-hidden="true">⌕</span><input name="q" placeholder="Tìm tên hoặc mô tả danh mục..." value="<?= e(get('q')) ?>"></label>
      <button class="btn">Tìm kiếm</button><?php if (get('q') !== ''): ?><a class="btn btn-subtle" href="<?= url('categories/index') ?>">Xóa lọc</a><?php endif; ?></form>
    <div class="scroll module-table-wrap"><table class="table module-table"><thead><tr><th>Tên danh mục</th><th>Mô tả</th><th class="r">Số sản phẩm</th><?php if ($isAdmin): ?><th class="actions-heading">Thao tác</th><?php endif; ?></tr></thead><tbody>
      <?php foreach ($items as $c): ?><tr><td><strong><?= e($c['name']) ?></strong></td><td class="muted"><?= e($c['description'] ?: '—') ?></td><td class="r"><span class="count-pill"><?= (int) $c['product_count'] ?></span></td><?php if ($isAdmin): ?><td class="actions"><a class="btn sm" href="<?= url('categories/index', ['id' => $c['id']]) ?>">Sửa</a><form method="post" action="<?= url('categories/delete') ?>" data-confirm="Xóa danh mục này?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn sm danger-btn">Xóa</button></form></td><?php endif; ?></tr>
      <?php endforeach; if (!$items): ?><tr><td colspan="<?= $isAdmin ? 4 : 3 ?>" class="empty-state">Không tìm thấy danh mục phù hợp.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
</div>
