// Tiện ích chung: xác nhận trước thao tác nguy hiểm, hạn chế gửi biểu mẫu lặp,
// phản hồi loading và ẩn thông báo sau một khoảng thời gian.
(function () {
  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function submitControls(form) {
    return form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
  }

  function setSubmitting(form, submitting) {
    form.setAttribute('aria-busy', submitting ? 'true' : 'false');
    submitControls(form).forEach(function (control) {
      if (submitting) {
        if (!control.dataset.originalLabel) {
          control.dataset.originalLabel = control.tagName === 'INPUT' ? control.value : control.textContent;
        }
        control.disabled = true;
        control.classList.add('is-loading');
        control.setAttribute('aria-busy', 'true');
        if (control.tagName === 'INPUT') control.value = 'Đang xử lý…';
        else control.textContent = 'Đang xử lý…';
      } else {
        control.disabled = false;
        control.classList.remove('is-loading');
        control.removeAttribute('aria-busy');
        if (control.dataset.originalLabel) {
          if (control.tagName === 'INPUT') control.value = control.dataset.originalLabel;
          else control.textContent = control.dataset.originalLabel;
          delete control.dataset.originalLabel;
        }
      }
    });
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (form.dataset.submitting === 'true') {
      event.preventDefault();
      return;
    }

    var confirmation = form.getAttribute('data-confirm');
    if (confirmation && !window.confirm(confirmation)) {
      event.preventDefault();
      return;
    }

    form.dataset.submitting = 'true';
    setSubmitting(form, true);
    // Recover controls if the browser stays on the page after a server/network error.
    window.setTimeout(function () {
      if (!form.isConnected) return;
      setSubmitting(form, false);
      delete form.dataset.submitting;
    }, 15000);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && event.target.id === 'barcode') event.preventDefault();
  });

  document.querySelectorAll('.content > .alert, .auth-card > .alert').forEach(function (alert) {
    alert.classList.add('flash-visible');
    window.setTimeout(function () {
      alert.classList.add('flash-hiding');
      window.setTimeout(function () {
        if (alert.parentNode) alert.remove();
      }, reducedMotion ? 0 : 220);
    }, 6000);
  });
})();
