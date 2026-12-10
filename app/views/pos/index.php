<?php $title = 'Bán hàng POS'; ?>
<h2>Bán hàng POS</h2>
<div class="pos" id="pos" data-csrf="<?= csrf_token() ?>" data-checkout="<?= url('pos/checkout') ?>"
     data-bank='<?= e(json_encode($bank, JSON_UNESCAPED_UNICODE)) ?>' data-store="<?= e(Setting::get('store_name')) ?>">
  <section class="card pos-left">
    <label class="scanbox">Quét mã vạch hoặc tìm sản phẩm<input id="search" autofocus autocomplete="off" placeholder="Quét mã vạch rồi nhấn Enter…"></label>
    <div id="results" class="results"></div>
    <div class="grid-products" id="grid"></div>
  </section>
  <section class="card pos-right">
    <div class="head">
      <h3>Giỏ hàng</h3>
      <button class="link danger" id="clear" hidden>Xóa giỏ hàng</button>
    </div>
    <div class="scroll">
      <table class="table" id="cart">
        <thead>
          <tr>
            <th>Sản phẩm</th>
            <th>SL</th>
            <th class="r">Thành tiền</th>
            <th></th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
    <p id="empty" class="muted center">Giỏ hàng trống</p>
    <div class="total"><span>Tổng tiền</span><b id="total">0 đ</b></div>
    <button class="btn primary block big" id="payBtn" disabled>Thanh toán (F9)</button>
  </section>
  <div class="modal" id="payModal" hidden>
    <div class="modal-box">
      <h3>Thanh toán</h3>
      <p class="total"><span>Cần thu</span><b id="payTotal"></b></p>
      <div class="seg"><label><input type="radio" name="method" value="cash" checked> Tiền mặt</label><label><input type="radio" name="method" value="transfer"> VietQR</label></div>
      <div id="cashBox">
        <label>Khách đưa<input id="paid" type="number" min="0" step="1000"></label>
        <p>Tiền thừa: <b id="change">0 đ</b></p>
      </div>
      <div id="qrBox" hidden class="center">
        <img id="qrImg" alt="VietQR" width="260">
        <p class="muted">Quét mã để chuyển khoản, sau đó xác nhận khi khách đã chuyển.</p>
      </div>
      <p id="payError" class="alert error" hidden></p>
      <div class="row"><button class="btn primary" id="confirmPay">Xác nhận thanh toán</button><button class="btn" id="cancelPay">Hủy</button></div>
    </div>
  </div>
</div>
<script>
  window.POS_PRODUCTS = <?= json_encode($products, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK) ?>;
</script>
<script src="<?= asset('js/pos.js') ?>"></script>
