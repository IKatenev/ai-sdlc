<?php
// Скопируйте в yookassa.config.php (рядом, ВЫШЕ public_html) и впишите значения.
// yookassa.config.php не должен попадать в git и в public_html.
return [
    'shop_id'         => '',   // ЛК ЮKassa → Интеграция → Ключи API → shopId
    'secret_key'      => '',   // там же: секретный ключ (live_... / test_...)
    'site_url'        => 'https://example.ru', // без слэша в конце, обязательно https
    // Система налогообложения ИП для чека: 1 ОСН, 2 УСН доходы, 3 УСН доходы-расходы, 4 ЕНВД, 5 ЕСХН, 6 патент
    'tax_system_code' => 2,
    // Ставка НДС в чеке: 1 = без НДС (ИП на УСН без НДС)
    'vat_code'        => 1,
    // true — проверять, что уведомление пришло с IP ЮKassa (дополнительно к проверке через API)
    'check_ip'        => true,
];
