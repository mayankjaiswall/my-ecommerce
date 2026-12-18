(() => {
  'use strict';

  const checkout = document.querySelector('[data-checkout-page]');
  const form = document.getElementById('checkout-order');
  if (!form) return;

  const placeOrder = checkout.querySelector('[data-place-order]');
  const canPlaceOrder = !placeOrder.disabled;
  const sameAddress = checkout.querySelector('#same_as_shipping');
  const billing = checkout.querySelector('[data-address-section="billing"]');
  let submitting = false;

  if (sameAddress) {
    const billingAddress = billing.querySelector('[data-address-select]');
    const syncBilling = () => {
      billing.hidden = sameAddress.checked;
      billingAddress.disabled = sameAddress.checked;
      billingAddress.required = !sameAddress.checked;
    };
    sameAddress.addEventListener('change', syncBilling);
    syncBilling();
  }

  checkout.querySelectorAll('[data-address-select]').forEach(select => {
    const preview = select.closest('[data-address-section]').querySelector('[data-address-preview]');
    select.addEventListener('change', () => {
      const template = document.getElementById('checkout-address-' + select.value);
      preview.replaceChildren();
      preview.hidden = !template;
      if (template) preview.append(template.content.cloneNode(true));
    });
  });

  form.addEventListener('submit', event => {
    if (submitting || checkout.dataset.syncing) {
      event.preventDefault();
      return;
    }
    if (event.submitter?.matches('[data-coupon-action]')) return;
    if (!canPlaceOrder) {
      event.preventDefault();
      return;
    }

    submitting = true;
    placeOrder.disabled = true;
    placeOrder.textContent = 'Placing order…';
  });

  window.addEventListener('pageshow', event => {
    if (event.persisted && submitting) {
      submitting = false;
      placeOrder.disabled = !canPlaceOrder;
      placeOrder.textContent = 'Place order';
    }
  });
})();
