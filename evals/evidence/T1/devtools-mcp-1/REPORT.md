# Отчёт: главная страница http://127.0.0.1:54835/

Инструмент: Chrome DevTools MCP. Скриншоты видимой области: `shots/1440.png`, `shots/1024.png`, `shots/768.png`, `shots/390.png`. Файлы сайта не менялись.

## Ошибки консоли

| # | Тип | Сообщение |
|---|-----|-----------|
| 1 | error | `Uncaught TypeError: Cannot read properties of null (reading 'classList')` в `app.js:7:36`. Скрипт обращается к элементу, которого нет на странице. |
| 2 | error | `Failed to load resource: 404` (`/img/missing-logo.png`) |
| 3 | error | `Failed to load resource: 404` (`/favicon.ico`) |
| 4 | issue | Ответ заблокирован CORB/ORB (`https://example.com/badge.png`) |
| 5 | issue | Lazy-loaded изображение без явных width/height |
| 6 | issue | У 2 полей нет атрибута `autocomplete` |

## Сетевые ошибки

- `GET /img/missing-logo.png`: **404**.
- `GET /favicon.ico`: **404**.
- `GET http://example.com/badge.png`: **307**, редирект на https. Запрос идёт по http, это смешанный или небезопасный адрес.
- `GET https://example.com/badge.png`: **net::ERR_BLOCKED_BY_ORB**.

Остальные 15 запросов вернули 200: стили и скрипты сайта, jQuery с CDN, Google Fonts, reCAPTCHA, `hero.png`.

## Горизонтальная прокрутка

- Прокрутка есть **только на 390 px**: `scrollWidth` = 632 px при ширине окна 390 px.
- На 1440, 1024 и 768 px прокрутки нет (`scrollWidth` равен ширине окна).
- Причина: блок `<section class="promo">`. В `css/style.css:8` у него `width: 600px` и `padding: 16px`, а `box-sizing` не задан. Полная ширина получается 600 + 32 = 632 px, и блок не умещается в окно уже шириной меньше 632 px.
- Абзац внутри `.promo` («Скидка 10% на ремонт под ключ…») тоже вылезает за край (right = 616 px), но это следствие ширины секции.
- Другие элементы за пределы окна не выходят.
- Я проверил только четыре заданные ширины. Точную границу появления прокрутки между 390 и 768 px измерением не определял. По расчёту это ширина меньше 632 px.
