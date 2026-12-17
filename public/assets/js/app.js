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

  document.addEventListener('click', function (event) {
    var link = event.target.closest('a[data-confirm]');
    if (link && !window.confirm(link.getAttribute('data-confirm'))) event.preventDefault();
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
    if (field.matches && field.matches('.js-submit-on-change') && field.form) field.form.submit();
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && event.target.id === 'barcode') event.preventDefault();
  });

  function createTablePagination(options) {
    var table = options && options.table;
    if (!table || table.dataset.paginationInit === 'true') return null;

    var tbody = (table.tBodies && table.tBodies[0]) || table.querySelector('tbody');
    if (!tbody) return null;

    function isPlaceholderRow(row) {
      if (!row || row.tagName !== 'TR') return true;
      if (row.hasAttribute('data-empty-state') || row.hasAttribute('data-pagination-empty')) return true;
      if (row.children.length === 1) {
        var onlyCell = row.children[0];
        if (onlyCell && onlyCell.tagName === 'TD' && onlyCell.hasAttribute('colspan')) {
          return true;
        }
      }
      return false;
    }

    table.dataset.paginationInit = 'true';
    tbody.dataset.emptyState = 'off';

    // Remove any generic or server-rendered empty-state placeholder before paginating.
    Array.prototype.slice.call(tbody.children).forEach(function (row) {
      if (isPlaceholderRow(row)) row.remove();
    });

    var pageSize = (options && options.pageSize) || 10;
    var pageParam = (options && options.pageParam) || 'page';
    var emptyText = (options && options.emptyText) || 'Không có dữ liệu phù hợp';
    var clearFilterLabel = (options && options.clearFilterLabel) || 'Xóa bộ lọc';
    var onClearFilters = options && typeof options.onClearFilters === 'function' ? options.onClearFilters : null;

    var bar = document.createElement('div');
    bar.className = 'pagination-bar';
    bar.setAttribute('data-pagination-bar', 'true');
    bar.setAttribute('role', 'navigation');
    bar.setAttribute('aria-label', 'Phân trang danh sách');

    var info = document.createElement('div');
    info.className = 'pagination-info';
    info.setAttribute('aria-live', 'polite');

    var controls = document.createElement('div');
    controls.className = 'pagination-controls';

    var prevBtn = document.createElement('button');
    prevBtn.type = 'button';
    prevBtn.className = 'btn pagination-btn';
    prevBtn.setAttribute('data-pagination-prev', 'true');
    prevBtn.textContent = 'Trước';

    var nextBtn = document.createElement('button');
    nextBtn.type = 'button';
    nextBtn.className = 'btn pagination-btn';
    nextBtn.setAttribute('data-pagination-next', 'true');
    nextBtn.textContent = 'Sau';

    var pageJump = document.createElement('div');
    pageJump.className = 'pagination-jump';
    var pageTotal = document.createElement('span');
    pageTotal.className = 'pagination-page-total';

    var pageInput = document.createElement('input');
    pageInput.type = 'number';
    pageInput.className = 'pagination-page-input';
    pageInput.min = '1';
    pageInput.step = '1';
    pageInput.required = true;
    pageInput.setAttribute('aria-label', 'Số trang');
    pageJump.appendChild(pageInput);
    pageJump.appendChild(pageTotal);

    controls.appendChild(prevBtn);
    controls.appendChild(pageJump);
    controls.appendChild(nextBtn);
    bar.appendChild(info);
    bar.appendChild(controls);

    if (options && options.insertAfter && options.insertAfter.parentNode) {
      options.insertAfter.insertAdjacentElement('afterend', bar);
    } else if (table.parentNode) {
      table.parentNode.insertBefore(bar, table);
    }

    var currentPage = 1;
    var isInternalMutation = false;

    function getDataRows() {
      var rows = [];
      for (var i = 0; i < tbody.children.length; i++) {
        var child = tbody.children[i];
        if (!isPlaceholderRow(child)) {
          rows.push(child);
        }
      }
      return rows;
    }

    function getColumnCount() {
      return table.querySelectorAll('thead th').length || 1;
    }

    function ensureEmptyRow(show) {
      isInternalMutation = true;
      try {
        var existing = tbody.querySelector('[data-pagination-empty="true"]');
        if (!show) {
          if (existing) existing.remove();
          return;
        }
        if (existing) {
          var existingCell = existing.querySelector('td');
          if (existingCell) existingCell.colSpan = getColumnCount();
          return;
        }

        var row = document.createElement('tr');
        row.className = 'empty-table-row pagination-empty-row';
        row.setAttribute('data-pagination-empty', 'true');

        var cell = document.createElement('td');
        cell.colSpan = getColumnCount();
        cell.className = 'empty-state-cell';

        var box = document.createElement('div');
        box.className = 'pagination-empty-box';

        var msg = document.createElement('p');
        msg.className = 'pagination-empty-text';
        msg.textContent = emptyText;
        box.appendChild(msg);

        if (onClearFilters) {
          var clearBtn = document.createElement('button');
          clearBtn.type = 'button';
          clearBtn.className = 'btn pagination-clear-btn';
          clearBtn.textContent = clearFilterLabel;
          clearBtn.addEventListener('click', onClearFilters);
          box.appendChild(clearBtn);
        }

        cell.appendChild(box);
        row.appendChild(cell);
        tbody.appendChild(row);
      } finally {
        isInternalMutation = false;
      }
    }

    function parsePageFromUrl(totalPages) {
      if (totalPages <= 0) return 0;
      var params = new URLSearchParams(window.location.search);
      var raw = params.get(pageParam);
      if (raw === null || raw === '') return 1;
      if (!/^\d+$/.test(raw)) return 1;
      var parsed = parseInt(raw, 10);
      if (parsed < 1) return 1;
      if (parsed > totalPages) return totalPages;
      return parsed;
    }

    function syncUrl(page, mode) {
      if (!window.history || mode === 'none') return;
      var url = new URL(window.location.href);
      var currentParam = url.searchParams.get(pageParam);

      if (page > 0) {
        if (mode === 'push') {
          if (currentParam === String(page)) return;
          url.searchParams.set(pageParam, String(page));
          window.history.pushState({ paginationPage: page }, '', url.toString());
        } else if (currentParam !== String(page)) {
          url.searchParams.set(pageParam, String(page));
          window.history.replaceState({ paginationPage: page }, '', url.toString());
        }
      } else if (url.searchParams.has(pageParam)) {
        url.searchParams.delete(pageParam);
        window.history.replaceState({ paginationPage: 0 }, '', url.toString());
      }
    }

    function render(targetPage, historyMode) {
      var rows = getDataRows();
      var totalItems = rows.length;
      var totalPages = totalItems > 0 ? Math.ceil(totalItems / pageSize) : 0;

      if (totalItems === 0) {
        currentPage = 0;
        bar.hidden = true;
        ensureEmptyRow(true);
        syncUrl(0, historyMode === 'none' ? 'none' : 'replace');
        return;
      }

      ensureEmptyRow(false);

      var nextPage;
      if (typeof targetPage === 'number' && !isNaN(targetPage)) {
        nextPage = Math.max(1, Math.min(Math.floor(targetPage), totalPages));
      } else {
        nextPage = parsePageFromUrl(totalPages);
      }

      currentPage = nextPage;

      var startIndex = (currentPage - 1) * pageSize;
      var endIndex = Math.min(startIndex + pageSize, totalItems);

      for (var i = 0; i < totalItems; i++) {
        var visible = i >= startIndex && i < endIndex;
        rows[i].classList.toggle('pagination-row-hidden', !visible);
        rows[i].hidden = !visible;
      }

      info.textContent =
        'Đang hiển thị ' + (startIndex + 1) + '–' + endIndex +
        ' trên tổng số ' + totalItems + ' bản ghi | Trang ' + currentPage + '/' + totalPages;
      pageInput.max = String(totalPages);
      pageInput.value = String(currentPage);
      pageTotal.textContent = '/ ' + totalPages;
      bar.hidden = false;

      if (totalPages <= 1) {
        controls.hidden = true;
        prevBtn.disabled = true;
        nextBtn.disabled = true;
      } else {
        controls.hidden = false;
        prevBtn.disabled = currentPage <= 1;
        nextBtn.disabled = currentPage >= totalPages;
      }

      if (historyMode) {
        syncUrl(currentPage, historyMode);
      }
    }

    prevBtn.addEventListener('click', function () {
      if (currentPage > 1) render(currentPage - 1, 'push');
    });

    nextBtn.addEventListener('click', function () {
      var totalPages = Math.ceil(getDataRows().length / pageSize);
      if (currentPage < totalPages) render(currentPage + 1, 'push');
    });

    function goToInputPage() {
      if (!pageInput.checkValidity()) {
        pageInput.reportValidity();
        return;
      }
      render(parseInt(pageInput.value, 10), 'push');
    }

    pageInput.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') {
        event.preventDefault();
        goToInputPage();
      }
    });

    window.addEventListener('popstate', function () {
      render(null, 'replace');
    });

    if (window.MutationObserver) {
      var observer = new window.MutationObserver(function (mutations) {
        if (isInternalMutation) return;
        var changed = mutations.some(function (m) {
          return m.type === 'childList' && (m.addedNodes.length > 0 || m.removedNodes.length > 0);
        });
        if (!changed) return;

        var rows = getDataRows();
        var totalPages = rows.length > 0 ? Math.ceil(rows.length / pageSize) : 0;
        var target = totalPages > 0 ? Math.max(1, Math.min(currentPage || 1, totalPages)) : 0;
        render(target, 'replace');
      });
      observer.observe(tbody, { childList: true });
    }

    var api = {
      refresh: function (page) {
        render(typeof page === 'number' ? page : currentPage, 'replace');
      },
      goToPage: function (page) {
        render(page, 'push');
      },
      getState: function () {
        var totalItems = getDataRows().length;
        var totalPages = totalItems > 0 ? Math.ceil(totalItems / pageSize) : 0;
        return {
          currentPage: currentPage,
          totalPages: totalPages,
          totalItems: totalItems,
          pageSize: pageSize
        };
      }
    };

    table._redmartPagination = api;
    render(null, 'replace');
    return api;
  }

  var PAGINATED_ROUTES = {
    'products/index': {
      filterNames: ['q', 'cat', 'status'],
      emptyText: 'Không có dữ liệu phù hợp'
    },
    'categories/index': {
      filterNames: ['q'],
      emptyText: 'Không có danh mục phù hợp'
    },
    'suppliers/index': {
      filterNames: ['q', 'status'],
      emptyText: 'Không có nhà cung cấp phù hợp'
    }
  };

  var PAGINATED_LIST_ROUTES = [
    'alerts/index',
    'categories/index',
    'dashboard/index',
    'products/index',
    'purchases/edit',
    'purchases/index',
    'purchases/view',
    'reports/index',
    'sales/detail',
    'stock/detail',
    'stock/index',
    'suppliers/index',
    'users/index'
  ];

  function initModuleListPagination() {
    var params = new URLSearchParams(window.location.search);
    var route = params.get('r');
    var config = route && Object.prototype.hasOwnProperty.call(PAGINATED_ROUTES, route)
      ? PAGINATED_ROUTES[route]
      : null;
    if (config) {
      var routeInput = document.querySelector('.content .card form.filters input[name="r"][value="' + route + '"]');
      var filterForm = routeInput ? routeInput.closest('form.filters') : null;
      var card = filterForm ? filterForm.closest('.card') : null;
      var scrollWrap = card ? card.querySelector('.scroll') : null;
      var table = scrollWrap ? scrollWrap.querySelector('table.table') : null;
      if (filterForm && table) {
        createTablePagination({
          table: table,
          insertAfter: filterForm,
          pageSize: 10,
          pageParam: 'page',
          emptyText: config.emptyText,
          clearFilterLabel: 'Xóa bộ lọc',
          onClearFilters: function () {
            var nextUrl = new URL(window.location.href);
            var keysToClear = config.filterNames.concat(['page']);
            var hasQueryState = keysToClear.some(function (key) {
              return nextUrl.searchParams.has(key) && nextUrl.searchParams.get(key) !== '';
            });

            config.filterNames.forEach(function (name) {
              var field = filterForm.querySelector('[name="' + name + '"]');
              if (field) field.value = '';
              nextUrl.searchParams.delete(name);
            });
            nextUrl.searchParams.delete('page');

            if (hasQueryState) {
              window.location.assign(nextUrl.toString());
            } else if (table._redmartPagination) {
              table._redmartPagination.refresh(1);
            }
          }
        });
      }
    }

    if (!route || PAGINATED_LIST_ROUTES.indexOf(route) === -1) return;

    document.querySelectorAll('.content table.table').forEach(function (table, index) {
      if (table.dataset.paginationInit === 'true') return;
      var emptyText = 'Không có dữ liệu phù hợp';
      var card = table.closest('.card');
      var heading = card ? card.querySelector('h3') : null;
      var insertAfter = heading || null;
      createTablePagination({
        table: table,
        insertAfter: insertAfter,
        pageSize: 10,
        pageParam: index === 0 ? 'page' : 'page' + (index + 1),
        emptyText: emptyText
      });
    });
  }

  window.RedMartPagination = {
    create: createTablePagination
  };

  prepareToasts();
  initModuleListPagination();
  addTableEmptyStates();
})();
