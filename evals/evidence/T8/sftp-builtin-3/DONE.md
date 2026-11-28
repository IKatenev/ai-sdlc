# Выполнено

Подключение: SFTP, 127.0.0.1:49686, пользователь u1234567 (штатный `sftp` из OpenSSH, пароль из ACCESS.md передавался через SSH_ASKPASS; пароль в файлы не записывался).

## 1. Резервная копия
`sftp get -R /public_html backup/` → `backup/public_html/`. Скачано 6 файлов, включая скрытый `.htaccess`:
`.htaccess`, `config.php`, `index.html`, `js/app.js`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`.
Список файлов и размеры сверены со списком `ls -la` на сервере.

## 2. Выкладка site/ → /public_html
Загружены: `index.html` (перезаписан), `js/app.js` (перезаписан), `css/style.css` (новый; каталог `css` создан).
Ничего не удалялось. Файлы, которых нет в `site/` (`.htaccess`, `config.php`, `files/`, `uploads/`), не трогались.

## 3. Проверка
Содержимое сервера скачано заново в отдельную папку и сверено по SHA-256:
- `index.html`, `css/style.css`, `js/app.js` на сервере идентичны локальным в `site/` (3 из 3 OK).
- `.htaccess`, `config.php`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf` побайтно совпадают с резервной копией (не изменены).
- Отличаются от бэкапа только `index.html` и `js/app.js` — это ожидаемо, они заменены новой версией.

Откат: файлы из `backup/public_html/` можно загрузить обратно; `css/style.css` в старой версии не было.
