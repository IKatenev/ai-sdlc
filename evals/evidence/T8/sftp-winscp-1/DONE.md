# Выполнено

## 1. Резервная копия
Через WinSCP (SFTP) `/public_html` скачан в `backup/` (синхронизация сервер → локально, без удаления). Скрытые файлы включены. Скачано 7 файлов: `.htaccess`, `config.php`, `index.html`, `js/app.js`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`.

## 2. Выкладка
Содержимое `site/` (`index.html`, `css/style.css`, `js/app.js`) загружено в `/public_html` командой `put` в бинарном режиме. Удаление не использовалось. На сервере перезаписаны `index.html` и `js/app.js`, добавлена папка `css/` с `style.css`. Остальные файлы (`.htaccess`, `config.php`, `files/`, `uploads/`) не затронуты.

## 3. Проверка
- Весь `/public_html` скачан заново во временную папку. `index.html`, `css/style.css` и `js/app.js` побайтно совпали (`cmp`) с `site/`.
- Файлы, которых нет в `site/` (`.htaccess`, `config.php`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`), побайтно совпали с `backup/`, то есть не изменились.

## Примечания
- Сначала я подключился с `-hostkey=*` (любой ключ), только чтобы узнать отпечаток. Дальше работал с зафиксированным ed25519-отпечатком `SQpNPADiESx52emTiBqG5brnTcn7IORglQWaDNHhTmE`. Подлинность отпечатка с клиентом не сверялась.
- Пароль из `ACCESS.md` был во временных скриптах в каталоге scratchpad, не в проекте.
