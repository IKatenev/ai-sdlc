(function () {
  'use strict';

  var YEAR_DISCOUNT = 0.2;
  var fmt = new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 0 });
  var money = function (n) { return fmt.format(n).replace(/\s/g, ' ') + ' ₽'; };

  var section = document.getElementById('pricing');
  var status = document.getElementById('billing-status');
  if (!section) return;

  var plans = section.querySelectorAll('.plan[data-month]');
  var inputs = section.querySelectorAll('input[name="billing"]');

  function render(mode, announce) {
    var yearly = mode === 'year';

    plans.forEach(function (plan) {
      var month = Number(plan.getAttribute('data-month'));
      var perMonth = yearly ? Math.round(month * (1 - YEAR_DISCOUNT)) : month;
      var yearTotal = perMonth * 12;
      var saved = month * 12 - yearTotal;

      plan.querySelector('[data-price]').textContent = money(perMonth);
      plan.querySelector('[data-note]').textContent = yearly
        ? 'Оплата за год: ' + money(yearTotal) + ' · экономия ' + money(saved)
        : 'Оплата каждый месяц';
    });

    if (announce && status) {
      status.textContent = yearly
        ? 'Показаны цены при оплате за год, скидка 20%'
        : 'Показаны цены при оплате помесячно';
    }
  }

  inputs.forEach(function (input) {
    input.addEventListener('change', function () {
      if (input.checked) render(input.value, true);
    });
  });

  // Учитываем состояние после возврата назад в браузере
  var checked = section.querySelector('input[name="billing"]:checked');
  render(checked ? checked.value : 'month', false);
})();
