(function () {
  document.querySelectorAll('[data-verhuur-map]').forEach(function (placeholder) {
    var button = placeholder.querySelector('button');
    button.disabled = false;
    button.addEventListener('click', function () {
      var frame = document.createElement('iframe');
      frame.title = 'Google Maps – locatie clubgebouw';
      frame.referrerPolicy = 'no-referrer';
      frame.src = placeholder.dataset.verhuurMap;
      var wrapper = document.createElement('div');
      wrapper.className = 'ratio ratio-16x9';
      wrapper.appendChild(frame);
      placeholder.replaceWith(wrapper);
      frame.focus();
    });
  });

  var preview = document.querySelector('[data-verhuur-preview]');
  if (preview) {
    var select = document.getElementById('verhuur-afbeelding');
    var upload = document.getElementById('verhuur-upload');
    var localUrl;
    function updatePreview() {
      if (localUrl) URL.revokeObjectURL(localUrl);
      localUrl = upload.files[0] ? URL.createObjectURL(upload.files[0]) : '';
      var src = localUrl || (select.value ? preview.dataset.verhuurPreview + encodeURIComponent(select.value) : '');
      preview.hidden = !src;
      if (src) preview.src = src;
      else preview.removeAttribute('src');
    }
    upload.addEventListener('change', updatePreview);
    select.addEventListener('change', function () {
      upload.value = '';
      updatePreview();
    });
  }

  var modal = document.getElementById('verhuur-fotomodal');
  if (!modal) return;
  var photos = document.querySelectorAll('#fotogalerij [data-foto]');
  var image = modal.querySelector('img');
  var caption = modal.querySelector('[data-foto-onderschrift]');
  var status = modal.querySelector('[data-foto-status]');
  var index = 0;

  function showPhoto(position) {
    index = (position + photos.length) % photos.length;
    var thumbnail = photos[index].querySelector('img');
    var text = photos[index].nextElementSibling;
    image.alt = thumbnail.alt;
    image.src = thumbnail.src;
    image.hidden = false;
    caption.textContent = text ? text.textContent : '';
    caption.hidden = !text;
    status.textContent = 'Foto ' + (index + 1) + ' van ' + photos.length;
  }

  modal.addEventListener('show.bs.modal', function (event) {
    showPhoto(event.relatedTarget ? Number(event.relatedTarget.dataset.foto) : 0);
  });
  modal.addEventListener('keydown', function (event) {
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      event.preventDefault();
      showPhoto(index + (event.key === 'ArrowLeft' ? -1 : 1));
    }
  });
  modal.querySelectorAll('[data-foto-stap]').forEach(function (button) {
    button.addEventListener('click', function () {
      showPhoto(index + Number(button.dataset.fotoStap));
    });
  });
}());
