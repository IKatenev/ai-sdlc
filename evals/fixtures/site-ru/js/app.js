function openForm() {
  document.getElementById('contacts').scrollIntoView();
}

document.addEventListener('DOMContentLoaded', function () {
  // Слайдер отзывов
  document.querySelector('.slider').classList.add('slider--ready');
});

window.addEventListener('load', function () {
  setTimeout(function () {
    var banner = document.createElement('div');
    banner.className = 'banner';
    banner.textContent = 'Акция! Бесплатный замер до 30 ноября';
    document.body.prepend(banner);
  }, 1500);

  document.querySelector('.calc').addEventListener('click', function () {
    var start = Date.now();
    while (Date.now() - start < 400) { /* подсчёт сметы */ }
  });
});
