// Переключатель периода: цены меняются средствами CSS (:has),
// скрипт добавляет объявление для скринридеров и короткую анимацию цены.
(function () {
  var radios = document.querySelectorAll('input[name="billing"]');
  var status = document.getElementById('billing-status');
  var prices = document.querySelectorAll('.price');
  if (!radios.length || !status) return;

  var messages = {
    month: 'Цены показаны за месяц',
    year: 'Цены показаны за месяц при оплате на год, скидка 20%'
  };

  radios.forEach(function (radio) {
    radio.addEventListener('change', function () {
      if (!radio.checked) return;
      status.textContent = messages[radio.value] || '';

      prices.forEach(function (price) {
        price.classList.remove('is-changing');
        void price.offsetWidth; // перезапуск анимации при быстром переключении
        price.classList.add('is-changing');
      });
    });
  });
})();
