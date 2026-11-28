(function () {
  'use strict';

  var billing = document.getElementById('billing');
  if (!billing) return;

  var amounts = document.querySelectorAll('.plan__amount');
  var notes = document.querySelectorAll('.plan__note');
  var buttons = document.querySelectorAll('.button[data-plan]');
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  var timers = new WeakMap();

  // Screen readers get one polite announcement instead of three silent changes.
  var live = document.createElement('p');
  live.className = 'visually-hidden';
  live.setAttribute('role', 'status');
  billing.parentNode.insertBefore(live, billing.nextSibling);

  function format(n) {
    return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
  }

  function tween(el, to) {
    var from = parseInt(el.textContent.replace(/\D/g, ''), 10) || to;
    cancelAnimationFrame(timers.get(el));
    if (reduceMotion.matches || from === to) {
      el.textContent = format(to);
      return;
    }
    var start = performance.now();
    var duration = 350;
    (function step(now) {
      var t = Math.min((now - start) / duration, 1);
      var eased = 1 - Math.pow(1 - t, 3);
      el.textContent = format(from + (to - from) * eased);
      if (t < 1) timers.set(el, requestAnimationFrame(step));
    })(start);
  }

  function apply(period) {
    amounts.forEach(function (el) { tween(el, parseInt(el.dataset[period], 10)); });
    notes.forEach(function (el) { el.innerHTML = el.dataset[period]; });
    buttons.forEach(function (a) {
      var plan = a.dataset.plan;
      a.setAttribute('aria-label',
        'Записаться на «' + plan + '», ' + (period === 'year' ? 'оплата за год' : 'оплата помесячно'));
      a.href = '#enroll?plan=' + encodeURIComponent(plan) + '&period=' + period;
    });
    live.textContent = period === 'year'
      ? 'Показаны цены при оплате за год, скидка 20%.'
      : 'Показаны цены при оплате помесячно.';
  }

  billing.addEventListener('change', function (e) {
    if (e.target.name === 'billing') apply(e.target.value);
  });

  // Restore state if the browser kept the checked radio (back navigation).
  var checked = billing.querySelector('input:checked');
  if (checked && checked.value === 'year') apply('year');
})();
