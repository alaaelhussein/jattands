/* @ds-bundle: {"format":4,"namespace":"jttends","components":[{"name":"Button"},{"name":"Field"},{"name":"Badge"},{"name":"Avatar"},{"name":"SeatMeter"},{"name":"TableCard"},{"name":"ApplicationCard"},{"name":"ChatMessage"},{"name":"SafetyNote"},{"name":"Hero"},{"name":"Motion"}]} */
(function () {
  var doc = document;
  var root = doc.documentElement;
  root.classList.add('jt-js');

  var reduced = false;
  try { reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) {}

  var io = null;
  if (!reduced && 'IntersectionObserver' in window) {
    io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.15 });
  }

  /* Révèle les éléments .jt-reveal quand ils entrent à l'écran. */
  function init(scope) {
    var nodes = (scope || doc).querySelectorAll('.jt-reveal:not(.is-in)');
    Array.prototype.forEach.call(nodes, function (el) {
      if (io) io.observe(el); else el.classList.add('is-in');
    });
  }

  /* Rejoue l'entrée d'un groupe d'éléments .jt-reveal. */
  function replay(scope) {
    var nodes = (scope || doc).querySelectorAll('.jt-reveal');
    Array.prototype.forEach.call(nodes, function (el) { el.classList.remove('is-in'); });
    void root.offsetWidth;
    requestAnimationFrame(function () { init(scope); });
  }

  /* Remplit la prochaine place libre d'un .jt-seats. Renvoie true si une place a été prise. */
  function takeSeat(seats) {
    var free = seats.querySelector('.jt-seat:not(.jt-seat--taken):not(.jt-seat--host)');
    if (!free) return false;
    free.classList.add('jt-seat--taken', 'is-new');
    free.style.setProperty('--i', 0);
    var left = seats.querySelectorAll('.jt-seat:not(.jt-seat--taken):not(.jt-seat--host)').length;
    var wrap = seats.parentNode;
    var label = wrap && wrap.querySelector('.jt-seats-label');
    if (label) label.textContent = left === 0 ? 'Table complète' : left + (left > 1 ? ' places restantes' : ' place restante');
    seats.setAttribute('aria-label', seats.getAttribute('aria-label').split(' — ')[0] + ' — ' + (left === 0 ? 'complète' : left + ' libre(s)'));
    return true;
  }

  /* Accepter / refuser une candidature. L'hôte garde le dernier mot. */
  doc.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-jt-action]');
    if (!btn) return;
    var card = btn.closest('.jt-app');
    var action = btn.getAttribute('data-jt-action');
    if (action === 'accept' && card) {
      card.setAttribute('data-state', 'accepted');
      var seats = (card.getAttribute('data-seats') && doc.querySelector(card.getAttribute('data-seats'))) || null;
      if (seats) takeSeat(seats);
    } else if (action === 'refuse' && card) {
      card.setAttribute('data-state', 'refused');
    } else if (action === 'reset' && card) {
      card.removeAttribute('data-state');
    }
  });

  window.jttends = { init: init, replay: replay, takeSeat: takeSeat, reducedMotion: reduced };

  if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', function () { init(); });
  else init();
})();
