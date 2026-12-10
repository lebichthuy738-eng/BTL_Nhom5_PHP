<?php
  $current = (int) $page['number'];
  $last = (int) $page['pages'];
  $total = (int) $page['total'];
  $shown = count($page['rows']);
  $first = $shown ? ($current - 1) * $page['size'] + 1 : 0;
  $end = $shown ? $first + $shown - 1 : 0;
  $link = fn($n) => e(url($route, array_merge($filters, [$page['pageKey'] => $n, $page['sizeKey'] => $page['size']])));
  $numbers = array_unique(array_filter([1, $current - 1, $current, $current + 1, $last], fn($n) => $n >= 1 && $n <= $last));
  sort($numbers);
  $previous = 0;
?>
<nav class="list-pager" aria-label="<?= e('Phân trang ' . $unit) ?>">
  <div class="list-pager-meta">
    <span class="list-pager-count">Hiển thị <strong><?= $first ?>–<?= $end ?></strong> trong <strong><?= $total ?></strong> <?= e($unit) ?></span>
    <form method="get" class="list-pager-size">
      <input type="hidden" name="r" value="<?= e($route) ?>">
      <?php foreach ($filters as $key => $value): ?>
        <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
      <?php endforeach; ?>
      <label for="<?= e('pager-size-' . $page['sizeKey']) ?>">Số dòng/trang</label>
      <select id="<?= e('pager-size-' . $page['sizeKey']) ?>" name="<?= e($page['sizeKey']) ?>" onchange="this.form.submit()">
        <?php foreach ([10, 20, 50] as $n): ?>
          <option value="<?= $n ?>" <?= $page['size'] === $n ? 'selected' : '' ?>><?= $n ?></option>
        <?php endforeach; ?>
      </select>
      <noscript><button class="btn sm">Áp dụng</button></noscript>
    </form>
  </div>
  <div class="list-pager-pages">
    <?php if ($current > 1): ?>
      <a class="list-pager-arrow" href="<?= $link($current - 1) ?>" aria-label="Trang trước">‹ <span>Trước</span></a>
    <?php else: ?>
      <span class="list-pager-arrow is-disabled" aria-disabled="true">‹ <span>Trước</span></span>
    <?php endif; ?>
    <?php foreach ($numbers as $number): ?>
      <?php if ($number > $previous + 1): ?><span class="list-pager-ellipsis" aria-hidden="true">…</span><?php endif; ?>
      <?php if ($number === $current): ?>
        <span class="list-pager-number is-current" aria-current="page"><?= $number ?></span>
      <?php else: ?>
        <a class="list-pager-number" href="<?= $link($number) ?>" aria-label="Trang <?= $number ?>"><?= $number ?></a>
      <?php endif; ?>
      <?php $previous = $number; ?>
    <?php endforeach; ?>
    <?php if ($current < $last): ?>
      <a class="list-pager-arrow" href="<?= $link($current + 1) ?>" aria-label="Trang sau"><span>Sau</span> ›</a>
    <?php else: ?>
      <span class="list-pager-arrow is-disabled" aria-disabled="true"><span>Sau</span> ›</span>
    <?php endif; ?>
  </div>
</nav>
