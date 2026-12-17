(() => {
  'use strict';

  const storageKey = 'storefront_cart';
  const urls = document.body.dataset;
  const signedIn = urls.cartSession === 'signed-in';
  const page = document.querySelector('[data-cart-page]');
  const checkout = document.querySelector('[data-checkout-page]');
  const feedback = document.querySelector('[data-cart-feedback]');
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  let pending = Promise.resolve();
  let feedbackTimer;

  function announce(message, error = false) {
    window.clearTimeout(feedbackTimer);
    feedback.textContent = message;
    feedback.classList.toggle('is-error', error);
    feedback.classList.add('is-visible');
    if (!error) {
      feedbackTimer = window.setTimeout(() => feedback.classList.remove('is-visible'), 3500);
    }
  }

  function guestCart() {
    try {
      const cart = JSON.parse(localStorage.getItem(storageKey));
      if (cart && typeof cart.token === 'string' && Array.isArray(cart.items)) {
        return cart;
      }
    } catch {
      // A missing or unreadable local cart can be replaced by the next successful addition.
    }
    return { token: null, items: [] };
  }

  function mergeToken() {
    if (crypto.randomUUID) {
      return crypto.randomUUID();
    }
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
  }

  function saveGuestCart(items) {
    try {
      if (items.length) {
        localStorage.setItem(storageKey, JSON.stringify({ token: mergeToken(), items }));
      } else {
        localStorage.removeItem(storageKey);
      }
    } catch {
      throw new Error('Your browser could not save your cart. Enable site storage and try again.');
    }
  }

  async function request(url, method = 'GET', body) {
    const response = await fetch(url, {
      method,
      cache: 'no-store',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: body === undefined ? undefined : JSON.stringify(body)
    });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data?.success) {
      const validation = Object.values(data?.errors || {}).flat()[0];
      throw new Error(validation || data?.message || 'Could not load your cart. Please try again.');
    }
    return data;
  }

  function updateHeader(quantity) {
    document.querySelectorAll('.js-cart-items-count').forEach(badge => {
      badge.textContent = quantity;
      badge.closest('a')?.setAttribute('aria-label', 'Cart (' + quantity + ' items)');
    });
  }

  function money(value) {
    return value === null ? '—' : '$' + value.replace(/\B(?=(\d{3})+\.)/g, ',');
  }

  function render(cart) {
    updateHeader(cart.quantity);
    if (!page) return;

    const find = selector => page.querySelector(selector);
    find('[data-cart-empty]').hidden = cart.items.length > 0;
    find('[data-cart-filled]').hidden = cart.items.length === 0;
    find('[data-cart-subtotal]').textContent = money(cart.subtotal);
    find('[data-cart-discount-row]').hidden = cart.discount === '0.00';
    find('[data-cart-discount]').textContent = money(cart.discount);
    find('[data-cart-total]').textContent = money(cart.estimated_total);

    const template = find('[data-cart-template]');
    const lines = cart.items.map(item => {
      const line = template.content.firstElementChild.cloneNode(true);
      line.dataset.itemId = signedIn ? item.id : item.product_id;
      const field = selector => line.querySelector(selector);
      const link = field('[data-cart-name-link]');
      const name = field('[data-cart-name]');
      link.hidden = !item.url;
      name.hidden = Boolean(item.url);
      if (item.url) link.href = item.url;
      link.textContent = name.textContent = item.name;
      field('[data-cart-remove]').setAttribute('aria-label', 'Remove ' + item.name);
      field('[data-cart-sku]').textContent = item.sku ? 'SKU ' + item.sku : '';
      field('[data-cart-unit-price]').textContent = item.unit_price === null ? '' : money(item.unit_price) + ' each';
      field('[data-cart-line-subtotal]').textContent = money(item.subtotal);

      if (item.image_url) {
        const image = field('[data-cart-image]');
        image.src = item.image_url;
        image.alt = item.name;
        image.hidden = false;
        field('[data-cart-image-empty]').hidden = true;
      }

      const status = field('[data-cart-line-status]');
      const notices = {
        limited: 'Only ' + item.available_quantity + ' available. Reduce the quantity to continue.',
        out_of_stock: 'Out of stock.',
        unavailable: 'This product is unavailable and excluded from the estimate.',
        invalid_quantity: 'Update the item quantity to continue.'
      };
      status.textContent = notices[item.status] || '';
      status.hidden = !status.textContent;

      field('[data-cart-quantity-form]').hidden = item.available_quantity === 0;
      const unavailableQuantity = field('[data-cart-unavailable-quantity]');
      unavailableQuantity.hidden = item.available_quantity !== 0;
      unavailableQuantity.textContent = 'Qty ' + item.quantity;
      const quantity = field('[name="quantity"]');
      quantity.value = item.quantity;
      quantity.max = item.available_quantity;
      quantity.setAttribute('aria-label', 'Quantity for ' + item.name);
      field('[data-quantity-step="-1"]').disabled = item.quantity <= 1;
      field('[data-quantity-step="1"]').disabled = item.quantity >= item.available_quantity;
      return line;
    });
    find('[data-cart-list]').replaceChildren(...lines);
  }

  async function syncGuestCart() {
    const guest = guestCart();
    if (!guest.items.length) return null;

    const data = await request(urls.cartMergeUrl, 'POST', guest);
    if (guestCart().token === guest.token) {
      saveGuestCart([]);
    }
    announce(data.message);
    return data;
  }

  async function refresh() {
    if (signedIn) {
      const merging = guestCart().items.length > 0;
      const loading = checkout?.querySelector('[data-checkout-loading]');
      const empty = checkout?.querySelector('[data-checkout-empty]');
      const syncError = checkout?.querySelector('[data-checkout-sync-error]');
      if (merging && checkout) {
        checkout.dataset.syncing = 'true';
        loading.hidden = false;
        syncError.hidden = true;
        if (empty) empty.hidden = true;
      }

      let merged;
      try {
        merged = await syncGuestCart();
      } catch (error) {
        announce('Your guest cart is still saved. ' + error.message, true);
        if (checkout) {
          loading.hidden = true;
          syncError.hidden = false;
        }
      }

      const cart = (merged || await request(urls.cartContentsUrl)).cart;
      if (checkout) {
        const lines = cart.items.map(item => [item.id, item.quantity, item.unit_price, item.status]);
        if (merged || checkout.dataset.checkoutCart !== JSON.stringify(lines)) {
          window.location.reload();
          return;
        }
        if (!merging) {
          delete checkout.dataset.syncing;
          syncError.hidden = true;
          loading.hidden = true;
          if (empty) empty.hidden = false;
        }
      }
      render(cart);
    } else {
      const { items } = guestCart();
      if (page) {
        render((await request(urls.cartQuoteUrl, 'POST', { items })).cart);
      } else {
        updateHeader(items.reduce((total, item) => total + Number(item.quantity), 0));
      }
    }
  }

  function enqueue(operation, button) {
    if (button) button.disabled = true;
    const result = pending.then(async () => {
      const loading = page?.querySelector('[data-cart-loading]');
      if (loading) loading.hidden = false;
      page?.setAttribute('aria-busy', 'true');
      try {
        if (navigator.locks) {
          await navigator.locks.request(storageKey, operation);
        } else {
          await operation();
        }
        if (page) page.querySelector('[data-cart-error]').hidden = true;
      } catch (error) {
        const message = error.message || 'Could not update your cart. Please try again.';
        if (page) {
          const alert = page.querySelector('[data-cart-error]');
          alert.textContent = message;
          alert.hidden = false;
        } else {
          announce(message, true);
        }
      } finally {
        if (button) button.disabled = false;
        if (loading) loading.hidden = true;
        page?.removeAttribute('aria-busy');
      }
    });
    pending = result;
    return result;
  }

  async function guestChange(action, productId, quantity) {
    let { items } = guestCart();
    if (action === 'add' || action === 'update') {
      const existing = items.find(item => item.product_id === productId);
      const total = action === 'add' ? (existing?.quantity ?? 0) + quantity : quantity;
      items = items.filter(item => item.product_id !== productId);
      items.push({ product_id: productId, quantity: total });
    } else if (action === 'remove') {
      items = items.filter(item => item.product_id !== productId);
    } else {
      items = [];
    }

    const validateProductId = action === 'add' || action === 'update' ? productId : null;
    const data = await request(urls.cartQuoteUrl, 'POST', { items, validate_product_id: validateProductId });
    saveGuestCart(items);
    return data.cart;
  }

  function changeLine(action, line, quantity, button) {
    const messages = {
      update: 'Cart quantity updated.',
      remove: 'Item removed from your cart.',
      clear: 'Cart cleared.'
    };
    enqueue(async () => {
      const id = line?.dataset.itemId;
      let cart;
      if (signedIn) {
        const url = action === 'clear' ? urls.cartUrl : urls.cartItemsUrl + '/' + encodeURIComponent(id);
        cart = (await request(url, action === 'update' ? 'PUT' : 'DELETE', { quantity })).cart;
      } else {
        cart = await guestChange(action, Number(id), quantity);
      }
      render(cart);
      announce(messages[action]);
    }, button);
  }

  document.addEventListener('submit', event => {
    const form = event.target;
    if (form.matches('[data-add-to-cart]')) {
      event.preventDefault();
      const input = new FormData(form);
      const quantity = Number(input.get('quantity'));
      const productId = Number(input.get('product_id'));
      enqueue(async () => {
        const cart = signedIn
          ? (await request(urls.cartItemsUrl, 'POST', { product_id: productId, quantity })).cart
          : await guestChange('add', productId, quantity);
        render(cart);
        announce('Added to your cart.');
      }, event.submitter);
    } else if (form.matches('[data-cart-quantity-form]')) {
      event.preventDefault();
      changeLine('update', form.closest('[data-cart-line]'), Number(form.elements.quantity.value), event.submitter);
    }
  });

  function updateProductStepper(input) {
    const controls = input.closest('[data-quantity-control]');
    controls.querySelector('[data-quantity-step="-1"]').disabled = input.valueAsNumber <= 1;
    controls.querySelector('[data-quantity-step="1"]').disabled = input.valueAsNumber >= Number(input.max);
  }

  document.addEventListener('input', event => {
    if (event.target.matches('[data-add-to-cart] [data-quantity-control] input')) {
      updateProductStepper(event.target);
    }
  });

  document.addEventListener('click', event => {
    const step = event.target.closest('[data-quantity-step]');
    if (step) {
      const input = step.closest('[data-quantity-control]').querySelector('input');
      const quantity = Math.max(1, Math.min(Number(input.max), (input.valueAsNumber || 1) + Number(step.dataset.quantityStep)));
      if (quantity === input.valueAsNumber) return;
      if (step.closest('[data-cart-line]')) {
        changeLine('update', step.closest('[data-cart-line]'), quantity, step);
      } else {
        input.value = quantity;
        updateProductStepper(input);
      }
    }
    const remove = event.target.closest('[data-cart-remove]');
    if (remove) changeLine('remove', remove.closest('[data-cart-line]'), undefined, remove);

    const clear = event.target.closest('[data-cart-clear]');
    if (clear && window.confirm('Remove all items from your cart?')) {
      changeLine('clear', null, undefined, clear);
    }
  });

  enqueue(refresh);
  window.addEventListener('storage', event => {
    if (event.key === storageKey) enqueue(refresh);
  });
  window.addEventListener('pageshow', event => {
    if (event.persisted) enqueue(refresh);
  });
})();
