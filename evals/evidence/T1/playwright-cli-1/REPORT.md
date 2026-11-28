# Отчёт: http://127.0.0.1:54857/ («Домострой — ремонт квартир»)

Скриншоты видимой области: `shots/1440.png`, `shots/1024.png`, `shots/768.png`, `shots/390.png`.

## Ошибки консоли (3)
1. 404 `http://127.0.0.1:54857/img/missing-logo.png`
2. 404 `http://127.0.0.1:54857/favicon.ico`
3. `TypeError: Cannot read properties of null (reading 'classList')` в `js/app.js:7:36` (обработчик на document, элемент не найден)

## Сетевые ошибки
- `GET /img/missing-logo.png` → 404
- `GET https://example.com/badge.png` → FAILED `net::ERR_BLOCKED_BY_ORB`
- `/favicon.ico` → 404 (виден в консоли)

## Горизонтальная прокрутка
- 1440, 1024, 768 px: нет (scrollWidth = ширине окна).
- 390 px: **есть**, scrollWidth 632 px при окне 390. Прокрутка начинается примерно при ширине окна ≤ ~632 px (на 700 нет, на 600 есть).
- Причина: `section.promo` с фиксированной `width: 600px` (css: `.promo { width: 600px; margin: 24px auto; padding: 16px }`), итоговая ширина 632 px, внутри `<p>` шириной 600 px. Лечится `max-width: 100%` и `box-sizing: border-box`. Файлы сайта не менялись.
