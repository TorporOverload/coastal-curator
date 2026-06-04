(function () {
  'use strict';

  var form = document.getElementById('newsletter-form');
  if (!form) return;

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();

    var input = document.getElementById('newsletter-email');
    var email = input ? String(input.value || '').trim() : '';
    var basicEmailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!email || !basicEmailRe.test(email)) {
      window.showToast('Please enter a valid email address.', 'error');
      if (input) input.focus();
      return;
    }

    var data = new FormData(form);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', form.getAttribute('action'), true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.onload = function () {
      var body = null;
      try { body = JSON.parse(xhr.responseText); } catch (e) { body = null; }

      if (xhr.status >= 200 && xhr.status < 300 && body && body.ok) {
        window.showToast(body.message || "You're subscribed.", 'success');
        if (input) input.value = '';
      } else {
        var msg = (body && body.error) || 'Something went wrong. Please try again.';
        window.showToast(msg, 'error');
      }
    };
    xhr.onerror = function () {
      window.showToast('Network error. Please try again.', 'error');
    };
    xhr.send(data);
  });
})();
