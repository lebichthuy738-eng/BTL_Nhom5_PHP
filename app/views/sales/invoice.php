<!DOCTYPE html>
<html lang="vi">
  <head>
    <meta charset="UTF-8">
    <title>Hóa đơn <?= e($s['sale_code']) ?></title>
    <style>
      @page {
        size:80mm auto;
        margin:0
      }
      body {
        font:12px/1.4 "Courier New",monospace;
        width:72mm;
        margin:0 auto;
        padding:4mm 0;
        color:#000
      }
      h1 {
        font-size:15px;
        text-align:center;
        margin:0
      }
      .c {
        text-align:center
      }
      .r {
        text-align:right
      }
      hr {
        border:0;
        border-top:1px dashed #000;
        margin:6px 0
      }
      table {
        width:100%;
        border-collapse:collapse
      }
      td {
        vertical-align:top;
        padding:1px 0
      }
      .noprint {
        text-align:center;
        margin-bottom:8px
      }
      @media print {
        .noprint {
          display:none
        }
      }
    </style>
  </head>
  <body>
    <div class="noprint"><button onclick="window.print()">In hóa đơn / Lưu PDF</button></div>
    <h1><?= e(Setting::get('store_name')) ?></h1>
    <div class="c"><?= e(Setting::get('store_address')) ?><br>ĐT: <?= e(Setting::get('store_phone')) ?></div>
    <hr>
    <div class="c"><b>HÓA ĐƠN BÁN LẺ</b><br><?= e($s['sale_code']) ?></div>
    <div>Ngày: <?= date_vn($s['created_at'], true) ?><br>Thu ngân: <?= e($s['user_name']) ?></div>
    <hr>
    <table>
      <?php foreach ($items as $i): ?>
        <tr>
          <td colspan="3"><?= e($i['name']) ?></td>
        </tr>
        <tr>
          <td><?= qty($i['quantity']) ?> x <?= number_format($i['sell_price'], 0, ',', '.') ?></td>
          <td></td>
          <td class="r"><?= number_format($i['subtotal'], 0, ',', '.') ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <hr>
    <table>
      <tr>
        <td>Tạm tính</td>
        <td class="r"><?= number_format($s['subtotal'], 0, ',', '.') ?></td>
      </tr>
      <?php if ($s['discount_amount'] > 0): ?>
        <tr>
          <td>Chiết khấu</td>
          <td class="r">-<?= number_format($s['discount_amount'], 0, ',', '.') ?></td>
        </tr>
      <?php endif; ?>
      <tr>
        <td><b>TỔNG CỘNG</b></td>
        <td class="r"><b><?= number_format($s['total'], 0, ',', '.') ?> đ</b></td>
      </tr>
      <tr>
        <td>Thanh toán</td>
        <td class="r"><?= $s['payment_method'] === 'cash' ? 'Tiền mặt' : 'Chuyển khoản VietQR' ?></td>
      </tr>
      <?php if ($s['payment_method'] === 'cash'): ?>
        <tr>
          <td>Khách đưa</td>
          <td class="r"><?= number_format($s['amount_paid'], 0, ',', '.') ?></td>
        </tr>
        <tr>
          <td>Tiền thừa</td>
          <td class="r"><?= number_format($s['change_amount'], 0, ',', '.') ?></td>
        </tr>
      <?php endif; ?>
    </table>
    <hr>
    <div class="c">Cảm ơn quý khách. Hẹn gặp lại!</div>
    <?php if ($autoprint): ?>
      <script>
        window.onload=function(){
          window.print()
        }
      </script>
    <?php endif; ?>
  </body>
</html>
