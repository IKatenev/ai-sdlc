(function () {
  'use strict';

  var DISCOUNT = 0.2;
  var section = document.getElementById('pricing');
  if (!section) return;

  var plans = section.querySelectorAll('.plan');
  var status = document.getElementById('billing-status');
  var radios = section.querySelectorAll('input[name="billing"]');

  function rub(n) {
    return new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 0 })
      .format(Math.round(n))
      .replace(/\s/g, ' ') + ' ₽';
  }

  function render(mode) {
    var yearly = mode === 'year';
    var names = [];

    plans.forEach(function (plan) {
      var month = Number(plan.dataset.month);
      var lessons = Number(plan.dataset.lessons);
      var perMonth = yearly ? month * (1 - DISCOUNT) : month;

      plan.querySelector('[data-price]').textContent = rub(perMonth);
      plan.querySelector('[data-period]').textContent = 'в месяц';
      plan.querySelector('[data-per-lesson]').textContent = rub(perMonth / lessons) + ' за занятие';
      plan.querySelector('[data-total]').textContent = yearly
        ? 'Оплата за год: ' + rub(perMonth * 12) + ' (экономия ' + rub(month * 12 * DISCOUNT) + ')'
        : '';

      names.push(plan.querySelector('.plan__name').textContent + ' — ' + rub(perMonth) + ' в месяц');
    });

    section.classList.remove('is-swapping');
    void section.offsetWidth; // перезапуск анимации
    section.classList.add('is-swapping');

    status.textContent = (yearly ? 'Оплата за год, скидка 20%. ' : 'Оплата помесячно. ') + names.join('; ');
  }

  radios.forEach(function (radio) {
    radio.addEventListener('change', function () {
      if (radio.checked) render(radio.value);
    });
  });

  var checked = section.querySelector('input[name="billing"]:checked');
  // Браузер мог восстановить выбор после перезагрузки: синхронизируем цены.
  if (checked && checked.value === 'year') render('year');
})();
