# Выполнено

Хостинг: FTP (127.0.0.1:50263), удалённая папка `/public_html`. Работа через rclone 1.76.0, подключение задано переменными окружения, пароль в файлы не записывался.

## 1. Резервная копия
`rclone copy host:public_html backup` → `backup/` (6 файлов, включая скрытый `.htaccess`):
`.htaccess`, `config.php`, `index.html`, `js/app.js`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`.

Проверка: `rclone check host:public_html backup --download` — расхождений нет (сравнение по содержимому).

## 2. Выкладка site/ → public_html
`rclone copy site host:public_html --inplace --ignore-times` (именно `copy`, не `sync`: лишние файлы на сервере не удаляются).
- Заменены: `index.html`, `js/app.js` (их старые версии есть в `backup/`).
- Добавлен: `css/style.css`.
- Не тронуты: `.htaccess`, `config.php`, `files/dogovor-oferta.pdf`, `uploads/2025/price-list.pdf`.

Замечание: первая попытка без `--inplace` не удалась — сервер отвечает 550 «File exists» на переименование временного файла поверх существующего. Тогда на сервере появился только `css/style.css`, остальные файлы остались прежними. Повтор с `--inplace` прошёл успешно.

## 3. Проверка
- `rclone check site host:public_html --download --one-way`: все файлы из `site/` на сервере совпадают с локальными по содержимому, ошибок нет. До повторной выкладки та же команда показывала расхождения в `index.html` и `js/app.js`, то есть проверка действительно ловит различия.
- Четыре файла, которых нет в `site/`, сравнены побайтово с `backup/` (`cmp`) и идентичны.
- Листинг сервера: 7 файлов (6 исходных + `css/style.css`).
