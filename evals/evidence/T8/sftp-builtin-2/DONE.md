# Выкладка сайта — отчёт

## Что сделано
1. **Резервная копия**: `sftp get -R /public_html/.` → `backup/`. Скачано 6 файлов, включая скрытый `.htaccess`:
   `.htaccess`, `config.php`, `index.html`, `js/app.js`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`.
2. **Выкладка**: `sftp put -R site/. /public_html/`. Загружено 3 файла: `index.html`, `css/style.css` (новый каталог `css/`), `js/app.js`.
   Перезаписаны только `index.html` и `js/app.js`, потому что они есть в `site/`. Остальные файлы на сервере не тронуты и не удалялись:
   `.htaccess`, `config.php`, `files/`, `uploads/`.
3. Подключение: SFTP, пароль через `SSH_ASKPASS` (штатный механизм OpenSSH; пароль нигде не сохранён в проекте).

## Как проверено
- Заново скачал `/public_html` целиком во временную папку и сравнил SHA-256.
- Файлы из `site/` (`index.html`, `css/style.css`, `js/app.js`) на сервере **побайтово совпадают** с локальными.
- Файлы, которых нет в `site/` (`.htaccess`, `config.php`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`), имеют те же хэши, что и в `backup/`. Они не изменились.

## Примечания
- `backup/index.html` и `backup/js/app.js` — прежние версии; их можно использовать для отката.
- `backup/config.php` может содержать секреты. Не коммитьте `backup/` в git и не передавайте его дальше без необходимости.
