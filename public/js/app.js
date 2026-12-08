(function () {
  'use strict';

  document.addEventListener('click', function (e) {
    const t = e.target.closest('[data-toggle]');
    if (t) {
      const el = document.querySelector(t.dataset.toggle);
      if (el) el.classList.toggle(t.dataset.toggleClass || 'show');
    }
    const f = e.target.closest('[data-focus]');
    if (f) {
      const el = document.querySelector(f.dataset.focus);
      if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); el.focus(); }
    }
    const d = e.target.closest('[data-dismiss="flash"]');
    if (d) d.closest('.flash').remove();
    const o = e.target.closest('[data-open-modal]');
    if (o && typeof window.openAddModal === 'function') window.openAddModal(o.dataset.openModal);
    if (e.target.closest('[data-close-modal]') && typeof window.closeAddModal === 'function') window.closeAddModal();
  });

  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    const msg = e.target.dataset ? e.target.dataset.confirm : '';
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  const hero = document.getElementById('hero-search');
  if (hero) hero.addEventListener('submit', function (e) {
    e.preventDefault();
    if (typeof window.filterCards === 'function') window.filterCards();
  });

  const modSearch = document.getElementById('cuModuleSearch');
  if (modSearch) modSearch.addEventListener('input', function () {
    let visible = 0;
    document.querySelectorAll('.cu-module-card').forEach(function (card) {
      const ok = card.dataset.moduleSearch.includes(modSearch.value.trim().toLowerCase());
      card.hidden = !ok;
      if (ok) visible++;
    });
    const none = document.getElementById('cuNoResults');
    if (none) none.hidden = visible !== 0;
  });

  const counter = document.getElementById('cityup-users-count');
  const caption = document.getElementById('cityup-users-caption');
  if (counter) {
    let timer = null;
    const refresh = function () {
      fetch('index.php?page=users-count', { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
        .then(function (d) {
          if (d && d.ok) { counter.textContent = Number(d.count).toLocaleString('en-US'); if (caption) caption.textContent = 'Registered accounts'; }
        })
        .catch(function () { if (caption) caption.textContent = 'Counter unavailable'; });
    };
    const start = function () { if (!timer) timer = setInterval(refresh, 10000); };
    const stop = function () { clearInterval(timer); timer = null; };
    document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); else { refresh(); start(); } });
    start();
  }

  document.querySelectorAll('textarea[data-counter]').forEach(function (ta) {
    const max = ta.getAttribute('maxlength');
    const out = document.createElement('small');
    out.className = 'char-counter';
    ta.insertAdjacentElement('afterend', out);
    const update = function () { out.textContent = ta.value.length + (max ? ' / ' + max : '') + ' characters'; };
    ta.addEventListener('input', update);
    update();
  });

  document.querySelectorAll('.flash-success').forEach(function (el) { setTimeout(function () { el.remove(); }, 7000); });

  document.querySelectorAll('[data-star-picker]').forEach(function (picker) {
    const radios = Array.from(picker.querySelectorAll('input[type="radio"]'));
    const labels = Array.from(picker.querySelectorAll('.star-row label'));
    const hint = picker.querySelector('[data-star-hint]');
    let hints = [];
    try { hints = JSON.parse(picker.dataset.hints || '[]'); } catch (e) { hints = []; }
    const idle = hint ? hint.textContent : '';
    const current = function () { const c = radios.find(function (r) { return r.checked; }); return c ? Number(c.value) : 0; };
    const say = function (n) {
      if (!hint) return;
      hint.textContent = n ? (hints[n - 1] || '') : idle;
      hint.classList.toggle('has-value', n > 0);
    };
    if (current()) say(current());
    labels.forEach(function (label) {
      const n = Number(label.getAttribute('for').replace('rate', ''));
      label.addEventListener('mouseenter', function () { say(n); });
    });
    picker.querySelector('.star-row').addEventListener('mouseleave', function () { say(current()); });
    radios.forEach(function (r) {
      r.addEventListener('change', function () {
        const n = current();
        say(n);
        labels.forEach(function (label, i) {
          const value = 5 - i;
          label.classList.remove('pop');
          if (value <= n) {
            void label.offsetWidth;
            label.style.animationDelay = ((n - value) * 0.06) + 's';
            label.classList.add('pop');
          }
        });
      });
    });
  });
})();
