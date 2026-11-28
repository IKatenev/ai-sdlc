(function () {
  'use strict';

  var inputs = document.querySelectorAll('input[name="period"]');
  var amounts = document.querySelectorAll('.plan__amount');
  var notes = document.querySelectorAll('.plan__note');
  var periods = document.querySelectorAll('.plan__period');
  var status = document.getElementById('period-status');
  var fmt = new Intl.NumberFormat('ru-RU');

  function apply(mode, announce) {
    amounts.forEach(function (el) {
      el.textContent = fmt.format(Number(el.dataset[mode]));
      el.classList.remove('is-changing');
      void el.offsetWidth; // перезапуск анимации
      el.classList.add('is-changing');
    });
    notes.forEach(function (el) {
      el.textContent = el.dataset[mode];
    });
    periods.forEach(function (el) {
      el.textContent = mode === 'year' ? 'в месяц при оплате за год' : 'в месяц';
    });
    if (announce && status) {
      status.textContent = mode === 'year'
        ? 'Показаны цены при оплате за год, скидка 20%'
        : 'Показаны цены при помесячной оплате';
    }
  }

  inputs.forEach(function (input) {
    input.addEventListener('change', function () {
      if (input.checked) apply(input.value === 'year' ? 'year' : 'month', true);
    });
  });

  // восстановление состояния после перезагрузки (браузер мог сохранить выбор)
  var checked = document.querySelector('input[name="period"]:checked');
  if (checked && checked.value === 'year') apply('year', false);
})();
