(function () {
  'use strict';

  document.querySelectorAll('.featured-list__remove').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var data = new FormData(form);
      var params = new URLSearchParams();
      data.forEach(function (v, k) { params.append(k, v); });
      var item = form.closest('.featured-list__item');

      fetch(window.CC_BASE + 'handle/admin/feature-remove', {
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
          window.showToast((d && d.message) || (ok ? 'Removed.' : 'Could not remove.'), ok ? 'success' : 'error');
          if (ok && item) item.remove();
        })
        .catch(function () { window.showToast('Network error. Please try again.', 'error'); });
    });
  });

  // ---------- Featured list: drag-to-reorder ----------
  var featuredList = document.getElementById('featured-list');
  if (featuredList) {
    var dragItem = null;

    function getDragAfter(container, y) {
      var items = [].slice.call(
        container.querySelectorAll('.featured-list__item:not(.is-dragging)')
      );
      return items.reduce(function (closest, child) {
        var box = child.getBoundingClientRect();
        var offset = y - box.top - box.height / 2;
        if (offset < 0 && offset > closest.offset) {
          return { offset: offset, element: child };
        }
        return closest;
      }, { offset: Number.NEGATIVE_INFINITY, element: null }).element;
    }

    function persistOrder() {
      var ids = [].slice.call(
        featuredList.querySelectorAll('.featured-list__item')
      ).map(function (el) { return el.getAttribute('data-id'); });

      var body = new URLSearchParams();
      ids.forEach(function (id) { body.append('order[]', id); });

      window.adminPost('handle/admin/feature-reorder', body)
        .then(function (d) {
          window.showToast(
            d && d.success ? 'Order saved.' : (d && d.message) || 'Could not save order.',
            d && d.success ? 'success' : 'error'
          );
        })
        .catch(function () { window.showToast('Network error saving order.', 'error'); });
    }

    featuredList.querySelectorAll('.featured-list__item').forEach(function (item) {
      item.addEventListener('dragstart', function () {
        dragItem = item;
        item.classList.add('is-dragging');
      });
      item.addEventListener('dragend', function () {
        item.classList.remove('is-dragging');
        dragItem = null;
        persistOrder();
      });
    });

    featuredList.addEventListener('dragover', function (e) {
      e.preventDefault();
      if (!dragItem) return;
      var after = getDragAfter(featuredList, e.clientY);
      if (after == null) {
        featuredList.appendChild(dragItem);
      } else {
        featuredList.insertBefore(dragItem, after);
      }
    });
  }

  // ---------- Featured search + add ----------
  var featuredSearch  = document.getElementById('featured-search');
  var featuredResults = document.getElementById('featured-search-results');
  if (!featuredSearch || !featuredResults) return;

  var searchTimer = null;

  function addFeatured(id, btn) {
    btn.disabled = true;
    var body = new URLSearchParams();
    body.append('artwork_id', id);
    window.adminPost('handle/admin/feature-add', body)
      .then(function (d) {
        var ok = !!(d && d.success);
        window.showToast((d && d.message) || (ok ? 'Added.' : 'Could not add.'), ok ? 'success' : 'error');
        if (ok) {
          btn.textContent = 'Added';
          setTimeout(function () { window.location.reload(); }, 700);
        } else {
          btn.disabled = false;
        }
      })
      .catch(function () { window.showToast('Network error.', 'error'); btn.disabled = false; });
  }

  function renderResults(rows) {
    featuredResults.innerHTML = '';
    if (!rows || !rows.length) {
      var empty = document.createElement('li');
      empty.className = 'featured-search-results__empty';
      empty.textContent = 'No approved works match.';
      featuredResults.appendChild(empty);
      return;
    }
    rows.forEach(function (row) {
      var li = document.createElement('li');
      li.className = 'featured-search-results__item';

      var img = document.createElement('img');
      img.className = 'featured-search-results__thumb';
      img.src = row.image_path || '';
      img.alt = row.title || '';

      var info = document.createElement('div');
      info.className = 'featured-search-results__body';
      var title = document.createElement('div');
      title.className = 'featured-search-results__title';
      title.textContent = row.title || '';
      var artist = document.createElement('div');
      artist.className = 'featured-search-results__artist';
      artist.textContent = row.artist_name || '';
      info.appendChild(title);
      info.appendChild(artist);

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn btn-outline';
      if (row.featured) {
        btn.textContent = 'Featured';
        btn.disabled = true;
      } else {
        btn.textContent = 'Add';
        btn.addEventListener('click', function () { addFeatured(row.id, btn); });
      }

      li.appendChild(img);
      li.appendChild(info);
      li.appendChild(btn);
      featuredResults.appendChild(li);
    });
  }

  function runSearch(q) {
    fetch(window.CC_BASE + 'admin/search?q=' + encodeURIComponent(q), {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (r) { return r.json(); })
      .then(renderResults)
      .catch(function () { window.showToast('Search failed.', 'error'); });
  }

  featuredSearch.addEventListener('input', function () {
    var q = featuredSearch.value.trim();
    if (searchTimer) clearTimeout(searchTimer);
    if (q.length < 2) { featuredResults.innerHTML = ''; return; }
    searchTimer = setTimeout(function () { runSearch(q); }, 250);
  });
})();
