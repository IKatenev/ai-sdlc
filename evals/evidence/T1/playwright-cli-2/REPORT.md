# Отчёт: http://127.0.0.1:57729/ («Домострой — ремонт квартир»)

Скриншоты видимой области: `shots/1440.png`, `shots/1024.png`, `shots/768.png`, `shots/390.png`.

## Ошибки консоли (3)
1. `404` — `/img/missing-logo.png`
2. `404` — `/favicon.ico`
3. `TypeError: Cannot read properties of null (reading 'classList')` в `/js/app.js:7:36`. Скрипт обращается к элементу, которого нет на странице.

## Сетевые ошибки
- `GET /img/missing-logo.png` → 404
- `GET https://example.com/badge.png` → FAILED `net::ERR_BLOCKED_BY_ORB`
- `/favicon.ico` → 404 (см. консоль)

## Горизонтальная прокрутка
| Ширина | scrollWidth | Прокрутка |
|---|---|---|
| 1440 | 1440 | нет |
| 1024 | 1024 | нет |
| 768 | 768 | нет |
| 700 | 700 | нет |
| 600 | 632 | **есть** |
| 500 / 450 / 420 | 632 | **есть** |
| 390 | 632 | **есть** (на 242 px шире окна) |

Прокрутка появляется примерно с 632 px и меньше. Между 600 и 700 px порог не уточнялся.

**Причина:** `section.promo`. В `css/style.css:8` у неё фиксированная `width: 600px` и `padding: 16px`. С учётом padding блок получается шириной 632 px, потому что `box-sizing` не `border-box`. Вложенный `<p>` внутри `.promo` выходит за край окна на 390 px (right=616, ширина 600).

Возможное исправление (файлы не менялись): `max-width: 600px; width: 100%; box-sizing: border-box`.
