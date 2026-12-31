(function () {
  'use strict';

  // Live countdown ("2d 4h", "3h 12m", "45m")
  var counters = document.querySelectorAll('[data-countdown]');
  function fmt(ms) {
    if (ms <= 0) return 'now';
    var m = Math.floor(ms / 60000), d = Math.floor(m / 1440), h = Math.floor((m % 1440) / 60);
    if (d > 0) return d + 'd ' + h + 'h';
    if (h > 0) return h + 'h ' + (m % 60) + 'm';
    return Math.max(1, m) + ' min';
  }
  function tick() { counters.forEach(function (el) { el.textContent = fmt(new Date(el.dataset.countdown).getTime() - Date.now()); }); }
  if (counters.length) { tick(); setInterval(tick, 30000); }

  // Auto-submit filters
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { if (el.form) el.form.submit(); });
  });

  // Seat stepper + live total
  document.querySelectorAll('form.ev-reserve').forEach(function (form) {
    var input = form.querySelector('input[name="seats"]');
    var totalEl = form.querySelector('[data-total]');
    var unit = parseFloat(form.dataset.unitPrice || '0');
    var cur = form.dataset.currency || 'TND';
    function clamp() {
      var min = parseInt(input.min, 10) || 1, max = parseInt(input.max, 10) || 1;
      var v = parseInt(input.value, 10);
      if (Number.isNaN(v)) v = min;
      input.value = Math.min(max, Math.max(min, v));
    }
    function render() {
      if (!totalEl) return;
      var n = parseInt(input.value, 10) || 1;
      totalEl.textContent = unit <= 0 ? 'Free' : 'Total: ' + (unit * n).toFixed(3).replace(/\.?0+$/, '') + ' ' + cur;
    }
    form.querySelectorAll('[data-step]').forEach(function (b) {
      b.addEventListener('click', function () { input.value = (parseInt(input.value, 10) || 1) + parseInt(b.dataset.step, 10); clamp(); render(); });
    });
    input.addEventListener('input', render);
    input.addEventListener('change', function () { clamp(); render(); });
  });

  // Cover preview
  var cover = document.querySelector('[data-cover-input]');
  var prev = document.querySelector('[data-cover-preview]');
  if (cover && prev) cover.addEventListener('change', function () {
    var f = cover.files && cover.files[0];
    if (!f || !/^image\/(jpeg|png|webp)$/.test(f.type)) return;
    var r = new FileReader();
    r.onload = function () { prev.style.backgroundImage = 'url("' + r.result + '")'; prev.textContent = ''; };
    r.readAsDataURL(f);
  });

  // Activity form: event bounds follow the selected event
  var af = document.querySelector('form[data-bounds]');
  if (af) {
    var bounds = {};
    try { bounds = JSON.parse(af.dataset.bounds); } catch (e) { bounds = {}; }
    var sel = af.querySelector('#ac-event');
    var apply = function () {
      var b = bounds[sel.value] || ['', ''];
      af.querySelectorAll('#ac-start,#ac-end').forEach(function (i) { i.dataset.min = b[0]; i.dataset.max = b[1]; });
    };
    if (sel) { sel.addEventListener('change', apply); apply(); }
  }

  // Character counters
  document.querySelectorAll('textarea[data-counter]').forEach(function (t) {
    var max = parseInt(t.getAttribute('maxlength') || '0', 10);
    if (!max) return;
    var c = document.createElement('small');
    c.className = 'char-counter';
    t.insertAdjacentElement('afterend', c);
    var upd = function () { c.textContent = t.value.length + ' / ' + max; };
    t.addEventListener('input', upd); upd();
  });

  // Copy ticket code & print
  document.addEventListener('click', function (e) {
    var cp = e.target.closest('[data-copy]');
    if (cp) {
      var src = document.querySelector(cp.dataset.copy);
      if (src && navigator.clipboard) {
        navigator.clipboard.writeText(src.textContent.trim()).then(function () {
          var old = cp.innerHTML; cp.textContent = 'Copied!';
          setTimeout(function () { cp.innerHTML = old; }, 1400);
        });
      }
    }
    if (e.target.closest('[data-print]')) window.print();
  });
})();
