(function () {
  var root = document.getElementById('plans');
  if (!root) return;

  var buttons = root.querySelectorAll('.switch__btn');
  var plans = root.querySelectorAll('.plan');
  var status = document.getElementById('plans-status');
  var fmt = new Intl.NumberFormat('ru-RU');
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  var timer;

  function render(period) {
    var yearly = period === 'year';
    plans.forEach(function (plan) {
      var month = Number(plan.dataset.month);
      var perMonth = Number(plan.dataset[yearly ? 'year' : 'month']);
      plan.querySelector('.js-amount').textContent = fmt.format(perMonth);
      plan.querySelector('.js-note').textContent = yearly
        ? 'Оплата за год: ' + fmt.format(perMonth * 12) + ' ₽ (вместо ' + fmt.format(month * 12) + ' ₽)'
        : 'Оплата каждый месяц';
    });
    buttons.forEach(function (b) {
      b.setAttribute('aria-pressed', String(b.dataset.period === period));
    });
    status.textContent = yearly
      ? 'Показаны цены при оплате за год, скидка 20%'
      : 'Показаны цены при оплате помесячно';
  }

  function setPeriod(period) {
    if (reduce.matches) { render(period); return; }
    clearTimeout(timer);
    root.classList.add('is-swapping');
    timer = setTimeout(function () {
      render(period);
      root.classList.remove('is-swapping');
    }, 140);
  }

  buttons.forEach(function (b) {
    b.addEventListener('click', function () {
      if (b.getAttribute('aria-pressed') !== 'true') setPeriod(b.dataset.period);
    });
  });
})();
