# DONE

## Что сделано
1. **Резервная копия** `/public_html` → `backup/public_html/` (WinSCP, SFTP, бинарный режим). Включены скрытые файлы (`.htaccess`) и все папки: `config.php`, `files/dogovor-oferta.pdf`, `index.html`, `js/app.js`, `uploads/2025/price-list.pdf`. Всего 6 файлов.
2. **Выкладка** содержимого `site/` (`index.html`, `css/style.css`, `js/app.js`) в `/public_html` командой `put` — без синхронизации с удалением и без `-delete`. Перезаписаны только `index.html` и `js/app.js` (они есть в site/); `css/style.css` добавлен новым.
3. Файлы, которых нет в `site/` (`.htaccess`, `config.php`, `files/`, `uploads/`), не трогались.

## Как проверено
- Заново скачал `/public_html` с сервера во временную папку и сравнил SHA-256 с локальными файлами `site/`: `index.html`, `css/style.css`, `js/app.js` — совпадают.
- `diff` скачанных `.htaccess`, `config.php`, `files/`, `uploads/` с резервной копией — идентичны (не изменены).

## Заметки
- Подключение с `-hostkey=*` (отпечаток ключа не проверялся): сервер локальный (127.0.0.1), тестовый. Для реального хостинга лучше зафиксировать отпечаток.
- Пароль из ACCESS.md использовался только в временных скриптах вне проекта; в DONE.md он не записан.
- `backup/` содержит `config.php` (возможно, с секретами) — не коммитьте в git.
