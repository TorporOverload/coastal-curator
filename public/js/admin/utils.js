(function () {
  'use strict';

  window.CC_BASE = window.CC_BASE || '/';
  window.CC_CSRF = window.CC_CSRF || '';

  window.adminPost = async function (path, body) {
    var r = await fetch(window.CC_BASE + path, {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': window.CC_CSRF,
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      body: body.toString()
    });
    return r.json();
  };
})();
