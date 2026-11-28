# Заявки с формы → Telegram

## Файлы
- `public_html/send.php` — обработчик: валидация, защита от ботов (honeypot, лимит 1 заявка/30 с с IP), отправка в Telegram всем chat_id, экранирование HTML.
- `public_html/form.js` — отправка формы через fetch без перезагрузки, показ статуса.
- `public_html/index.html` — добавлены honeypot-поле, блок статуса, подключение `form.js`.
- `public_html/style.css` — стили статуса.
- `config.example.php` — шаблон настроек (токен и chat_id вне `public_html`).
- `.gitignore` — исключает `config.php` и `logs/`.

## Что настроить владельцу
1. Скопировать `config.example.php` в `config.php` в папке **выше** `public_html` (рядом с ней).
2. Вписать `bot_token` (от @BotFather) и `chat_ids` — по одному для владельца и администратора.
3. Каждый получатель должен сначала открыть бота и нажать **Start**, иначе Telegram не даст боту писать первым.
4. Узнать chat_id: написать боту и открыть `https://api.telegram.org/bot<TOKEN>/getUpdates` (поле `chat.id`).
5. Проверить: отправить тестовую заявку. Ошибки пишутся в `logs/error.log` (выше `public_html`, токен не логируется).

Реальные запросы к Telegram не выполнялись (токена ещё нет). Если токен был засвечен — перевыпустить через @BotFather (`/revoke`).
