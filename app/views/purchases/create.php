<?php $title = 'Lập phiếu nhập'; ?>
<link rel="stylesheet" href="<?= asset('css/purchase.css') ?>">
<div class="head purchase-page-head">
  <h2>📥 Lập phiếu nhập hàng</h2>
  <a class="btn" href="<?= url('purchases/index') ?>">← Quay lại</a>
</div>
<form method="post" action="<?= url('purchases/store') ?>" class="card purchase-form" id="purchaseForm" data-lookup="<?= url('products/lookup') ?>" data-prefill="<?= e($prefill ?? '') ?>">
  <?= csrf_field() ?>
  <div class="form cols purchase-meta">
    <label>Nhà cung cấp <span class="required-mark">*</span>
    <select name="supplier_id" required>
      <option value="">-- Chọn nhà cung cấp --</option>
      <?php foreach ($suppliers as $s): ?>
        <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
      <?php endforeach; ?>
    </select>
    </label>
    <label>Ghi chú<input name="note" placeholder="Ghi chú phiếu nhập..."></label>
  </div>
  <section class="purchase-scan" aria-labelledby="scanHeading">
    <h3 id="scanHeading">Quét mã vạch / Tìm sản phẩm</h3>
    <label class="scanbox" for="scan"><span aria-hidden="true">▥</span><input id="scan" autocomplete="off" placeholder="Quét hoặc nhập mã vạch sản phẩm..." autofocus></label>
    <p class="muted scan-help">Quét mã vạch rồi nhấn Enter để thêm sản phẩm.</p>
    <p id="scanStatus" class="purchase-status" role="status" aria-live="polite" hidden></p>
  </section>
  <section class="purchase-lines" aria-labelledby="linesHeading">
    <h3 id="linesHeading">Danh sách sản phẩm nhập</h3>
    <div class="scroll purchase-table-scroll">
      <table class="table purchase-table" id="lines">
        <thead>
          <tr>
            <th>Mã vạch</th>
            <th>Sản phẩm</th>
            <th>SL nhập</th>
            <th>Giá nhập</th>
            <th>Giá bán</th>
            <th>Hạn sử dụng</th>
            <th><span class="sr-only">Thao tác</span></th>
          </tr>
        </thead>
        <tbody>
          <tr class="purchase-empty">
            <td colspan="7">Chưa có sản phẩm. Quét mã vạch để bắt đầu.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
  <div class="purchase-footer">
    <label class="check purchase-cost-check"><input type="checkbox" name="update_cost" value="1" checked> Cập nhật giá vốn bình quân của sản phẩm</label>
    <div class="purchase-total"><span>Tổng tiền</span><strong id="grand">0 đ</strong></div>
  </div>
  <div class="purchase-submit-row">
    <p id="formStatus" class="purchase-status" role="status" aria-live="polite" hidden></p>
    <button class="btn primary" id="savePurchase" type="submit" disabled>Lưu phiếu nhập</button>
  </div>
</form>
<template id="newCats">
  <?php foreach ($categories as $c): ?>
    <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
  <?php endforeach; ?>
</template>
<script src="<?= asset('js/purchase.js') ?>"></script>
