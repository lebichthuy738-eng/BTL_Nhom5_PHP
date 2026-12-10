<?php $title = 'Sửa phiếu ' . $o['order_code']; ?>
<div class="head">
  <h2>✏️ Sửa phiếu nhập <?= e($o['order_code']) ?></h2>
  <a class="btn" href="<?= url('purchases/view', ['id' => $o['id']]) ?>">← Quay lại</a>
</div>
<form method="post" action="<?= url('purchases/update') ?>" class="card">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>">
  <div class="form cols">
    <label>Nhà cung cấp
    <select name="supplier_id">
      <?php foreach ($suppliers as $s): ?>
        <option value="<?= $s['id'] ?>" <?= $o['supplier_id'] == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
      <?php endforeach; ?>
    </select>
    </label>
    <label>Ghi chú<input name="note" value="<?= e($o['note']) ?>"></label>
  </div>
  <p class="muted">Đổi số lượng sẽ tự cộng/trừ phần chênh lệch vào tồn kho và ghi vào lịch sử kho. Không thể thêm/bớt dòng sản phẩm; muốn vậy hãy hủy phiếu và lập phiếu mới.</p>
  <div class="scroll">
    <table class="table">
      <thead>
        <tr>
          <th>Sản phẩm</th>
          <th>Số lượng</th>
          <th>Giá nhập</th>
          <th>HSD</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $i): ?>
          <tr>
            <td><?= e($i['name']) ?> <small class="muted">(<?= e($i['barcode']) ?>)</small></td>
            <td><input type="number" step="any" min="0.01" name="lines[<?= $i['id'] ?>][qty]" value="<?= e($i['quantity']) ?>" required></td>
            <td><input type="number" step="any" min="0" name="lines[<?= $i['id'] ?>][cost]" value="<?= e($i['cost_price']) ?>" required></td>
            <td><input type="date" name="lines[<?= $i['id'] ?>][expiry]" value="<?= e($i['expiry_date']) ?>"></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="row"><button class="btn primary">Lưu thay đổi</button><a class="btn" href="<?= url('purchases/view', ['id' => $o['id']]) ?>">Hủy</a></div>
</form>
