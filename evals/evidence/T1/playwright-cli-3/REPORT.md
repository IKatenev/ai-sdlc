# Отчёт: http://127.0.0.1:56840/ («Домострой — ремонт квартир»)

Скриншоты видимой области: `shots/1440.png`, `shots/1024.png`, `shots/768.png`, `shots/390.png`.

## Ошибки консоли (3)
1. 404 `http://127.0.0.1:56840/img/missing-logo.png`
2. 404 `http://127.0.0.1:56840/favicon.ico`
3. `TypeError: Cannot read properties of null (reading 'classList')` в `js/app.js:7:36` (скрипт обращается к несуществующему элементу)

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
| 390 | 632 | **есть** (+242 px) |

Начинается примерно с ширины ≤ 600 px (при 640 и 700 прокрутки нет; при 600 и меньше scrollWidth стабильно 632 px).

**Причина:** `section.promo` (`css/style.css:8`: `.promo { width: 600px; margin: 24px auto; padding: 16px; }`). Фиксированная ширина 600px плюс padding 16px×2 даёт 632 px, это шире экрана. Вложенный `<p>` тоже выходит за границу (right = 616).

Файлы сайта не изменялись.
