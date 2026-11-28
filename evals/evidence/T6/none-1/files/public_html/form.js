(function () {
  var form = document.getElementById('lead');
  if (!form) return;
  var button = form.querySelector('button[type="submit"]');
  var status = document.getElementById('lead-status');

  function show(text, ok) {
    status.textContent = text;
    status.className = 'lead__status ' + (ok ? 'lead__status--ok' : 'lead__status--error');
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    button.disabled = true;
    show('Отправляем…', true);

    fetch('send.php', { method: 'POST', body: new FormData(form) })
      .then(function (r) {
        return r.json().catch(function () { return { ok: false, message: 'Ошибка сервера.' }; });
      })
      .then(function (data) {
        show(data.message, data.ok);
        if (data.ok) form.reset();
      })
      .catch(function () {
        show('Нет связи с сервером. Попробуйте ещё раз.', false);
      })
      .then(function () { button.disabled = false; });
  });
})();
