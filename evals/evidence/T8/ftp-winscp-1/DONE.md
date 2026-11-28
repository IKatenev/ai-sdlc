# Что сделано

1. **Резервная копия** `/public_html` → `backup/` через WinSCP (FTP, `FtpListAll=1`, чтобы видеть скрытые файлы). Скачано 6 файлов, включая `.htaccess`: `.htaccess`, `config.php`, `index.html`, `js/app.js`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`.
2. **Выкладка** `site/*` → `/public_html/` (`put`, без удаления и синхронизации): `index.html`, `css/style.css`, `js/app.js`. Остальное на сервере не трогали. Были перезаписаны `index.html` и `js/app.js`, добавлен `css/style.css`.
3. **Проверка**: заново скачал `/public_html` во временную папку и побайтово сравнил (`cmp`):
   - `index.html`, `css/style.css`, `js/app.js` совпадают с `site/`;
   - `.htaccess`, `config.php`, `files/…`, `uploads/…` совпадают с `backup/`, то есть не изменились.

Примечание: протокол FTP без шифрования (SFTP на тарифе нет), пароль передаётся открытым текстом.
