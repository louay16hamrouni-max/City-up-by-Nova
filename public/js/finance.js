(function () {
  'use strict';

  const BRAND_ICONS = { visa: 'fa-brands fa-cc-visa', mastercard: 'fa-brands fa-cc-mastercard', amex: 'fa-brands fa-cc-amex', card: 'fa-regular fa-credit-card' };

  function brandOf(n) {
    if (/^4/.test(n)) return 'visa';
    if (/^(5[1-5]|222[1-9]|22[3-9]\d|2[3-6]\d\d|27[01]\d|2720)/.test(n)) return 'mastercard';
    if (/^3[47]/.test(n)) return 'amex';
    return 'card';
  }

  function groupDigits(digits, brand) {
    if (brand === 'amex') {
      return [digits.slice(0, 4), digits.slice(4, 10), digits.slice(10, 15)].filter(Boolean).join(' ');
    }
    return (digits.match(/.{1,4}/g) || []).join(' ');
  }

  document.querySelectorAll('[data-card-form]').forEach(function (box) {
    const preview = box.querySelector('[data-card-preview]');
    const number = box.querySelector('[data-card-number]');
    const holder = box.querySelector('[data-card-holder]');
    const expiry = box.querySelector('[data-card-expiry]');
    const cvv = box.querySelector('[data-card-cvv]');
    const icon = box.querySelector('[data-brand-icon]');
    const outNumber = box.querySelector('[data-preview-number]');
    const outHolder = box.querySelector('[data-preview-holder]');
    const outExpiry = box.querySelector('[data-preview-expiry]');

    function refresh() {
      const digits = number.value.replace(/\D/g, '').slice(0, 19);
      const brand = brandOf(digits);
      number.value = groupDigits(digits, brand);
      if (preview) preview.dataset.brand = brand;
      if (icon) icon.className = BRAND_ICONS[brand];
      if (cvv) cvv.maxLength = brand === 'amex' ? 4 : 3;
      if (outNumber) {
        const pad = brand === 'amex' ? '•••• •••••• •••••' : '•••• •••• •••• ••••';
        const shown = number.value;
        outNumber.textContent = shown + pad.slice(shown.length);
      }
    }

    if (number) number.addEventListener('input', refresh);
    if (holder && outHolder) holder.addEventListener('input', function () { outHolder.textContent = holder.value.trim() ? holder.value.toUpperCase() : 'YOUR NAME'; });
    if (expiry) expiry.addEventListener('input', function () {
      let d = expiry.value.replace(/\D/g, '').slice(0, 4);
      if (d.length >= 3) d = d.slice(0, 2) + '/' + d.slice(2);
      expiry.value = d;
      if (outExpiry) outExpiry.textContent = d || 'MM/YY';
    });
    if (number && number.value) refresh();
    if (holder && holder.value && outHolder) outHolder.textContent = holder.value.toUpperCase();
    if (expiry && expiry.value && outExpiry) outExpiry.textContent = expiry.value;
  });

  document.querySelectorAll('[data-paybox]').forEach(function (box) {
    const radios = box.querySelectorAll('input[name="pay_source"]');
    const panels = box.querySelectorAll('[data-panel]');

    function apply() {
      let chosen = 'wallet';
      radios.forEach(function (r) {
        if (r.checked) chosen = r.value;
        r.closest('.fx-pay-option').classList.toggle('on', r.checked);
      });
      panels.forEach(function (p) {
        const on = p.dataset.panel === chosen;
        p.hidden = !on;
        p.querySelectorAll('input, select').forEach(function (i) {
          i.disabled = !on;
          if (!on) {
            i.classList.remove('is-invalid');
            const err = i.parentElement.querySelector('.field-error');
            if (err) err.textContent = '';
          }
        });
      });
    }

    radios.forEach(function (r) { r.addEventListener('change', apply); });
    apply();
  });

  document.addEventListener('click', function (e) {
    const amount = e.target.closest('[data-amount]');
    if (amount) {
      const target = document.querySelector(amount.dataset.target);
      if (target) { target.value = amount.dataset.amount; target.dispatchEvent(new Event('input', { bubbles: true })); target.focus(); }
    }
    const route = e.target.closest('[data-route-km]');
    if (route) {
      const form = route.closest('form');
      form.elements.from.value = route.dataset.routeFrom;
      form.elements.to.value = route.dataset.routeTo;
      form.elements.km.value = route.dataset.routeKm;
      form.elements.km.dispatchEvent(new Event('input', { bubbles: true }));
    }
    if (e.target.closest('[data-print]')) window.print();
  });

  document.querySelectorAll('form[data-quote]').forEach(function (form) {
    const type = form.dataset.type;
    const discount = Number(form.dataset.discount) || 0;
    const cashback = Number(form.dataset.cashback) || 0;
    const mult = Number(form.dataset.points) || 1;
    const out = function (k) { return form.querySelector('[data-out="' + k + '"]'); };
    const fmt = function (n) { return n.toFixed(3).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' TND'; };
    const checked = function (name) { return form.querySelector('input[name="' + name + '"]:checked'); };
    const num = function (name) { const el = form.elements[name]; return el ? Number(el.value) : NaN; };

    function nights() {
      const a = Date.parse(form.elements.checkin.value), b = Date.parse(form.elements.checkout.value);
      return Number.isFinite(a) && Number.isFinite(b) && b > a ? Math.round((b - a) / 86400000) : 0;
    }

    function compute() {
      let subtotal = 0;
      const c = checked('category') || checked('item');
      if (c) {
        if (type === 'taxi') subtotal = num('km') > 0 ? (Number(c.dataset.base) || 0) + (Number(c.dataset.rate) || 0) * num('km') : 0;
        if (type === 'private_car') subtotal = (Number(c.dataset.hour) || 0) * (num('hours') || 0);
        if (type === 'hotel') subtotal = (Number(c.dataset.night) || 0) * nights();
        if (type === 'experience') subtotal = (Number(c.dataset.person) || 0) * (num('people') || 0);
      }
      subtotal = Math.max(0, Math.round(subtotal * 1000) / 1000);
      const off = Math.round(subtotal * discount) / 100;
      const total = Math.round((subtotal - off) * 1000) / 1000;
      form.dataset.total = String(total);
      if (out('subtotal')) out('subtotal').textContent = subtotal ? fmt(subtotal) : '—';
      if (out('discount')) out('discount').textContent = subtotal ? '−' + fmt(off) : '—';
      if (out('total')) out('total').textContent = subtotal ? fmt(total) : '—';
      if (out('cashback')) out('cashback').textContent = subtotal ? fmt(Math.round(total * cashback) / 100) : '—';
      if (out('points')) out('points').textContent = subtotal ? String(Math.floor(total) * mult) : '—';
    }

    form.addEventListener('input', compute);
    form.addEventListener('change', compute);
    compute();
  });

  document.querySelectorAll('[data-promo]').forEach(function (box) {
    const input = box.querySelector('input[name="promo"]');
    const btn = box.querySelector('[data-promo-apply]');
    const msg = box.querySelector('[data-promo-msg]');
    const form = box.closest('form');
    let timer = null;

    function show(ok, text) {
      msg.textContent = text;
      msg.className = 'fx-promo-msg ' + (text ? (ok ? 'ok' : 'bad') : '');
    }

    function check() {
      const code = input.value.trim().toUpperCase();
      input.value = code;
      if (!code) { show(true, ''); return; }
      if (!/^[A-Z0-9_-]{3,30}$/.test(code)) { show(false, 'Promo code: 3 to 30 letters, digits, _ or -.'); return; }
      const amount = form && form.dataset.total !== undefined ? form.dataset.total : box.dataset.amount;
      if (!(Number(amount) > 0)) { show(false, 'Choose your service first, then apply the code.'); return; }
      btn.disabled = true;
      const url = 'index.php?page=promo-check&code=' + encodeURIComponent(code) + '&purpose=' + encodeURIComponent(box.dataset.purpose) + '&amount=' + encodeURIComponent(amount);
      fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) { show(!!d.ok, d.message || ''); })
        .catch(function () { show(false, 'Could not check the code right now.'); })
        .then(function () { btn.disabled = false; });
    }

    btn.addEventListener('click', check);
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); check(); } });
    input.addEventListener('input', function () { clearTimeout(timer); show(true, ''); });
  });

  document.querySelectorAll('[data-redeem]').forEach(function (box) {
    const input = box.querySelector('input[name="points"]');
    const out = box.querySelector('[data-redeem-out]');
    const rate = Number(box.dataset.rate) || 100;
    input.addEventListener('input', function () {
      const n = parseInt(input.value, 10);
      out.textContent = Number.isFinite(n) && n > 0 ? '= ' + (n / rate).toFixed(3) + ' TND' : '';
    });
  });

  document.querySelectorAll('form[method="post"]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      const btn = form.querySelector('button[type="submit"].fx-btn-block');
      if (!btn) return;
      setTimeout(function () {
        if (e.defaultPrevented) return;
        btn.disabled = true;
        btn.classList.add('is-busy');
      }, 0);
    });
  });

  document.querySelectorAll('[data-count]').forEach(function (el) {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const end = Number(el.dataset.count);
    if (!Number.isFinite(end)) return;
    const dec = Number(el.dataset.dec) || 0;
    const suffix = el.dataset.suffix || '';
    const t0 = performance.now();
    (function step(t) {
      const k = Math.min(1, (t - t0) / 700);
      el.textContent = (end * (1 - Math.pow(1 - k, 3))).toFixed(dec) + suffix;
      if (k < 1) requestAnimationFrame(step);
    })(t0);
  });
})();
