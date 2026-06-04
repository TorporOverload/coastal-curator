(function () {
  'use strict';

  var contactForm = document.getElementById('contact-form');
  if (!contactForm) return;

  var topicHidden = document.getElementById('contact-topic');
  var pills = contactForm.querySelectorAll('.filter-pill[data-topic]');
  pills.forEach(function (pill) {
    pill.addEventListener('click', function () {
      pills.forEach(function (p) {
        p.classList.remove('active');
        p.setAttribute('aria-checked', 'false');
      });
      pill.classList.add('active');
      pill.setAttribute('aria-checked', 'true');
      if (topicHidden) topicHidden.value = pill.getAttribute('data-topic');
    });
  });

  var errEl    = document.getElementById('contact-error');
  var thanksEl = document.getElementById('contact-thanks');
  var emailMark = document.getElementById('contact-thanks-email');

  function showError(msg) {
    if (!errEl) return;
    errEl.textContent = msg;
    errEl.style.display = 'block';
  }
  function hideError() {
    if (!errEl) return;
    errEl.style.display = 'none';
    errEl.textContent = '';
  }

  contactForm.addEventListener('submit', function (ev) {
    ev.preventDefault();
    hideError();

    var data = new FormData(contactForm);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', contactForm.getAttribute('action'), true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.onload = function () {
      var body = null;
      try { body = JSON.parse(xhr.responseText); } catch (e) { body = null; }

      if (xhr.status >= 200 && xhr.status < 300 && body && body.ok) {
        if (emailMark) emailMark.textContent = body.email || data.get('email') || '';
        contactForm.style.display = 'none';
        if (thanksEl) thanksEl.style.display = '';
        window.showToast(body.message || "Letter received. We'll write back soon.", 'success');
      } else {
        var msg = (body && body.message) || 'Something went wrong. Please try again.';
        showError(msg);
        window.showToast(msg, 'error');
      }
    };
    xhr.onerror = function () {
      var msg = 'Network error. Please try again.';
      showError(msg);
      window.showToast(msg, 'error');
    };
    xhr.send(data);
  });
})();
