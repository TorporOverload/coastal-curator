(function () {
  'use strict';

  function attachMediumDeleteListener(form) {
    if (!form) return;
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (!window.confirm('Delete this medium? This cannot be undone.')) return;
      var data = new FormData(form);
      var params = new URLSearchParams();
      data.forEach(function (v, k) { params.append(k, v); });
      var row = form.closest('tr');

      fetch(window.CC_BASE + 'handle/admin/medium-delete', {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: params.toString()
      })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          var ok = !!(d && d.success);
          window.showToast((d && d.message) || (ok ? 'Deleted.' : 'Could not delete.'), ok ? 'success' : 'error');
          if (ok && row) row.remove();
        })
        .catch(function () { window.showToast('Network error. Please try again.', 'error'); });
    });
  }

  // Wire up existing rows.
  document.querySelectorAll('.mediums-admin .admin-table tbody form').forEach(attachMediumDeleteListener);

  var mediumAddForm = document.querySelector('.medium-add-form');
  if (!mediumAddForm) return;

  mediumAddForm.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var nameInput = mediumAddForm.querySelector('input[name="name"]');
    var data = new FormData(mediumAddForm);
    var params = new URLSearchParams();
    data.forEach(function (v, k) { params.append(k, v); });
    var submitBtn = mediumAddForm.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;

    fetch(window.CC_BASE + 'handle/admin/medium-add', {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      body: params.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var ok = !!(d && d.success);
        window.showToast((d && d.message) || (ok ? 'Medium added.' : 'Could not add medium.'), ok ? 'success' : 'error');
        if (ok) {
          var tbody = document.querySelector('.mediums-admin .admin-table tbody');
          if (tbody && d.id && d.name) {
            var esc = function (s) {
              return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            };
            var csrf = mediumAddForm.querySelector('input[name="csrf"]');
            var csrfVal = csrf ? csrf.value : '';
            var tr = document.createElement('tr');
            tr.setAttribute('data-medium-id', d.id);
            tr.innerHTML =
              '<td>' + esc(d.name) + '</td>' +
              '<td>0</td>' +
              '<td>' +
                '<form method="POST" action="' + window.CC_BASE + 'handle/admin/medium-delete" style="display:inline">' +
                  '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                  '<input type="hidden" name="medium_id" value="' + d.id + '">' +
                  '<button type="submit" class="btn btn-outline artwork-action-btn--reject">Delete</button>' +
                '</form>' +
              '</td>';
            tbody.appendChild(tr);
            attachMediumDeleteListener(tr.querySelector('form'));
          }
          if (nameInput) nameInput.value = '';
        }
        if (submitBtn) submitBtn.disabled = false;
      })
      .catch(function () {
        window.showToast('Network error. Please try again.', 'error');
        if (submitBtn) submitBtn.disabled = false;
      });
  });
})();
