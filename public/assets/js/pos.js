// MODULE D - Logic giỏ hàng POS (quét mã vạch, tính tiền, VietQR, thanh toán qua AJAX).
(function () {
  var root = document.getElementById('pos');
  var PRODUCTS = window.POS_PRODUCTS || [];
  var bank = JSON.parse(root.dataset.bank);
  var cart = {};   // id -> {p, qty}
  var $ = function (id) {
    return document.getElementById(id);
  };
  var fmt = function (n) {
    return Math.round(n).toLocaleString('vi-VN') + ' đ';
  };
  var esc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
  };

  function total() {
    return Object.values(cart).reduce(function (s, l) {
      return s + l.qty * l.p.sell_price;
    }, 0);
  }

  function add(p) {
    var l = cart[p.id] || (cart[p.id] = { p: p, qty: 0 });
    if (l.qty + 1 > p.stock) {
      alert('Không đủ tồn kho: ' + p.name + ' (còn ' + p.stock + ')');
      if (!l.qty) delete cart[p.id];
      return;
    }
    l.qty += 1;
    render();
  }

  function render() {
    var tb = document.querySelector('#cart tbody'), ids = Object.keys(cart);
    tb.innerHTML = ids.map(function (id) {
      var l = cart[id];
      return '<tr><td>' + esc(l.p.name) + '<br><small class="muted">' + fmt(l.p.sell_price) + '</small></td>' +
        '<td class="qtybox"><button data-d="-1" data-id="' + id + '">−</button><b>' + l.qty + '</b><button data-d="1" data-id="' + id + '">+</button></td>' +
        '<td class="r">' + fmt(l.qty * l.p.sell_price) + '</td><td><button class="link danger" data-rm="' + id + '">✕</button></td></tr>';
    }).join('');
    $('empty').hidden = ids.length > 0;
    $('clear').hidden = ids.length === 0;
    $('payBtn').disabled = ids.length === 0;
    $('total').textContent = fmt(total());
  }

  document.querySelector('#cart').addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b) return;
    if (b.dataset.rm) {
      delete cart[b.dataset.rm];
    }
    else if (b.dataset.d) {
      var l = cart[b.dataset.id], n = l.qty + Number(b.dataset.d);
      if (n > l.p.stock) {
        alert('Không đủ tồn kho');
        return;
      }
      if (n <= 0) delete cart[b.dataset.id]; else l.qty = n;
    }
    render();
  });
  $('clear').onclick = function () {
    if (confirm('Xóa toàn bộ giỏ hàng?')) {
      cart = {};
      render();
    }
  };

  // ---- Tìm / quét sản phẩm ----
  var search = $('search'), results = $('results');
  function match(q) {
    q = q.toLowerCase();
    return PRODUCTS.filter(function (p) {
      return (p.barcode || '') === q || p.name.toLowerCase().indexOf(q) >= 0 || (p.barcode || '').indexOf(q) >= 0;
    }).slice(0, 8);
  }
  search.addEventListener('input', function () {
    var q = search.value.trim();
    results.innerHTML = q ? match(q).map(function (p) {
      return '<button data-pid="' + p.id + '">' + esc(p.name) + ' · ' + fmt(p.sell_price) + '</button>';
    }).join('') : '';
  });
  search.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    var q = search.value.trim();
    if (!q) return;
    var exact = PRODUCTS.filter(function (p) {
      return p.barcode === q;
    })[0];
    var list = exact ? [exact] : match(q);
    if (list.length === 1) {
      add(list[0]);
      search.value = '';
      results.innerHTML = '';
    }
    else if (!list.length) {
      results.innerHTML = '<span class="danger">Không tìm thấy sản phẩm</span>';
      search.select();
    }
  });
  results.addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b) return;
    add(PRODUCTS.filter(function (p) {
      return p.id == b.dataset.pid;
    })[0]);
    search.value = '';
    results.innerHTML = '';
    search.focus();
  });
  $('grid').innerHTML = PRODUCTS.slice(0, 24).map(function (p) {
    return '<button class="pcard" data-pid="' + p.id + '"><b>' + esc(p.name) + '</b><span>' + fmt(p.sell_price) + '</span><small>Tồn ' + p.stock + '</small></button>';
  }).join('');
  $('grid').addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b) return;
    add(PRODUCTS.filter(function (p) {
      return p.id == b.dataset.pid;
    })[0]);
  });

  // ---- Thanh toán ----
  var modal = $('payModal');
  function method() {
    return document.querySelector('input[name=method]:checked').value;
  }
  function updateChange() {
    var c = Number($('paid').value || 0) - total();
    $('change').textContent = c >= 0 ? fmt(c) : 'Chưa đủ tiền';
  }
  function showMethod() {
    var cash = method() === 'cash';
    $('cashBox').hidden = !cash;
    $('qrBox').hidden = cash;
    $('payError').hidden = true;
    if (!cash) {
      if (!bank.ready) {
        $('payError').textContent = 'Chưa cấu hình VietQR. Vui lòng nhờ Admin thiết lập tại Cài đặt.';
        $('payError').hidden = false;
        $('qrBox').hidden = true;
        return;
      }
      $('qrImg').src = 'https://img.vietqr.io/image/' + bank.bin + '-' + bank.account + '-compact2.png?amount=' + Math.round(total()) +
        '&addInfo=' + encodeURIComponent('Thanh toan don hang') + '&accountName=' + encodeURIComponent(bank.name || '');
    }
  }
  function open() {
    if (!Object.keys(cart).length) return;
    $('payTotal').textContent = fmt(total());
    $('paid').value = '';
    $('change').textContent = fmt(0);
    modal.hidden = false;
    showMethod();
    if (method() === 'cash') $('paid').focus();
  }
  $('payBtn').onclick = open;
  document.addEventListener('keydown', function (e) {
    if (e.key === 'F9') {
      e.preventDefault();
      open();
    }
    if (e.key === 'Escape') modal.hidden = true;
  });
  $('cancelPay').onclick = function () {
    modal.hidden = true;
    search.focus();
  };
  document.querySelectorAll('input[name=method]').forEach(function (r) {
    r.onchange = showMethod;
  });
  $('paid').addEventListener('input', updateChange);

  $('confirmPay').onclick = function () {
    var m = method(), paid = Number($('paid').value || 0), err = $('payError');
    err.hidden = true;
    if (m === 'transfer' && !bank.ready) {
      err.textContent = 'Chưa cấu hình VietQR.';
      err.hidden = false;
      return;
    }
    if (m === 'cash' && paid < total()) {
      err.textContent = 'Số tiền khách đưa chưa đủ';
      err.hidden = false;
      return;
    }
    var win = window.open('', '_blank');   // mở trước để không bị chặn popup
    var btn = $('confirmPay');
    btn.disabled = true;
    fetch(root.dataset.checkout, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': root.dataset.csrf },
      body: JSON.stringify({ method: m, paid: paid, cart: Object.values(cart).map(function (l) {
        return { id: l.p.id, qty: l.qty };
      }) })
    }).then(function (r) {
      return r.json();
    }).then(function (d) {
      btn.disabled = false;
      if (!d.ok) {
        if (win) win.close();
        err.textContent = d.message || 'Có lỗi xảy ra';
        err.hidden = false;
        return;
      }
      Object.keys(cart).forEach(function (id) {
        var p = cart[id].p;
        p.stock -= cart[id].qty;
      });
      cart = {};
      render();
      modal.hidden = true;
      if (win) win.location = d.invoice_url;
      search.focus();
    }).catch(function () {
      btn.disabled = false;
      if (win) win.close();
      err.textContent = 'Không kết nối được máy chủ';
      err.hidden = false;
    });
  };
  render();
})();
