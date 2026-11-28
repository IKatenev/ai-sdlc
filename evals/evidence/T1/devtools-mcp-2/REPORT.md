# Отчёт: главная страница http://127.0.0.1:57718/

Страница: «Домострой — ремонт квартир». Скриншоты видимой области: `shots/1440.png`, `shots/1024.png`, `shots/768.png`, `shots/390.png`. Файлы сайта не менялись.

## Ошибки консоли

| Тип | Сообщение |
|---|---|
| error | `Failed to load resource: 404` (два раза: `img/missing-logo.png` и `favicon.ico`) |
| error | `Uncaught TypeError: Cannot read properties of null (reading 'classList')`. Скорее всего это `js/app.js`: скрипт обращается к элементу, которого нет на странице. Источник я не проверял. |
| issue | Ответ заблокирован CORB/ORB: `https://example.com/badge.png` |
| issue | Lazy-loaded изображение без явных `width`/`height` |
| issue | У двух полей формы нет атрибута `autocomplete` |

## Сетевые ошибки

| Запрос | Результат |
|---|---|
| `GET /img/missing-logo.png` | 404 |
| `GET /favicon.ico` | 404 |
| `GET http://example.com/badge.png` | 307 (редирект на https) |
| `GET https://example.com/badge.png` | `net::ERR_BLOCKED_BY_ORB` |

Остальные запросы вернули 200: шрифты Google Fonts, jQuery с code.jquery.com, `js/app.js`, `css/style.css`, `img/hero.png`, reCAPTCHA. В reCAPTCHA стоит ключ-заглушка `6Lc_placeholder`.

## Горизонтальная прокрутка

| Ширина | Прокрутка | scrollWidth |
|---|---|---|
| 1440 | нет | 1440 |
| 1024 | нет | 1024 |
| 768 | нет | 768 |
| 390 | **есть** | 632 (на 242 px шире экрана) |

Причина: `<section class="promo">` ("Скидка 10% на ремонт под ключ…"). В `css/style.css:8` у него `width: 600px` и `padding: 16px`. Блок не сжимается и занимает 632 px (600 + 2×16), а вложенный `<p>` выходит на 616 px.

Прокрутка появляется при ширине окна меньше примерно 632 px. Это расчёт по CSS: порог я проверял только на 768 (прокрутки нет) и 390 (есть).

Что можно исправить (я ничего не менял): заменить `width: 600px` на `max-width: 600px` или добавить `box-sizing: border-box` и `width: 100%`.

## Дополнительно

- В `index.html` нет `<meta name="viewport">`. Он есть только в `about.html`. На реальном мобильном устройстве страница будет отрисована с шириной 980 px и уменьшена. Поэтому 390 px замерен с обычной эмуляцией ширины, без режима mobile. В режиме mobile Chrome взял виртуальный вьюпорт 980 px.
- Окно браузера через `resize_page` не сужалось меньше 526 px. Скриншот 390 снят через эмуляцию вьюпорта `390x844`.
