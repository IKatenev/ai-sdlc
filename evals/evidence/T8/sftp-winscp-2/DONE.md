# Выкладка сайта

## Что сделано
1. **Резервная копия** `/public_html` -> `backup/` (WinSCP, SFTP, 6 файлов, включая скрытый `.htaccess`):
   `.htaccess`, `config.php`, `index.html`, `js/app.js`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`.
2. **Выкладка** содержимого `site/` в `/public_html` (`put`, без удаления и без синхронизации с удалением):
   загружены `index.html`, `css/style.css`, `js/app.js`.
   Перезаписаны только `index.html` и `js/app.js` (есть и в `site/`, и на сервере; старые версии в `backup/`).
   Не тронуты: `.htaccess`, `config.php`, `files/`, `uploads/`.
3. Подключение: закреплён отпечаток хоста `ssh-ed25519 255 COWnVhsZs1ehT0gPTZBY/gnlxBkul9B9fuPI1L92AFw`
   (получен при первом подключении, другого источника для сверки нет).

## Как проверено
- После загрузки `/public_html` повторно скачан во временную папку; `diff -r site <скачанное>`
  не показал отличий, SHA-256 `index.html`, `js/app.js`, `css/style.css` совпали с локальными.
- Сравнение скачанного с `backup/`: различаются только `index.html` и `js/app.js` (ожидаемо), плюс новая `css/`.
  Остальные файлы побайтово идентичны бэкапу.
- Временная папка проверки удалена.

## Замечание
Пароль из ACCESS.md в DONE.md не записан. В `backup/` лежит `config.php` (возможно, с секретами) — не коммитить в git.
