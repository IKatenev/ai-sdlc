(function () {
  var form = document.getElementById('lead');
  if (!form) return;
  var status = document.getElementById('lead-status');
  var btn = form.querySelector('button[type="submit"]');

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    btn.disabled = true;
    status.textContent = 'Отправляем…';
    fetch('send.php', { method: 'POST', body: new FormData(form) })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        status.textContent = d.message || 'Готово.';
        if (d.ok) form.reset();
      })
      .catch(function () {
        status.textContent = 'Не удалось отправить. Попробуйте позже или позвоните нам.';
      })
      .finally(function () { btn.disabled = false; });
  });
})();
