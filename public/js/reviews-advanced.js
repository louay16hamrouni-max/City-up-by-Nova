(function () {
  'use strict';

  var BANNED = ['arnaque', 'idiot', 'nul a chier', 'connard', 'merde', 'scam', 'stupid', 'casino', 'viagra', 'crypto'];
  var CAPS_RATIO = 0.7;
  var EMOJI = /[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\u{2B50}\u{2B55}]/gu;
  var LETTER = /\p{L}/gu;
  var PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

  function countOf(text, re) {
    var m = text.match(re);
    return m ? m.length : 0;
  }

  function reasons(text) {
    var found = [];
    if (/(https?:\/\/|www\.|\.com\b|\.net\b|\.tn\b)/i.test(text)) found.push('Lien externe');
    var letters = text.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ]/g, '');
    if (letters.length >= 10) {
      var upper = letters.replace(/[^A-ZÀ-ÖØ-Þ]/g, '').length;
      if (upper / letters.length > CAPS_RATIO) found.push('Trop de majuscules');
    }
    if (/(.)\1{4,}/u.test(text)) found.push('Caractères répétés');
    var lower = text.toLowerCase();
    for (var i = 0; i < BANNED.length; i++) {
      if (lower.indexOf(BANNED[i]) !== -1) { found.push('Mot interdit'); break; }
    }
    return found;
  }

  var counter = document.querySelector('[data-emoji-count]');
  var emojiMax = counter ? parseInt(counter.dataset.max || '10', 10) : 10;

  window.cityupCommentCheck = function (value) {
    if (countOf(value, LETTER) < 5) return 'Le commentaire doit contenir au moins 5 lettres : un avis ne peut pas être composé uniquement d\'emojis.';
    if (countOf(value, EMOJI) > emojiMax) return 'Maximum ' + emojiMax + ' emojis par avis.';
    return '';
  };

  document.querySelectorAll('textarea[data-spam-check]').forEach(function (ta) {
    var hint = ta.parentElement.querySelector('[data-spam-hint]');
    function update() {
      if (hint) {
        var list = reasons(ta.value);
        hint.hidden = list.length === 0;
        hint.textContent = list.length ? '⚠ ' + list.join(', ') + ' : votre avis sera vérifié par la modération avant publication.' : '';
      }
      if (counter) {
        var n = countOf(ta.value, EMOJI);
        counter.textContent = n + ' / ' + emojiMax + ' emojis';
        counter.classList.toggle('is-over', n > emojiMax);
      }
    }
    ta.addEventListener('input', update);
    update();
  });

  document.querySelectorAll('[data-emoji-target]').forEach(function (bar) {
    var ta = document.getElementById(bar.dataset.emojiTarget);
    if (!ta) return;
    bar.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-emoji]');
      if (!btn) return;
      e.preventDefault();
      var emoji = btn.dataset.emoji;
      var start = ta.selectionStart != null ? ta.selectionStart : ta.value.length;
      var end = ta.selectionEnd != null ? ta.selectionEnd : ta.value.length;
      var max = parseInt(ta.getAttribute('maxlength') || '0', 10);
      if (max && ta.value.length - (end - start) + emoji.length > max) return;
      ta.value = ta.value.slice(0, start) + emoji + ta.value.slice(end);
      var pos = start + emoji.length;
      ta.focus();
      ta.setSelectionRange(pos, pos);
      ta.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });

  document.querySelectorAll('input[data-photo-input]').forEach(function (input) {
    var field = input.closest('.photo-field');
    var error = field ? field.querySelector('[data-photo-error]') : null;
    var preview = field ? field.querySelector('[data-photo-preview]') : null;
    var maxBytes = parseInt(input.dataset.maxBytes || '2097152', 10);
    var minSide = parseInt(input.dataset.minSide || '200', 10);

    function fail(message) {
      input.value = '';
      if (error) error.textContent = message;
      if (preview) { preview.hidden = true; preview.removeAttribute('src'); }
    }

    input.addEventListener('change', function () {
      if (error) error.textContent = '';
      var file = input.files && input.files[0];
      if (!file) { if (preview) preview.hidden = true; return; }
      if (PHOTO_TYPES.indexOf(file.type) === -1) return fail('Format de photo non accepté : utilisez JPG, PNG ou WEBP.');
      if (file.size > maxBytes) return fail('La photo ne doit pas dépasser 2 Mo.');
      var reader = new FileReader();
      reader.onload = function () {
        var img = new Image();
        img.onload = function () {
          if (Math.min(img.naturalWidth, img.naturalHeight) < minSide) return fail('La photo est trop petite (minimum ' + minSide + ' × ' + minSide + ' pixels).');
          if (preview) { preview.src = reader.result; preview.hidden = false; }
        };
        img.onerror = function () { fail('Ce fichier n\'est pas une image valide.'); };
        img.src = reader.result;
      };
      reader.readAsDataURL(file);
    });
  });

  document.querySelectorAll('.dist-bar > span').forEach(function (bar) {
    var target = bar.style.width;
    bar.style.width = '0';
    window.requestAnimationFrame(function () {
      window.requestAnimationFrame(function () { bar.style.width = target; });
    });
  });
})();
