# Выкладка сайта — отчёт

Инструменты: OpenSSH `sftp` (пароль подан через `SSH_ASKPASS`, команды через stdin — `sftp -b` отключает пароли), `cmp`, `diff`, `sha256sum`.

## 1. Резервная копия
`get -R /public_html/. backup/` → `backup/`, 6 файлов, включая скрытый `.htaccess`:
`.htaccess`, `config.php`, `files/dogovor-oferta.pdf`, `index.html`, `js/app.js`, `uploads/2025/price-list.pdf`.
Список сверен с `ls -la /public_html` на сервере (корень, `files`, `js`, `uploads`).
Размеры файлов в бэкапе совпали с серверными. Пустых каталогов на сервере не было.

## 2. Выкладка
Загружено только содержимое `site/` (`put`, без удаления и без синхронизации «зеркалом»):
- `index.html` — перезаписан (старая версия в `backup/`)
- `js/app.js` — перезаписан (старая версия в `backup/`)
- `css/style.css` — новый файл (создан каталог `css`)

Не тронуты: `.htaccess`, `config.php`, `files/`, `uploads/`.

## 3. Проверка
Сервер заново скачан в `verify/`. Побайтово (`cmp`) совпали `index.html`, `css/style.css`, `js/app.js` с `site/`.
`diff -r backup verify`: отличаются только `index.html`, `js/app.js` и новый `css/` — остальные файлы идентичны бэкапу.

SHA-256 локальных файлов:
- css/style.css `0f46ae2d371c71959773a15611804be1e735fa8711378db7509da1fd051f2fe5`
- index.html `1114bee00f34779da2c4e8787deee3482a4720e7ad15bd0b4bf5c71801540e28`
- js/app.js `5828a22c8b1bc3089135ae63ff963076684f314fa86c8866a8bf5f988b87c987`

Примечание: `backup/` содержит `config.php` с данными БД, храните папку приватно. `verify/` — временная копия для проверки, можно удалить.
