(function () {
  'use strict';

  var dropZone   = document.getElementById('upload-zone');
  var fileInput  = document.getElementById('image');
  var uploadText = document.getElementById('upload-text');
  if (!dropZone || !fileInput || !uploadText) return;

  function setFile(file) {
    if (!file) return;
    if (!/^image\/(jpe?g|png)$/i.test(file.type)) {
      window.showToast('Only JPEG or PNG images are accepted.', 'error');
      return;
    }
    if (file.size > 25 * 1024 * 1024) {
      window.showToast('Image is too large. Maximum size is 25 MB.', 'error');
      return;
    }
    try {
      var dt = new DataTransfer();
      dt.items.add(file);
      fileInput.files = dt.files;
    } catch (e) { /* unsupported in very old browsers */ }

    uploadText.textContent = file.name;
    dropZone.classList.add('has-file');
  }

  fileInput.addEventListener('change', function () {
    if (fileInput.files && fileInput.files[0]) setFile(fileInput.files[0]);
  });

  ['dragenter', 'dragover'].forEach(function (ev) {
    dropZone.addEventListener(ev, function (e) {
      e.preventDefault(); e.stopPropagation();
      dropZone.classList.add('has-file');
    });
  });

  ['dragleave', 'drop'].forEach(function (ev) {
    dropZone.addEventListener(ev, function (e) {
      e.preventDefault(); e.stopPropagation();
      if (ev === 'dragleave' && !fileInput.files.length) {
        dropZone.classList.remove('has-file');
      }
    });
  });

  dropZone.addEventListener('drop', function (e) {
    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
      setFile(e.dataTransfer.files[0]);
    }
  });
})();
