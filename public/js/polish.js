/* CityUp polish layer: loader, motion, toasts, command palette, small UX helpers. No dependencies, CSP-safe. */
(function () {
  'use strict';
  var root = document.documentElement;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var t0 = performance.now();
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---- Loading screen: shown once per session, minimum ~600 ms, never blocks content ---- */
  function hideLoader() {
    var wait = Math.max(0, 600 - (performance.now() - t0));
    setTimeout(function () {
      root.classList.add('cu-ready');
      try { sessionStorage.setItem('cu-loaded', '1'); } catch (e) {}
      setTimeout(function () { var l = $('#cuLoader'); if (l) l.setAttribute('hidden', ''); }, 600);
    }, root.classList.contains('cu-seen') ? 0 : wait);
  }
  if (document.readyState === 'complete') hideLoader(); else window.addEventListener('load', hideLoader);
  setTimeout(hideLoader, 3500); // safety net

  /* ---- Scroll reveal ---- */
  var autoReveal = '.place-card,.ev-card,.hub-card,.cu-module-card,.review-card,.plan-card,.pack-card,.stat-card,.admin-main .panel,.cu-mod,.cu-top-card';
  function setupReveal() {
    var els = $$('[data-reveal]');
    $$(autoReveal).forEach(function (el, i) {
      if (el.closest('[hidden]') || el.hasAttribute('data-reveal')) return;
      el.setAttribute('data-reveal', '');
      el.style.setProperty('--cu-d', Math.min((i % 6) * 0.06, 0.3) + 's');
      els.push(el);
    });
    if (reduce || !('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('is-in'); startCount(e); }); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); startCount(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    els.forEach(function (e) { io.observe(e); });
    setTimeout(function () { els.forEach(function (e) { e.classList.add('is-in'); startCount(e); }); }, 3000);
  }

  /* ---- Count-up for [data-count] ---- */
  function startCount(scope) {
    var list = scope.matches && scope.matches('[data-count]') ? [scope] : $$('[data-count]', scope);
    list.forEach(function (el) {
      if (el.dataset.counted) return; el.dataset.counted = '1';
      var to = parseInt(el.dataset.count, 10) || 0;
      if (reduce || to <= 0) { el.textContent = String(to); return; }
      var start = performance.now(), dur = 900;
      (function step(now) {
        var p = Math.min(1, (now - start) / dur), e = 1 - Math.pow(1 - p, 3);
        el.textContent = String(Math.round(to * e));
        if (p < 1) requestAnimationFrame(step);
      })(start);
    });
  }

  /* ---- Header shadow, scroll progress, back to top ---- */
  var header = $('.site-header');
  var bar = $('#cuProgress');
  var topBtn = document.createElement('button');
  topBtn.type = 'button'; topBtn.className = 'cu-top-btn'; topBtn.setAttribute('aria-label', 'Back to top');
  topBtn.innerHTML = '<i class="fa-solid fa-arrow-up" aria-hidden="true"></i>';
  document.body.appendChild(topBtn);
  topBtn.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }); });
  var ticking = false;
  function onScroll() {
    if (ticking) return; ticking = true;
    requestAnimationFrame(function () {
      var y = window.scrollY || 0, h = document.documentElement.scrollHeight - window.innerHeight;
      if (header) header.classList.toggle('is-scrolled', y > 8);
      if (bar) bar.style.width = (h > 0 ? Math.min(100, (y / h) * 100) : 0) + '%';
      topBtn.classList.toggle('is-on', y > 700);
      ticking = false;
    });
  }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  /* ---- Toasts: auto-dismiss flash messages ---- */
  $$('.flash').forEach(function (f, i) {
    var close = function () { f.classList.add('is-out'); setTimeout(function () { f.remove(); }, 320); };
    var timer = setTimeout(close, 6000 + i * 600);
    f.addEventListener('mouseenter', function () { clearTimeout(timer); f.style.setProperty('--x', '1'); });
  });

  /* ---- Ripple + loading state on submit ---- */
  document.addEventListener('pointerdown', function (e) {
    var b = e.target.closest('.btn,.btn-primary,.hero-search button,.save-btn');
    if (!b || reduce) return;
    var r = b.getBoundingClientRect(), s = Math.max(r.width, r.height), d = document.createElement('span');
    d.className = 'cu-ripple'; d.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (e.clientX - r.left - s / 2) + 'px;top:' + (e.clientY - r.top - s / 2) + 'px';
    if (getComputedStyle(b).position === 'static') b.style.position = 'relative';
    b.appendChild(d); setTimeout(function () { d.remove(); }, 600);
  });
  document.addEventListener('submit', function (e) {
    setTimeout(function () {
      if (e.defaultPrevented) return;
      var f = e.target; if (!f || f.method === 'get' || (f.method || '').toLowerCase() === 'get') return;
      var b = e.submitter || f.querySelector('button[type=submit],button:not([type])');
      if (b && !b.classList.contains('is-loading')) { b.classList.add('is-loading'); setTimeout(function () { b.classList.remove('is-loading'); }, 8000); }
    }, 0);
  });
  window.addEventListener('pageshow', function () { document.body.classList.remove('cu-leaving'); $$('.is-loading').forEach(function (b) { b.classList.remove('is-loading'); }); });

  /* ---- Page transition on internal navigation ---- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-transition')) return;
    var u; try { u = new URL(a.href, location.href); } catch (x) { return; }
    if (u.origin !== location.origin || (u.pathname === location.pathname && u.search === location.search)) return;
    if (/export|\.ics|ics$|download|pdf|logout/i.test(u.search + u.pathname) || reduce) return;
    document.body.classList.add('cu-leaving');
    setTimeout(function () { document.body.classList.remove('cu-leaving'); }, 1500);
  });

  /* ---- data-history-back (replaces former inline handler) ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-history-back]');
    if (b && window.history.length > 1) { e.preventDefault(); window.history.back(); }
  });

  /* ---- Tables: horizontal scroll wrapper on small screens ---- */
  $$('.admin-main table,.front-page main table').forEach(function (t) {
    if (t.closest('.cu-table-wrap') || t.closest('[hidden]')) return;
    var w = document.createElement('div'); w.className = 'cu-table-wrap'; w.setAttribute('tabindex', '0'); w.setAttribute('role', 'region');
    w.setAttribute('aria-label', 'Scrollable table');
    t.parentNode.insertBefore(w, t); w.appendChild(t);
  });

  /* ---- Command palette ---- */
  var pal = $('#cuPalette'), inp = $('#cuPaletteInput'), list = $('#cuPaletteList'), sBtn = $('#cuPaletteSearch'), term = $('#cuPaletteTerm');
  var lastFocus = null, idx = 0;
  function items() { return $$('li:not([hidden]) a', list).concat(sBtn && !sBtn.hidden ? [sBtn] : []); }
  function mark() { var it = items(); it.forEach(function (a, i) { a.classList.toggle('is-active', i === idx); }); if (it[idx]) it[idx].scrollIntoView({ block: 'nearest' }); }
  function filter() {
    var q = inp.value.trim().toLowerCase();
    $$('li', list).forEach(function (li) { li.hidden = q && li.textContent.toLowerCase().indexOf(q) === -1; });
    if (q.length >= 2) { sBtn.hidden = false; term.textContent = inp.value.trim(); sBtn.href = 'index.php?page=cityhub&q=' + encodeURIComponent(inp.value.trim()); } else { sBtn.hidden = true; }
    idx = 0; mark();
  }
  function openPal() { if (!pal) return; lastFocus = document.activeElement; pal.hidden = false; inp.value = ''; filter(); inp.focus(); document.body.style.overflow = 'hidden'; }
  function closePal() { if (!pal || pal.hidden) return; pal.hidden = true; document.body.style.overflow = ''; if (lastFocus && lastFocus.focus) lastFocus.focus(); }
  if (pal) {
    inp.addEventListener('input', filter);
    pal.addEventListener('mousedown', function (e) { if (e.target === pal) closePal(); });
    inp.addEventListener('keydown', function (e) {
      var it = items();
      if (e.key === 'ArrowDown') { e.preventDefault(); idx = (idx + 1) % Math.max(it.length, 1); mark(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); idx = (idx - 1 + it.length) % Math.max(it.length, 1); mark(); }
      else if (e.key === 'Enter') { e.preventDefault(); if (it[idx]) { window.location.href = it[idx].href; } }
    });
  }
  document.addEventListener('keydown', function (e) {
    var tag = (e.target.tagName || '').toLowerCase(), typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); pal && (pal.hidden ? openPal() : closePal()); }
    else if (e.key === '/' && !typing && pal) { e.preventDefault(); openPal(); }
    else if (e.key === 'Escape') closePal();
  });
  var themeBtn = $('[data-city-theme]');
  if (pal && themeBtn && themeBtn.parentNode) {
    var sb = document.createElement('button'); sb.type = 'button'; sb.className = 'cu-toolbar-btn'; sb.setAttribute('aria-label', 'Open quick search');
    sb.innerHTML = '<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><span class="cu-sb-label">Search</span><kbd>Ctrl K</kbd>';
    sb.addEventListener('click', openPal); themeBtn.parentNode.insertBefore(sb, themeBtn);
  }

  setupReveal();
})();
