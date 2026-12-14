// MODULE C - Form nhập hàng: quét mã vạch -> tra sản phẩm -> thêm/cập nhật dòng nhập.
(function () {
  'use strict';
  var form = document.getElementById('purchaseForm');
  if (!form) return;

  var body = document.querySelector('#lines tbody');
  var scan = document.getElementById('scan');
  var empty = body.querySelector('.purchase-empty');
  var cats = document.getElementById('newCats').innerHTML;
  var scanStatus = document.getElementById('scanStatus');
  var formStatus = document.getElementById('formStatus');
  var saveButton = document.getElementById('savePurchase');
  var rowIndex = 0;
  var lookupBusy = false;
  var submitting = false;
  var dirty = false;

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
  }

  function status(node, message, kind) {
    node.textContent = message || '';
    node.className = 'purchase-status' + (kind ? ' is-' + kind : '');
    node.hidden = !message;
  }

  function rows() { return Array.prototype.slice.call(body.querySelectorAll('tr[data-row]')); }

  function recalculate() {
    var total = 0;
    var valid = rows().length > 0;
    rows().forEach(function (tr) {
      var qty = parseFloat(tr.querySelector('.q').value);
      var cost = parseFloat(tr.querySelector('.c').value);
      var sell = parseFloat(tr.querySelector('.s').value);
      var newProductName = tr.querySelector('.new-product-name');
      var newProductCategory = tr.querySelector('.new-product-category');
      var newProductUnit = tr.querySelector('.new-product-unit');
      if (!Number.isFinite(qty) || qty <= 0 || !Number.isFinite(cost) || cost < 0 || !Number.isFinite(sell) || sell <= 0) valid = false;
      if (!tr.dataset.barcode || (!tr.dataset.productId &&
          !(newProductName && newProductName.value.trim() && newProductCategory && newProductCategory.value &&
            newProductUnit && newProductUnit.value.trim()))) valid = false;
      if (!tr.querySelector('[name$="[expiry]"]').value) valid = false;
      total += (Number.isFinite(qty) ? qty : 0) * (Number.isFinite(cost) ? cost : 0);
    });
    document.getElementById('grand').textContent = Math.round(total).toLocaleString('vi-VN') + ' đ';
    empty.hidden = rows().length > 0;
    saveButton.disabled = !valid || submitting;
  }

  function addRow(barcode, product) {
    var i = rowIndex++;
    var tr = document.createElement('tr');
    tr.dataset.row = '1';
    tr.dataset.barcode = barcode;
    if (product) tr.dataset.productId = String(product.id);

    var productCell = product
      ? esc(product.name) + ' <small class="muted">(tồn ' + esc(product.stock) + ' ' + esc(product.unit) + ')</small><input type="hidden" name="items[' + i + '][product_id]" value="' + esc(product.id) + '">'
      : '<span class="tag warn">Sản phẩm mới</span><input class="new-product-name" name="items[' + i + '][new_name]" placeholder="Tên sản phẩm *" aria-label="Tên sản phẩm mới" required>' +
        '<select class="new-product-category" name="items[' + i + '][new_category]" aria-label="Danh mục" required><option value="">Danh mục *</option>' + cats + '</select><input class="new-product-unit" name="items[' + i + '][new_unit]" placeholder="ĐVT *" aria-label="Đơn vị tính" value="cái" required>';

    tr.innerHTML =
      '<td class="barcode-cell"><input name="items[' + i + '][barcode]" value="' + esc(barcode) + '" readonly required aria-label="Mã vạch"></td>' +
      '<td class="product-cell">' + productCell + '</td>' +
      '<td><input class="q" type="number" step="any" min="0.01" name="items[' + i + '][qty]" value="1" required aria-label="Số lượng nhập"></td>' +
      '<td><input class="c" type="number" step="any" min="0" name="items[' + i + '][cost]" value="' + (product ? esc(product.cost_price) : '0') + '" required aria-label="Giá nhập"></td>' +
      '<td><input class="s" type="number" step="any" min="0.01" name="items[' + i + '][sell]" value="' + (product ? esc(product.sell_price) : '') + '" required aria-label="Giá bán"></td>' +
      '<td><input type="date" name="items[' + i + '][expiry]" required aria-label="Hạn sử dụng"></td>' +
      '<td><button type="button" class="purchase-remove" aria-label="Xóa sản phẩm">×</button></td>';

    tr.querySelector('.purchase-remove').addEventListener('click', function () {
      tr.remove(); dirty = true; recalculate();
    });
    tr.addEventListener('input', function (event) {
      if (event.target !== scan) dirty = true;
      recalculate();
    });
    tr.addEventListener('change', function () { dirty = true; recalculate(); });
    body.appendChild(tr);
    dirty = true;
    recalculate();
    var qtyInput = tr.querySelector('.q');
    qtyInput.focus();
    qtyInput.select();
  }

  function addOrIncrement(code, product) {
    var existing = rows().find(function (tr) {
      return product && tr.dataset.productId === String(product.id) || tr.dataset.barcode === code;
    });
    if (existing) {
      var qtyInput = existing.querySelector('.q');
      qtyInput.value = (parseFloat(qtyInput.value) || 0) + 1;
      dirty = true;
      recalculate();
      status(scanStatus, 'Sản phẩm đã có trong phiếu; đã tăng số lượng thêm 1.', 'success');
      return;
    }
    addRow(code, product);
    status(scanStatus, product
      ? 'Đã thêm ' + product.name + ' vào phiếu.'
      : 'Không tìm thấy mã vạch trong danh mục. Nếu đây là sản phẩm mới hãy thêm mới sản phẩm ngay bên dưới', product ? 'success' : 'warning');
  }

  function lookup(code) {
    if (lookupBusy || !code) return;
    lookupBusy = true;
    scan.disabled = true;
    status(scanStatus, 'Đang tra cứu mã vạch…', 'loading');
    fetch(form.dataset.lookup + '&barcode=' + encodeURIComponent(code), {headers: {'Accept': 'application/json'}})
      .then(function (response) {
        if (!response.ok) throw new Error('Không thể tra cứu mã vạch (HTTP ' + response.status + ').');
        return response.json();
      })
      .then(function (data) {
        if (!data || typeof data.found !== 'boolean') throw new Error('Phản hồi tra cứu sản phẩm không hợp lệ.');
        addOrIncrement(code, data.found ? data.product : null);
        scan.value = '';
      })
      .catch(function (error) {
        status(scanStatus, error.message || 'Không thể tra cứu sản phẩm. Vui lòng thử lại.', 'error');
      })
      .finally(function () {
        lookupBusy = false;
        scan.disabled = false;
        scan.focus();
      });
  }

  scan.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter' || event.isComposing) return;
    event.preventDefault();
    if (lookupBusy) return;
    lookup(scan.value.trim());
  });

  form.addEventListener('change', function (event) {
    if (event.target !== scan) dirty = true;
  });
  form.addEventListener('input', function (event) {
    if (event.target !== scan) dirty = true;
  });
  form.addEventListener('submit', function (event) {
    if (!rows().length) {
      event.preventDefault();
      status(formStatus, 'Phiếu nhập cần có ít nhất một sản phẩm hợp lệ.', 'error');
      scan.focus();
      return;
    }
    if (submitting) { event.preventDefault(); return; }
    submitting = true;
    saveButton.disabled = true;
    saveButton.textContent = 'Đang lưu phiếu…';
    status(formStatus, 'Đang lưu phiếu nhập và cập nhật tồn kho…', 'loading');
  });
  window.addEventListener('beforeunload', function (event) {
    if (dirty && !submitting) { event.preventDefault(); event.returnValue = ''; }
  });

  recalculate();
  var prefill = form.dataset.prefill;
  if (prefill) {
    scan.value = prefill;
    lookup(prefill);
  } else {
    scan.focus();
  }
})();
