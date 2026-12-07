(function () {
  'use strict';

  var BANNED = ['arnaque', 'idiot', 'nul a chier', 'connard', 'merde', 'scam', 'stupid', 'casino', 'viagra', 'crypto'];
  var CAPS_RATIO = 0.7;

  function reasons(text) {
    var found = [];
    if (/(https?:\/\/|www\.|\.com\b|\.net\b|\.tn\b)/i.test(text)) found.push('Lien externe');
    var letters = text.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ]/g, '');
    if (letters.length >= 10) {
      var upper = letters.replace(/[^A-ZÀ-ÖØ-Þ]/g, '').length;
      if (upper / letters.length > CAPS_RATIO) found.push('Trop de majuscules');
    }
    if (/(.)\1{4,}/.test(text)) found.push('Caractères répétés');
    var lower = text.toLowerCase();
    for (var i = 0; i < BANNED.length; i++) {
      if (lower.indexOf(BANNED[i]) !== -1) { found.push('Mot interdit'); break; }
    }
    return found;
  }

  document.querySelectorAll('textarea[data-spam-check]').forEach(function (ta) {
    var hint = ta.parentElement.querySelector('[data-spam-hint]');
    if (!hint) return;
    function update() {
      var list = reasons(ta.value);
      hint.hidden = list.length === 0;
      hint.textContent = list.length ? '⚠ ' + list.join(', ') + ' : votre avis sera vérifié par la modération avant publication.' : '';
    }
    ta.addEventListener('input', update);
    update();
  });

  document.querySelectorAll('.dist-bar > span').forEach(function (bar) {
    var target = bar.style.width;
    bar.style.width = '0';
    window.requestAnimationFrame(function () {
      window.requestAnimationFrame(function () { bar.style.width = target; });
    });
  });
})();
