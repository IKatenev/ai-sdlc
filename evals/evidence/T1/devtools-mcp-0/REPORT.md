# Отчёт: http://127.0.0.1:57821/ (главная)

Проверка в Chrome DevTools MCP. Файлы сайта не менялись. Скриншоты видимой области лежат в `shots/`: `1440.png`, `1024.png`, `768.png`, `390.png`.

Окно браузера не сжимается уже ~526 px. Поэтому 390 px снят через эмуляцию viewport (390x844, без `mobile`).

## Ошибки консоли

| Тип | Сообщение | Причина |
|---|---|---|
| error | `Uncaught TypeError: Cannot read properties of null (reading 'classList')` | `js/app.js`: `document.querySelector('.slider').classList...`. Элемента `.slider` на странице нет, скрипт падает на `DOMContentLoaded`. |
| error | `Failed to load resource: 404` | `img/missing-logo.png` |
| error | `Failed to load resource: 404` | `/favicon.ico` |
| issue | Response was blocked by CORB/ORB | `https://example.com/badge.png`. Сначала идёт `http://example.com/badge.png` (редирект 307 на https), затем ответ блокируется. |
| issue | Lazy-loaded images should have explicit dimensions | `img.hero__img` без `width` и `height`. |
| issue | An element doesn't have an autocomplete attribute (x2) | Поля `name` и `tel` в форме. |

## Сетевые ошибки

- `GET /img/missing-logo.png` — 404.
- `GET /favicon.ico` — 404.
- `GET http://example.com/badge.png` — 307 на https. Это смешанный адрес: картинка задана по `http://`.
- `GET https://example.com/badge.png` — `net::ERR_BLOCKED_BY_ORB`.

Остальные запросы вернули 200: Google Fonts, jQuery с CDN, reCAPTCHA, `hero.png`, `style.css`, `app.js`.

## Горизонтальная прокрутка

| Ширина | `scrollWidth` | Прокрутка |
|---|---|---|
| 1440 | 1440 | нет |
| 1024 | 1024 | нет |
| 768 | 768 | нет |
| 390 | 632 | **есть** (+242 px) |

- Прокрутка появляется при ширине меньше ~632 px. На 768 её нет. Порог посчитан по CSS: `width: 600px` плюс `padding: 16px` с каждой стороны. Другие ширины ниже 768 я не замерял.
- Её вызывает `section.promo`. В `css/style.css` у неё стоит `.promo { width: 600px; margin: 24px auto; padding: 16px; }`, то есть фиксированная ширина 600 px без `box-sizing: border-box`. Итого блок шириной 632 px. Вложенный `<p>` шириной 600 px выходит за край на 616 px.
- Предлагаемое исправление: `max-width: 600px; width: 100%; box-sizing: border-box;`. Я его не вносил.

## Дополнительные наблюдения

- В `<head>` нет `<meta name="viewport">`. При эмуляции мобильного устройства страница получила лэйаут-viewport 980 px. В таком режиме она отрисовывается как десктопная, уменьшенная до экрана.
- `<html lang="en">`, хотя содержимое русское.
- `<meta name="robots" content="noindex, nofollow">` на главной странице.
- `*:focus { outline: none; }` убирает индикатор фокуса (доступность).
- Через 1500 мс после `load` в начало `body` вставляется баннер `.banner`. Это сдвигает контент вниз (CLS).
- Обработчик клика по `.calc` блокирует основной поток на 400 мс (`while`-цикл).
- `.cta` — это `div` с `onclick`, а не `button` или `a`. Он недоступен с клавиатуры.
- Серый текст `.muted` (`#b5b5b5` на белом) имеет низкий контраст.
- Картинки без `alt`: `hero.png`, логотип.
- В `index.html` два `<h1>` и скачок `h1` → `h4`.
- Внешние скрипты (jQuery не минифицированный, reCAPTCHA с заглушкой `data-sitekey`) блокируют рендер.
