(function () {
  'use strict';

  var DISCOUNT = 0.2;
  var section = document.getElementById('tarify');
  if (!section) return;

  var buttons = section.querySelectorAll('[data-period]');
  var plans = section.querySelectorAll('.plan');
  var status = document.getElementById('pricing-status');
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function rub(n) {
    return new Intl.NumberFormat('ru-RU').format(n).replace(/ | /g, ' ') + ' ₽';
  }

  function render(period, announce) {
    var yearly = period === 'year';
    var spoken = [];

    plans.forEach(function (plan) {
      var month = Number(plan.dataset.month);
      var perMonth = yearly ? Math.round(month * (1 - DISCOUNT)) : month;
      var yearTotal = perMonth * 12;
      var fullYear = month * 12;
      var amount = plan.querySelector('[data-amount]');
      var note = plan.querySelector('[data-note]');
      var unit = plan.querySelector('.plan__unit');

      amount.textContent = rub(perMonth);
      unit.textContent = 'в месяц';
      if (yearly) {
        note.innerHTML = 'Платёж за год — ' + rub(yearTotal) + ' вместо <s>' + rub(fullYear) + '</s>';
        spoken.push(plan.dataset.plan + ': ' + rub(perMonth) + ' в месяц, ' + rub(yearTotal) + ' за год');
      } else {
        note.textContent = 'Оплата каждый месяц, отмена в любой момент';
        spoken.push(plan.dataset.plan + ': ' + rub(month) + ' в месяц');
      }
    });

    if (announce && status) {
      status.textContent = (yearly ? 'Оплата за год, скидка 20%. ' : 'Оплата помесячно. ') + spoken.join('. ');
    }
  }

  function setPeriod(period) {
    buttons.forEach(function (btn) {
      var on = btn.dataset.period === period;
      btn.classList.toggle('is-active', on);
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    });

    var targets = section.querySelectorAll('.plan__amount, .plan__note');
    if (reduceMotion) {
      render(period, true);
      return;
    }
    targets.forEach(function (el) { el.classList.add('is-switching'); });
    window.setTimeout(function () {
      render(period, true);
      targets.forEach(function (el) { el.classList.remove('is-switching'); });
    }, 160);
  }

  buttons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (btn.getAttribute('aria-pressed') === 'true') return;
      setPeriod(btn.dataset.period);
    });
  });

  render('month', false);
})();
