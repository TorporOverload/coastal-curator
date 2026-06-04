(function () {
  'use strict';

  var artworkActionsPanel = document.querySelector('.artwork-actions__buttons');
  var artworkNotesForm    = document.querySelector('.artwork-detail__notes-section form');
  var rejectModal         = document.getElementById('reject-modal');

  if (!artworkActionsPanel && !artworkNotesForm && !rejectModal) return;

  /* Submits a form via AJAX, shows a toast with the response, and calls onSuccess on success. */
  function artworkDetailPost(form, onSuccess) {
    var url    = form.getAttribute('action');
    var data   = new FormData(form);
    var params = new URLSearchParams();
    data.forEach(function (v, k) { params.append(k, v); });

    var btns = form.querySelectorAll('button[type="submit"]');
    btns.forEach(function (b) { b.disabled = true; });

    fetch(url, {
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
        window.showToast((d && d.message) || (ok ? 'Done.' : 'Something went wrong.'), ok ? 'success' : 'error');
        if (ok) onSuccess(d);
        else btns.forEach(function (b) { b.disabled = false; });
      })
      .catch(function () {
        window.showToast('Network error. Please try again.', 'error');
        btns.forEach(function (b) { b.disabled = false; });
      });
  }

  /* Reloads the page after a short delay to reflect changes. */
  function reloadArtwork() {
    setTimeout(function () { window.location.reload(); }, 800);
  }

  if (artworkActionsPanel) {
    artworkActionsPanel.querySelectorAll('form').forEach(function (form) {
      form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        artworkDetailPost(form, function (d) {
          if (d.action === 'delete' && d.redirect) {
            setTimeout(function () { window.location.href = d.redirect; }, 900);
          } else {
            reloadArtwork();
          }
        });
      });
    });

    artworkActionsPanel.querySelectorAll('.artwork-action-btn--delete').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var form = btn.closest('form');
        if (!form) return;
        if (window.confirm('Delete this artwork permanently? This cannot be undone.')) {
          form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        }
      });
    });
  }

  if (artworkNotesForm) {
    artworkNotesForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      artworkDetailPost(artworkNotesForm, function () {});
    });
  }

  if (rejectModal) {
    var rejectForm = rejectModal.querySelector('form');

    /* Shows the rejection modal and focuses the reason textarea. */
    function openReject() {
      rejectModal.hidden = false;
      var ta = rejectModal.querySelector('#rejection_reason');
      if (ta) ta.focus();
    }
    /* Hides the rejection modal. */
    function closeReject() {
      rejectModal.hidden = true;
    }

    document.querySelectorAll('[data-reject-open]').forEach(function (btn) {
      btn.addEventListener('click', openReject);
    });
    rejectModal.querySelectorAll('[data-reject-close]').forEach(function (el) {
      el.addEventListener('click', closeReject);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !rejectModal.hidden) closeReject();
    });

    if (rejectForm) {
      rejectForm.addEventListener('submit', function (ev) {
        ev.preventDefault();
        artworkDetailPost(rejectForm, function () {
          closeReject();
          reloadArtwork();
        });
      });
    }
  }
})();
