(() => {
  'use strict';

  const gallery = document.querySelector('[data-product-gallery]');
  const main = gallery.querySelector('[data-gallery-image]');
  const view = gallery.querySelector('[data-gallery-view]');
  const dialog = gallery.querySelector('[data-gallery-dialog]');
  if (!main) return;

  gallery.addEventListener('click', event => {
    const thumbnail = event.target.closest('[data-gallery-thumb]');
    if (!thumbnail || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    main.src = view.href = thumbnail.href;
    gallery.querySelector('[aria-current="true"]')?.removeAttribute('aria-current');
    thumbnail.setAttribute('aria-current', 'true');
  });

  view.addEventListener('click', event => {
    if (!dialog?.showModal || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    dialog.querySelector('img').src = view.href;
    dialog.showModal();
  });
})();
