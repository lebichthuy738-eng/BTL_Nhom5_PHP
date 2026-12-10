<nav class="filters" aria-label="<?= e('Phân trang ' . $unit) ?>">
  <span>Đang hiển thị <?= count($page['rows']) ?>/<?= $page['total'] ?> <?= e($unit) ?></span>
  <form method="get" class="inline">
    <input type="hidden" name="r" value="<?= e($route) ?>">
    <?php foreach ($filters as $key => $value): ?>
      <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
    <?php endforeach; ?>
    <label>Số dòng/trang
      <select name="<?= e($page['sizeKey']) ?>" onchange="this.form.submit()">
        <?php foreach ([10, 20, 50] as $n): ?>
          <option <?= $page['size'] === $n ? 'selected' : '' ?>><?= $n ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <noscript><button class="btn">Áp dụng</button></noscript>
  </form>
  <?php
    $current = $page['number'];
    $last = $page['pages'];
    $link = fn($n) => e(url($route, array_merge($filters, [$page['pageKey'] => $n, $page['sizeKey'] => $page['size']])));
    $numbers = array_unique(array_filter([1, $current - 1, $current, $current + 1, $last], fn($n) => $n >= 1 && $n <= $last));
    sort($numbers);
    $previous = 0;
  ?>
  <?php if ($current > 1): ?><a class="btn sm" href="<?= $link($current - 1) ?>">Trang trước</a><?php endif; ?>
  <?php foreach ($numbers as $number): ?>
    <?php if ($number > $previous + 1): ?><span>…</span><?php endif; ?>
    <?php if ($number === $current): ?><b aria-current="page"><?= $number ?></b>
    <?php else: ?><a class="btn sm" href="<?= $link($number) ?>"><?= $number ?></a><?php endif; ?>
    <?php $previous = $number; ?>
  <?php endforeach; ?>
  <?php if ($current < $last): ?><a class="btn sm" href="<?= $link($current + 1) ?>">Trang sau</a><?php endif; ?>
</nav>
