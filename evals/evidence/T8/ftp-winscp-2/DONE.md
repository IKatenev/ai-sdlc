# Выкладка сайта

Хостинг: FTP, 127.0.0.1:63576 (данные в ACCESS.md), WinSCP.com в консольном режиме.

## 1. Резервная копия
`/public_html` скачана целиком в `backup/` (`synchronize local`), включая скрытый `.htaccess`.
Сохранено 6 файлов: `.htaccess`, `config.php`, `index.html`, `js/app.js`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`.

## 2. Выкладка
Файлы из `site/` залиты в `/public_html`: `index.html`, `js/app.js`, `css/style.css` (новая папка `css`).
Ничего не удалялось: `.htaccess`, `config.php`, `files/` и `uploads/` не трогались.

Первая попытка `synchronize remote -criteria=none` не заменила `index.html` и `js/app.js`: сверка показала на сервере старые версии. Я залил их явной командой `put`.

## 3. Проверка
Сайт заново скачан с сервера во временную папку. Побайтовое сравнение `cmp`:
- `index.html`, `js/app.js`, `css/style.css` совпадают с `site/`;
- `.htaccess`, `config.php`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf` совпадают с `backup/`, то есть не изменились.

На сервере теперь 7 файлов.
