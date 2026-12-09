// Red Mart shared UI interactions: accessible validation, confirmations, loading and toast feedback.
(function () {
  'use strict';

  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function validationMessage(field) {
    var validity = field.validity;
    if (!validity) return 'Giá trị chưa hợp lệ.';
    if (validity.valueMissing) return 'Vui lòng nhập thông tin này.';
    if (validity.typeMismatch && field.type === 'email') return 'Vui lòng nhập địa chỉ email hợp lệ.';
    if (validity.typeMismatch && field.type === 'url') return 'Vui lòng nhập đường dẫn hợp lệ.';
    if (validity.patternMismatch) return field.title || 'Giá trị chưa đúng định dạng yêu cầu.';
    if (validity.tooShort) return 'Vui lòng nhập ít nhất ' + field.minLength + ' ký tự.';
    if (validity.tooLong) return 'Vui lòng nhập không quá ' + field.maxLength + ' ký tự.';
    if (validity.rangeUnderflow) return 'Giá trị phải lớn hơn hoặc bằng ' + field.min + '.';
    if (validity.rangeOverflow) return 'Giá trị phải nhỏ hơn hoặc bằng ' + field.max + '.';
    if (validity.stepMismatch) return 'Vui lòng nhập giá trị theo bước cho phép.';
    return 'Giá trị chưa hợp lệ.';
  }

  function clearFieldError(field) {
    field.removeAttribute('aria-invalid');
    var feedback = field.parentNode && field.parentNode.querySelector('[data-validation-for="' + field.id + '"]');
    if (feedback) feedback.remove();
  }

  function showFieldError(field) {
    if (!field || !field.willValidate || field.validity.valid) {
      if (field) clearFieldError(field);
      return;
    }
    field.setAttribute('aria-invalid', 'true');
    if (!field.id) field.id = 'field-' + Math.random().toString(36).slice(2, 9);
    var container = field.parentNode;
    if (!container) return;
    var feedback = container.querySelector('[data-validation-for="' + field.id + '"]');
    if (!feedback) {
      feedback = document.createElement('small');
      feedback.className = 'field-error';
      feedback.setAttribute('data-validation-for', field.id);
      feedback.setAttribute('role', 'alert');
      field.insertAdjacentElement('afterend', feedback);
    }
    feedback.textContent = validationMessage(field);
    field.setAttribute('aria-describedby', (field.getAttribute('aria-describedby') || '').replace(feedback.id, '').trim());
    if (!feedback.id) feedback.id = field.id + '-error';
    field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'), feedback.id].filter(Boolean).join(' '));
  }

  function setSubmitting(form, submitting) {
    var controls = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
    form.setAttribute('aria-busy', submitting ? 'true' : 'false');
    controls.forEach(function (control) {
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

  function prepareToasts() {
    var alerts = document.querySelectorAll('.content > .alert, .auth-card > .alert');
    alerts.forEach(function (alert) {
      alert.classList.add('toast', 'toast-visible');
      alert.setAttribute('role', alert.classList.contains('error') ? 'alert' : 'status');
      alert.setAttribute('aria-live', alert.classList.contains('error') ? 'assertive' : 'polite');
      window.setTimeout(function () {
        alert.classList.add('toast-hiding');
        window.setTimeout(function () {
          if (alert.parentNode) alert.remove();
        }, reducedMotion ? 0 : 220);
      }, 6000);
    });
  }

  function addTableEmptyStates() {
    document.querySelectorAll('.table tbody:empty').forEach(function (body) {
      if (body.closest('#cart') || body.dataset.emptyState === 'off') return;
      var table = body.closest('table');
      if (!table || table.querySelector('[data-empty-state]')) return;
      var columns = table.querySelectorAll('thead th').length || 1;
      var row = document.createElement('tr');
      row.className = 'empty-table-row';
      row.setAttribute('data-empty-state', 'true');
      var cell = document.createElement('td');
      cell.colSpan = columns;
      cell.className = 'empty-state-cell';
      cell.textContent = 'Chưa có dữ liệu để hiển thị.';
      row.appendChild(cell);
      body.appendChild(row);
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
    window.setTimeout(function () {
      if (!form.isConnected) return;
      setSubmitting(form, false);
      delete form.dataset.submitting;
    }, 15000);
  });

  document.addEventListener('invalid', function (event) {
    var field = event.target;
    if (field.form) field.form.classList.add('has-validation-error');
    showFieldError(field);
  }, true);

  document.addEventListener('input', function (event) {
    var field = event.target;
    if (!field.matches || !field.matches('input, select, textarea')) return;
    if (field.validity.valid) clearFieldError(field);
    else if (field.getAttribute('aria-invalid') === 'true') showFieldError(field);
    var form = field.form;
    if (form && form.classList.contains('has-validation-error') && form.checkValidity()) {
      form.classList.remove('has-validation-error');
    }
  });

  document.addEventListener('change', function (event) {
    var field = event.target;
    if (field.matches && field.matches('input, select, textarea') && field.getAttribute('aria-invalid') === 'true') showFieldError(field);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && event.target.id === 'barcode') event.preventDefault();
  });

  prepareToasts();
  addTableEmptyStates();
})();
