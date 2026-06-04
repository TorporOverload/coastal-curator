(function () {
  'use strict';

  var form = document.getElementById('submit-form');
  if (!form) return;

  function clearErrors() {
    form.querySelectorAll('.field-error-msg').forEach(function (el) { el.remove(); });
    form.querySelectorAll('.field-error').forEach(function (el) { el.classList.remove('field-error'); });
    var summary = form.querySelector('.form-summary-error');
    if (summary) summary.remove();
  }

  function showErrors(errors) {
    var msgs = Object.values(errors);
    if (!msgs.length) return;

    var summary = document.createElement('div');
    summary.className = 'form-summary-error';
    var strong = document.createElement('strong');
    strong.textContent = 'Please correct the following:';
    var ul = document.createElement('ul');
    msgs.forEach(function (m) {
      var li = document.createElement('li');
      li.textContent = m;
      ul.appendChild(li);
    });
    summary.appendChild(strong);
    summary.appendChild(ul);
    var anchor = form.querySelector('.form-row-2, .form-row-1');
    form.insertBefore(summary, anchor);

    Object.keys(errors).forEach(function (field) {
      var el = form.querySelector('[name="' + field + '"]');
      if (!el) return;
      el.classList.add('field-error');
      var msg = document.createElement('div');
      msg.className = 'field-error-msg';
      msg.textContent = errors[field];
      var container = el.closest('.field') || el.parentNode;
      container.appendChild(msg);
    });
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    clearErrors();

    var btn = form.querySelector('[type="submit"]');
    if (btn) btn.disabled = true;

    var xhr = new XMLHttpRequest();
    xhr.open('POST', form.getAttribute('action'), true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

    xhr.onload = function () {
      if (btn) btn.disabled = false;
      var body = null;
      try { body = JSON.parse(xhr.responseText); } catch (e) {}

      if (body && body.ok) {
        window.location.href = body.redirect;
      } else {
        if (body && body.errors) showErrors(body.errors);
        window.showToast((body && body.message) || 'Please correct the errors and try again.', 'error');
      }
    };

    xhr.onerror = function () {
      if (btn) btn.disabled = false;
      window.showToast('Network error. Please try again.', 'error');
    };

    xhr.send(new FormData(form));
  });
})();
