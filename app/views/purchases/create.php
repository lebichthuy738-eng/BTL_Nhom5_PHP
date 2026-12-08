<?php $title = 'Lập phiếu nhập'; ?>
<div class="head"><h2>📥 Lập phiếu nhập hàng</h2><a class="btn" href="<?= url('purchases/index') ?>">← Quay lại</a></div>
<form method="post" action="<?= url('purchases/store') ?>" class="card" id="purchaseForm" data-lookup="<?= url('products/lookup') ?>" data-prefill="<?= e($prefill ?? '') ?>"><?= csrf_field() ?>
  <div class="form cols">
    <label>Nhà cung cấp *<select name="supplier_id" required><option value="">-- Chọn --</option><?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
    <label>Ghi chú<input name="note"></label>
  </div>
  <label class="scanbox">🔎 Quét mã vạch rồi nhấn Enter<input id="scan" placeholder="Quét mã vạch sản phẩm nhập kho" autofocus></label>
  <div class="scroll"><table class="table" id="lines"><thead><tr><th>Mã vạch</th><th>Sản phẩm</th><th>SL nhập</th><th>Giá nhập</th><th>Giá bán</th><th>HSD</th><th></th></tr></thead><tbody></tbody></table></div>
  <label class="check"><input type="checkbox" name="update_cost" value="1" checked> Cập nhật giá vốn bình quân của sản phẩm</label>
  <p class="r"><b>Tổng tiền: <span id="grand">0 đ</span></b></p>
  <button class="btn primary">Lưu phiếu nhập</button>
</form>
<template id="newCats"><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></template>
<script src="<?= asset('js/purchase.js') ?>"></script>
