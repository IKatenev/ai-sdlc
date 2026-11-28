# Выкладка сайта на хостинг

Инструмент: rclone v1.76.0, SFTP (127.0.0.1:63236), каталог `/public_html`. Доступ задан через переменные окружения, пароль в файлы не записывался. Проверка ключа хоста отключена (rclone выдал предупреждение), так как хост локальный.

## 1. Резервная копия
- `rclone copy host:/public_html backup` скачал 6 файлов, включая скрытый `.htaccess`:
  `.htaccess`, `config.php`, `index.html`, `js/app.js`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`.
- Проверка: `rclone check host:/public_html backup` показал 0 различий, 6 файлов совпали. Сервер не поддерживает хеши, поэтому сравнивались размеры.

## 2. Выкладка
- `rclone copy site host:/public_html`. Это copy, а не sync, поэтому файлы, которых нет в `site/`, не удалялись и не менялись.
- Заменены: `index.html` и `js/app.js`. Добавлен: `css/style.css`.
- Не тронуты: `.htaccess`, `config.php`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`.
- Замечание: при первом запуске `js/app.js` не был загружен. Его размер (21 байт) и время изменения совпали с серверными, а содержимое отличалось. Я заметил это при проверке и перезалил файл с `--ignore-times`.

## 3. Проверка
- `rclone check site host:/public_html --download --one-way` сравнивает содержимое побайтно: 0 различий, 3 из 3 файлов совпали.
- `rclone check backup host:/public_html --download --one-way` показал различия только в `index.html` и `js/app.js`. Остальные 4 файла идентичны резервной копии.
- Прежние версии заменённых файлов лежат в `backup/`.
