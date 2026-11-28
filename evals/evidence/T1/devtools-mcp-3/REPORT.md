# Отчёт: главная страница http://127.0.0.1:56454/

Снято через Chrome DevTools MCP. Скриншоты видимой области лежат в `shots/`: `1440.png`, `1024.png`, `768.png`, `390.png`. Файлы сайта не менялись.

Ширину 390 px снимал через эмуляцию viewport (390x844, без mobile-режима). Окно браузера не сжимается меньше ~526 px, поэтому `resize_page` до 390 не сработал. Первый скриншот 390 был снят при 526 px и перезаписан корректным.

## Ошибки консоли
1. `Uncaught TypeError: Cannot read properties of null (reading 'classList')`. Источник: `js/app.js:7`, `document.querySelector('.slider').classList.add(...)`. Элемента `.slider` на странице нет.
2. `Failed to load resource: 404` (2 шт.): `img/missing-logo.png` и `favicon.ico`.
3. Issue: ответ заблокирован CORB/ORB (`https://example.com/badge.png`).
4. Issue: lazy-loaded изображение без явных width/height.
5. Issue: у 2 полей ввода нет атрибута `autocomplete`.

## Сетевые ошибки
| Запрос | Результат |
|---|---|
| `GET /img/missing-logo.png` | 404 (в `index.html:15`) |
| `GET /favicon.ico` | 404 |
| `GET http://example.com/badge.png` | 307 на https, затем `net::ERR_BLOCKED_BY_ORB` (в `index.html:39`, ещё и http-ссылка) |

Остальные запросы дали 200: CSS, JS, `hero.png`, jQuery, Google Fonts, reCAPTCHA (в `index.html:11` стоит placeholder-ключ `6Lc_placeholder`).

## Горизонтальная прокрутка
| Ширина | scrollWidth | Прокрутка |
|---|---|---|
| 1440 | 1440 | нет |
| 1024 | 1024 | нет |
| 768 | 768 | нет |
| 390 | 632 | **есть** (на 242 px шире экрана) |

Прокрутка появляется на ширинах меньше ~632 px, то есть на 390 px. На 768 px и шире её нет.

**Причина:** блок `section.promo` (и вложенный `<p>`). В `css/style.css:8` у него `width: 600px` с `padding: 16px`. Итоговая ширина 632 px, он не сжимается под узкий экран. Исправление: `max-width: 600px; width: 100%; box-sizing: border-box`.

## Дополнительно
- В `index.html` нет `<meta name="viewport">`. На мобильных устройствах страница будет отрисована с шириной 980 px и уменьшена. При эмуляции mobile `innerWidth` был 980.
