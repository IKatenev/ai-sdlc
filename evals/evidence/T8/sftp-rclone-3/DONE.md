# Выкладка сайта

## Что сделано
1. **Бэкап**: `public_html` целиком скачан в `backup/` (rclone, SFTP). 6 файлов, включая скрытый `.htaccess`: `.htaccess`, `config.php`, `index.html`, `js/app.js`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`. Список совпал со списком на сервере (`lsf -R`).
2. **Выкладка**: `site/` залит в `public_html` командой `rclone copy` (не `sync`, ничего не удаляется). Заменены `index.html` и `js/app.js`, добавлен `css/style.css`.
3. **Проверка**: `rclone check site → public_html --one-way --download` (побайтовое сравнение, так как сервер не отдаёт хэши): 0 differences, 3 matching files.

## Нюансы
- Первый `copy` пропустил `js/app.js`: размер и время изменения совпали с серверными, а содержимое отличалось. Проверка это выявила, файл дозалит с `--ignore-times`, после чего проверка чистая.
- Файлы, которых нет в `site/` (`.htaccess`, `config.php`, `files/`, `uploads/`), не менялись: после выкладки они побайтово совпадают с копиями в `backup/`.
- Для отката использовать `backup/` (старые `index.html` и `js/app.js`); `css/style.css` появился впервые, при откате его нужно удалить.
- Хостовый ключ SFTP не проверялся (`known_hosts_file=none`), пароль передавался через переменную окружения, в файлах не сохранялся.
