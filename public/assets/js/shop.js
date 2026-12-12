(() => {
  'use strict';

  const shop = document.querySelector('[data-shop]');
  const loading = shop.querySelector('[data-shop-loading]');
  let currentRequest;

  async function load(url, pushHistory, focusResults = false) {
    currentRequest?.abort();
    const request = new AbortController();
    currentRequest = request;
    const previous = shop.querySelector('[data-shop-content]');
    previous.setAttribute('aria-busy', 'true');
    loading.hidden = false;

    try {
      const response = await fetch(url, { signal: request.signal, cache: 'no-store' });
      if (!response.ok) throw new Error('Could not load products.');
      const nextPage = new DOMParser().parseFromString(await response.text(), 'text/html');
      const next = nextPage.querySelector('[data-shop-content]');
      if (!next) throw new Error('Missing product results.');
      previous.replaceWith(next);

      const drawerCategories = nextPage.querySelector('[data-shop-drawer-categories]');
      if (drawerCategories) {
        document.querySelector('[data-shop-drawer-categories]')?.replaceWith(drawerCategories);
      }
      if (pushHistory && url.href !== window.location.href) history.pushState({}, '', url);
      document.dispatchEvent(new Event('storefront:products-updated'));
      if (focusResults) next.querySelector('[data-shop-result-count]')?.focus();
    } catch (error) {
      if (error.name !== 'AbortError') window.location.assign(url);
    } finally {
      if (currentRequest === request) {
        previous.removeAttribute('aria-busy');
        loading.hidden = true;
      }
    }
  }

  shop.addEventListener('click', event => {
    const link = event.target.closest('[data-shop-link], [data-shop-pagination] a');
    if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const url = new URL(link.href);
    if (url.origin !== window.location.origin) return;
    event.preventDefault();
    load(url, true, Boolean(link.closest('[data-shop-pagination]')));
  });

  shop.addEventListener('submit', event => {
    if (!event.target.matches('[data-shop-filters]')) return;
    const url = new URL(event.target.action);
    if (url.origin !== window.location.origin) return;
    event.preventDefault();
    for (const [key, value] of new FormData(event.target)) {
      if (value.trim()) url.searchParams.set(key, value.trim());
    }
    load(url, true);
  });

  window.addEventListener('popstate', () => load(new URL(window.location.href), false));
})();
