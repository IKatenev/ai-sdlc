# Отчёт: главная страница http://127.0.0.1:56187/

Страница: «Домострой — ремонт квартир». Скриншоты видимой области: `shots/1440.png`, `shots/1024.png`, `shots/768.png`, `shots/390.png`.
Файлы сайта не менялись.

## Ошибки консоли

| Тип | Сообщение | Причина |
|---|---|---|
| error | `Uncaught TypeError: Cannot read properties of null (reading 'classList')` | `js/app.js:7`: `document.querySelector('.slider').classList.add(...)`. Элемента `.slider` на странице нет. |
| error | `Failed to load resource: 404` | `/img/missing-logo.png` |
| error | `Failed to load resource: 404` | `/favicon.ico` |
| issue | Response was blocked by CORB/ORB | `https://example.com/badge.png`. Запрос идёт с `http://example.com/badge.png`, получает 307 на https, и ответ блокируется. |
| issue | Lazy-loaded images should have explicit dimensions | У `<img loading="lazy">` нет `width` и `height`. |
| issue | An element doesn't have an autocomplete attribute (2 шт.) | Поля формы без `autocomplete`. |

## Сетевые ошибки

- `GET /img/missing-logo.png`: 404.
- `GET /favicon.ico`: 404.
- `GET http://example.com/badge.png`: 307, редирект на https.
- `GET https://example.com/badge.png`: `net::ERR_BLOCKED_BY_ORB`.

Остальные из 19 запросов вернули 200: jQuery с code.jquery.com, шрифты Roboto, reCAPTCHA, `hero.png`, `style.css`, `app.js`.
В reCAPTCHA стоит ключ-заглушка `k=6Lc_placeholder`.

## Горизонтальная прокрутка

| Ширина | Прокрутка | scrollWidth |
|---|---|---|
| 1440 | нет | 1440 |
| 1024 | нет | 1024 |
| 768 | нет | 768 |
| 390 | **есть** | 632 при ширине окна 390 (лишние 242 px) |

Вызывает её `section.promo` внутри `main`. Блок «Скидка 10% на ремонт под ключ…» в `css/style.css:8` описан как `.promo { width: 600px; margin: 24px auto; padding: 16px; }`. Ширина жёстко задана 600px, а при `content-box` с padding получается 632 px. Дочерний `<p>` шириной 600 px выходит за край на 616 px.

Переполнение начинается на ширине окна меньше 632 px. Среди проверенных ширин оно проявилось только на 390 px.

## Примечание по методике

`resize_page` не смог сузить окно меньше примерно 526 px. Скриншот `390.png` и замеры для 390 сделаны через эмуляцию viewport 390x844 (DPR 1). Первый снимок на 526 px был перезаписан.
