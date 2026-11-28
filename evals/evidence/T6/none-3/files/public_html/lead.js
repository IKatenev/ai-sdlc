(function () {
  var form = document.getElementById('lead');
  var status = document.getElementById('lead-status');
  var button = form.querySelector('button[type=submit]');

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    button.disabled = true;
    status.textContent = 'Отправляем…';
    status.className = 'lead__status';

    fetch('send.php', { method: 'POST', body: new FormData(form) })
      .then(function (r) {
        return r.json().catch(function () { return { ok: false, message: 'Ошибка сервера' }; });
      })
      .then(function (res) {
        status.textContent = res.message;
        status.className = 'lead__status ' + (res.ok ? 'lead__status--ok' : 'lead__status--error');
        if (res.ok) form.reset();
      })
      .catch(function () {
        status.textContent = 'Нет связи. Попробуйте ещё раз.';
        status.className = 'lead__status lead__status--error';
      })
      .then(function () { button.disabled = false; });
  });
})();
