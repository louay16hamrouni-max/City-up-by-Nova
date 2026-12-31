/* Runs before first paint: marks JS support and skips the loading screen after the first page of a session. */
(function () {
  var r = document.documentElement;
  r.classList.add('cu-js');
  try { if (sessionStorage.getItem('cu-loaded') === '1') r.classList.add('cu-seen'); } catch (e) {}
})();
