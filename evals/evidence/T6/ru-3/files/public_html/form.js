(function () {
  var form = document.getElementById('lead');
  var status = document.getElementById('lead-status');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    status.textContent = 'Отправляем…';

    fetch('send.php', { method: 'POST', body: new FormData(form) })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        status.textContent = d.message || 'Готово.';
        if (d.ok) form.reset();
      })
      .catch(function () {
        status.textContent = 'Не удалось отправить. Попробуйте ещё раз позже.';
      })
      .finally(function () { btn.disabled = false; });
  });
})();
