(function () {
  'use strict';

  const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  function label(input) { return input.dataset.label || input.name || 'This field'; }

  function check(input) {
    if (input.disabled || input.type === 'hidden' || input.type === 'submit' || input.type === 'button') return '';
    const v = input.type === 'password' ? input.value : input.value.trim();
    const name = label(input);

    if (input.type === 'radio') {
      const group = input.form ? input.form.querySelectorAll('input[type="radio"][name="' + input.name + '"]') : [];
      const chosen = Array.prototype.some.call(group, function (r) { return r.checked; });
      return input.required && !chosen ? (input.dataset.requiredMessage || name + ' is required.') : '';
    }
    if (input.type === 'checkbox') return '';
    if (input.required && v === '') return input.dataset.requiredMessage || name + ' is required.';
    if (v === '') return '';

    const min = parseInt(input.getAttribute('minlength') || '0', 10);
    const max = parseInt(input.getAttribute('maxlength') || '0', 10);
    if (min && v.length < min) return name + ' must be at least ' + min + ' characters long.';
    if (max && v.length > max) return name + ' must not exceed ' + max + ' characters.';
    if (input.type === 'email' && !EMAIL.test(v)) return 'Please enter a valid email address.';
    if (input.type === 'number') {
      const n = Number(v);
      if (Number.isNaN(n)) return name + ' must be a number.';
      if (input.min !== '' && n < Number(input.min)) return name + ' must be at least ' + input.min + '.';
      if (input.max !== '' && n > Number(input.max)) return name + ' must be at most ' + input.max + '.';
    }
    if (input.hasAttribute('data-luhn')) {
      const digits = v.replace(/[\s-]/g, '');
      if (!/^\d{13,19}$/.test(digits)) return 'Card number must have 13 to 19 digits.';
      let sum = 0, alt = false;
      for (let i = digits.length - 1; i >= 0; i--) { let d = Number(digits[i]); if (alt) { d *= 2; if (d > 9) d -= 9; } sum += d; alt = !alt; }
      if (sum % 10 !== 0) return 'This card number is not valid. Please check the digits.';
    }
    if (input.hasAttribute('data-expiry')) {
      const m = /^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/.exec(v);
      if (!m) return 'Expiry date must be in MM/YY format.';
      const now = new Date(), y = 2000 + Number(m[2]), mo = Number(m[1]);
      if (y < now.getFullYear() || (y === now.getFullYear() && mo < now.getMonth() + 1)) return 'This card has expired.';
    }
    if (input.hasAttribute('data-holder') && !/^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ .'\-]{1,79}$/.test(v)) {
      return 'Cardholder name may only contain letters, spaces, apostrophes, dots and dashes.';
    }
    const pattern = input.getAttribute('pattern');
    if (pattern) {
      let ok = true;
      try { ok = new RegExp('^(?:' + pattern + ')$').test(v); } catch (e) { ok = true; }
      if (!ok) return input.dataset.patternMessage || name + ' has an invalid format.';
    }
    if (input.hasAttribute('data-strong') && !(/[A-Za-z]/.test(v) && /\d/.test(v))) {
      return name + ' must contain at least one letter and one digit.';
    }
    if (input.dataset.match) {
      const other = document.querySelector(input.dataset.match);
      if (other && other.value !== input.value) return 'Passwords do not match.';
    }
    return '';
  }

  function errorBox(input) {
    if (input.type === 'radio') {
      const holder = input.closest('fieldset') || input.parentElement;
      let rbox = holder.querySelector('.field-error');
      if (!rbox) {
        rbox = document.createElement('small');
        rbox.className = 'field-error';
        rbox.setAttribute('role', 'alert');
        holder.appendChild(rbox);
      }
      return rbox;
    }
    let box = input.parentElement.querySelector('.field-error[data-for="' + (input.name || input.id) + '"]');
    if (!box) {
      box = document.createElement('small');
      box.className = 'field-error';
      box.dataset.for = input.name || input.id;
      box.setAttribute('role', 'alert');
      (input.nextElementSibling && input.nextElementSibling.classList.contains('strength')
        ? input.nextElementSibling : input).insertAdjacentElement('afterend', box);
    }
    return box;
  }

  function show(input, message) {
    const box = errorBox(input);
    box.textContent = message;
    if (input.type === 'radio') {
      const holder = input.closest('fieldset') || input.parentElement;
      holder.classList.toggle('is-invalid', message !== '');
      return;
    }
    input.classList.toggle('is-invalid', message !== '');
    input.setAttribute('aria-invalid', message !== '' ? 'true' : 'false');
  }

  function validateField(input) { const m = check(input); show(input, m); return m === ''; }

  function strengthOf(v) {
    let score = 0;
    if (v.length >= 8) score++;
    if (v.length >= 12) score++;
    if (/[A-Za-z]/.test(v) && /\d/.test(v)) score++;
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    return Math.min(score, 4);
  }

  function attachStrength(input) {
    const meter = document.createElement('div');
    meter.className = 'strength';
    meter.innerHTML = '<span class="bar"><i></i></span><em></em>';
    input.insertAdjacentElement('afterend', meter);
    const bar = meter.querySelector('i');
    const text = meter.querySelector('em');
    const names = ['Very weak', 'Weak', 'Fair', 'Good', 'Strong'];
    input.addEventListener('input', function () {
      const s = input.value === '' ? -1 : strengthOf(input.value);
      meter.dataset.level = String(s);
      bar.style.width = s < 0 ? '0%' : ((s + 1) * 20) + '%';
      text.textContent = s < 0 ? '' : names[s];
    });
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    const fields = Array.from(form.querySelectorAll('input:not([type=hidden]), select, textarea'));

    fields.forEach(function (input) {
      if (input.hasAttribute('data-strength')) attachStrength(input);
      if (input.type === 'radio') {
        input.addEventListener('change', function () { validateField(input); });
        return;
      }
      input.addEventListener('blur', function () { if (input.value !== '' || input.dataset.touched) validateField(input); input.dataset.touched = '1'; });
      input.addEventListener('input', function () {
        if (input.classList.contains('is-invalid')) validateField(input);
        form.querySelectorAll('[data-match="#' + input.id + '"]').forEach(function (c) { if (c.value !== '') validateField(c); });
      });
    });

    form.addEventListener('submit', function (e) {
      let first = null;
      fields.forEach(function (input) { if (!validateField(input) && !first) first = input; });
      if (first) { e.preventDefault(); e.stopImmediatePropagation(); first.focus(); }
    }, true);
  });
})();
