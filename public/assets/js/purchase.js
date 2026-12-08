// MODULE C - Form nhập hàng: quét mã vạch -> tra sản phẩm (AJAX) -> thêm dòng nhập.
(function () {
  var form = document.getElementById('purchaseForm'), body = document.querySelector('#lines tbody');
  var scan = document.getElementById('scan'), cats = document.getElementById('newCats').innerHTML, n = 0;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };

  function addRow(barcode, p) {
    var i = n++, tr = document.createElement('tr');
    var name = p
      ? esc(p.name) + ' <small class="muted">(tồn ' + p.stock + ' ' + esc(p.unit) + ')</small><input type="hidden" name="items[' + i + '][product_id]" value="' + p.id + '">'
      : '<span class="tag warn">Sản phẩm mới</span><input name="items[' + i + '][new_name]" placeholder="Tên sản phẩm *" required>' +
        '<select name="items[' + i + '][new_category]"><option value="">Danh mục</option>' + cats + '</select><input name="items[' + i + '][new_unit]" placeholder="ĐVT" value="cái" size="5">';
    tr.innerHTML =
      '<td><input name="items[' + i + '][barcode]" value="' + esc(barcode) + '" readonly size="14"></td><td>' + name + '</td>' +
      '<td><input class="q" type="number" step="any" min="0.01" name="items[' + i + '][qty]" value="1" required></td>' +
      '<td><input class="c" type="number" step="any" min="0" name="items[' + i + '][cost]" value="' + (p ? p.cost_price : 0) + '" required></td>' +
      '<td><input type="number" step="any" min="0" name="items[' + i + '][sell]" value="' + (p ? p.sell_price : 0) + '"></td>' +
      '<td><input type="date" name="items[' + i + '][expiry]"></td><td><button type="button" class="link danger">✕</button></td>';
    tr.querySelector('button').onclick = function () { tr.remove(); sum(); };
    tr.addEventListener('input', sum);
    body.appendChild(tr); sum();
    tr.querySelector('.q').focus(); tr.querySelector('.q').select();
  }

  function sum() {
    var t = 0;
    body.querySelectorAll('tr').forEach(function (tr) { t += (parseFloat(tr.querySelector('.q').value) || 0) * (parseFloat(tr.querySelector('.c').value) || 0); });
    document.getElementById('grand').textContent = Math.round(t).toLocaleString('vi-VN') + ' đ';
  }

  scan.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    var code = scan.value.trim(); if (!code) return;
    fetch(form.dataset.lookup + '&barcode=' + encodeURIComponent(code)).then(function (r) { return r.json(); })
      .then(function (d) { addRow(code, d.found ? d.product : null); scan.value = ''; });
  });
})();

// Đi từ trang Cảnh báo sang: tự tra và thêm sẵn sản phẩm cần nhập (data-prefill = mã vạch)
(function () {
  var f = document.getElementById('purchaseForm'), code = f && f.dataset.prefill;
  if (!code) return;
  document.getElementById('scan').value = code;
  document.getElementById('scan').dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter' }));
})();
