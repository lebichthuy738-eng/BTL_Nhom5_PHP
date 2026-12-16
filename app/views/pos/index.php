<?php $title = 'Bán hàng POS'; ?>
<style nonce="<?= e(csp_nonce()) ?>">
#pos > section { min-width:0; }
#pos .pos-right { container-type:inline-size; }
#cart { min-width:0; }
#cart :is(th,td) { padding:10px 6px; }
#cart .r { white-space:nowrap; }
#cart td:first-child { overflow-wrap:anywhere; }
#pos .pcard b { flex:1; overflow-wrap:anywhere; }
#pos .seg input { min-height:0; }
#payModal .row { flex-wrap:wrap; }
#qrImg { max-width:100%; }
@container (max-width:370px) {
  #cart, #cart tbody { display:block; }
  #cart thead { display:none; }
  #cart tr { display:grid; grid-template-columns:1fr auto; align-items:center; padding:8px 0; border-top:1px solid var(--line); }
  #cart td { padding:4px 0; border:0; }
  #cart td:last-child { grid-area:1/2; text-align:right; }
  #cart .qtybox { grid-area:2/1; }
}
@media (max-width:480px) {
  #pos .grid-products { grid-template-columns:repeat(2,minmax(0,1fr)); }
  #pos .pcard { padding:10px; }
  #payModal .row .btn { flex:auto; padding-inline:10px; }
}
</style>
<h2>Bán hàng POS</h2>
<p id="saleStatus" role="status" hidden></p>
<div class="pos" id="pos" data-csrf="<?= csrf_token() ?>" data-checkout="<?= url('pos/checkout') ?>"
     data-bank='<?= e(json_encode($bank, JSON_UNESCAPED_UNICODE)) ?>' data-store="<?= e(Setting::get('store_name')) ?>">
  <section class="card pos-left">
    <label class="scanbox">Quét mã vạch hoặc tìm sản phẩm<input id="search" autofocus autocomplete="off" placeholder="Nhập mã vạch hoặc tên sản phẩm…"></label>
    <div id="results" class="results"></div>
    <div class="grid-products" id="grid"></div>
  </section>
  <section class="card pos-right">
    <div class="head"><h3>Giỏ hàng</h3><button class="link danger" id="clear" hidden>Xóa giỏ hàng</button></div>
    <div class="scroll"><table class="table" id="cart"><thead><tr><th>Sản phẩm</th><th>SL</th><th class="r">Thành tiền</th><th></th></tr></thead><tbody></tbody></table></div>
    <p id="empty" class="muted center">Giỏ hàng trống</p>
    <div class="total"><span>Tổng tiền</span><b id="total">0 đ</b></div>
    <button class="btn primary block big" id="payBtn" disabled>Thanh toán (F9)</button>
  </section>
  <div class="modal" id="payModal" hidden><div class="modal-box">
    <h3>Thanh toán</h3>
    <p class="total"><span>Cần thu</span><b id="payTotal"></b></p>
    <div class="seg"><label><input type="radio" name="method" value="cash" checked> Tiền mặt</label><label><input type="radio" name="method" value="transfer"> VietQR</label></div>
    <div id="cashBox"><label>Khách đưa<input id="paid" type="number" min="0" step="1000"></label><p>Tiền thừa: <b id="change">0 đ</b></p></div>
    <div id="qrBox" hidden class="center"><img id="qrImg" alt="VietQR" width="260"><p class="muted">Quét mã để chuyển khoản, sau đó xác nhận khi khách đã chuyển.</p></div>
    <p id="payError" class="alert error" hidden></p>
    <div class="row"><button class="btn primary" id="confirmPay">Xác nhận thanh toán</button><button class="btn" id="cancelPay">Hủy</button></div>
  </div></div>
</div>
<script nonce="<?= e(csp_nonce()) ?>">window.POS_PRODUCTS = <?= json_encode($products, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="<?= asset('js/pos.js') ?>"></script>
