(function () {
  'use strict';

  var DISCOUNT = 0.2;
  var section = document.getElementById('pricing');
  if (!section) return;

  var radios = section.querySelectorAll('input[name="billing"]');
  var plans = section.querySelectorAll('.plan');
  var status = document.getElementById('billing-status');

  var fmt = new Intl.NumberFormat('ru-RU');
  var money = function (n) {
    return fmt.format(n).replace(/\s/g, ' ') + ' ₽';
  };

  function render(mode) {
    var yearly = mode === 'year';
    plans.forEach(function (plan) {
      var monthly = Number(plan.dataset.monthly);
      var yearTotal = Math.round(monthly * 12 * (1 - DISCOUNT));
      var perMonth = Math.round(yearTotal / 12);

      plan.querySelector('[data-amount]').textContent = money(yearly ? perMonth : monthly);
      plan.querySelector('.plan__per').textContent = '/ мес';
      plan.querySelector('[data-note]').textContent = yearly
        ? 'Списывается ' + money(yearTotal) + ' в год, вы экономите ' + money(monthly * 12 - yearTotal)
        : 'Оплата каждый месяц';

      var link = plan.querySelector('[data-plan-link]');
      link.dataset.billing = mode; // для формы записи: тариф + период
    });

    if (status) {
      status.textContent = yearly
        ? 'Показаны цены при оплате за год, скидка 20%.'
        : 'Показаны цены при помесячной оплате.';
    }
  }

  radios.forEach(function (radio) {
    radio.addEventListener('change', function () {
      if (radio.checked) render(radio.value);
    });
  });

  var checked = section.querySelector('input[name="billing"]:checked');
  render(checked ? checked.value : 'month');
  // Первый рендер не должен озвучиваться
  if (status) status.textContent = '';
})();
