(function () {
  'use strict';

  var toastEl = document.getElementById('toast');
  var toastTimer = null;

  window.showToast = function (message, kind) {
    if (!toastEl) toastEl = document.getElementById('toast');
    if (!toastEl) return;
    toastEl.textContent = message;
    toastEl.classList.remove('success', 'error');
    if (kind) toastEl.classList.add(kind);
    toastEl.classList.add('is-visible');
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toastEl.classList.remove('is-visible');
    }, 2400);
  };
})();
