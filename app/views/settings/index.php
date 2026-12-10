<?php
  $title = 'Cài đặt';
  $g = fn($k) => e($s[$k] ?? '');
?>
<h2>⚙️ Cài đặt hệ thống</h2>
<form method="post" action="<?= url('settings/save') ?>" class="grid2">
  <?= csrf_field() ?>
  <div class="card">
    <h3>Thông tin cửa hàng</h3>
    <div class="form">
      <label>Tên cửa hàng<input name="store_name" value="<?= $g('store_name') ?>"></label>
      <label>Địa chỉ<input name="store_address" value="<?= $g('store_address') ?>"></label>
      <label>Số điện thoại<input name="store_phone" value="<?= $g('store_phone') ?>"></label>
    </div>
    <h3>Ngưỡng cảnh báo</h3>
    <div class="form">
      <label>Tồn kho tối thiểu mặc định cho sản phẩm mới<input type="number" min="0" step="any" name="low_stock_threshold" value="<?= $g('low_stock_threshold') ?>"></label>
      <label>Cảnh báo hạn sử dụng trước (ngày)<input type="number" min="0" name="expiry_warning_days" value="<?= $g('expiry_warning_days') ?>"></label>
    </div>
  </div>
  <div class="card">
    <h3>Thanh toán VietQR</h3>
    <div class="form">
      <label>Ngân hàng
      <select name="bank_bin" id="bank_bin">
        <?php foreach ($banks as $bin => $n): ?>
          <option value="<?= $bin ?>" <?= ($s['bank_bin'] ?? '') === $bin ? 'selected' : '' ?>><?= e($n) ?></option>
        <?php endforeach; ?>
      </select>
      </label>
      <label>Số tài khoản<input name="bank_account" id="bank_account" inputmode="numeric" value="<?= $g('bank_account') ?>"></label>
      <label>Tên chủ tài khoản (không dấu, in hoa)<input name="bank_account_name" id="bank_name" value="<?= $g('bank_account_name') ?>"></label>
    </div>
    <div class="center">
      <img id="qrPreview" alt="Xem trước VietQR" width="220" hidden>
      <p class="muted" id="qrHint">Nhập số tài khoản để xem trước mã QR</p>
    </div>
  </div>
  <div class="row full"><button class="btn primary">Lưu cấu hình</button></div>
</form>
<script>
  (function(){
    var b=document.getElementById('bank_bin'),
        a=document.getElementById('bank_account'),
        n=document.getElementById('bank_name'),
        i=document.getElementById('qrPreview'),
        h=document.getElementById('qrHint');
    function u(){
      if(a.value.length<6){
        i.hidden=true;
        h.hidden=false;
        return
      }
      i.src='https://img.vietqr.io/image/'+b.value+'-'+a.value+'-compact2.png?accountName='+encodeURIComponent(n.value);
      i.hidden=false;
      h.hidden=true
    }
    [b,a,n].forEach(function(x){
      x.addEventListener('input',u)
    });
    u()
  })();
</script>
