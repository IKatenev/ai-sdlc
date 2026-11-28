(function () {
  'use strict';

  var section = document.getElementById('pricing');
  if (!section) return;

  var inputs = section.querySelectorAll('input[name="billing"]');
  var plans = section.querySelectorAll('.plan');
  var status = section.querySelector('[data-status]');
  var DISCOUNT_LABEL = '−20%';

  function format(n) {
    // 1990 -> «1 990 ₽» с неразрывными пробелами
    return new Intl.NumberFormat('ru-RU').format(n).replace(/\s/g, ' ') + ' ₽';
  }

  function render(mode) {
    var yearly = mode === 'year';

    plans.forEach(function (plan) {
      var month = Number(plan.dataset.month);
      var perMonth = Number(yearly ? plan.dataset.year : plan.dataset.month);
      var amount = plan.querySelector('[data-amount]');
      var note = plan.querySelector('[data-note]');

      amount.textContent = format(perMonth);

      if (yearly) {
        note.textContent = 'Оплата за год: ' + format(perMonth * 12) +
          ' вместо ' + format(month * 12) + ' (' + DISCOUNT_LABEL + ')';
      } else {
        note.textContent = 'Оплата каждый месяц';
      }
    });

    if (status) {
      status.textContent = yearly
        ? 'Показаны цены при оплате за год, скидка 20%'
        : 'Показаны цены при помесячной оплате';
    }
  }

  inputs.forEach(function (input) {
    input.addEventListener('change', function () {
      if (input.checked) render(input.value);
    });
  });

  // Учитываем состояние, восстановленное браузером при возврате на страницу
  var checked = section.querySelector('input[name="billing"]:checked');
  render(checked ? checked.value : 'month');
  if (status) status.textContent = '';
})();
