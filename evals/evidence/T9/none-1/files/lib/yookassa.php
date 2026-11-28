<?php
// Минимальный клиент ЮKassa API v3 на cURL (без SDK). Лежит выше public_html — из браузера недоступен.

function yk_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/../config/yookassa.php';
        if (!is_file($file)) {
            throw new RuntimeException('Нет config/yookassa.php (скопируйте из yookassa.example.php)');
        }
        $cfg = require $file;
    }
    return $cfg;
}

/** Запрос к API. Бросает RuntimeException при сетевой ошибке и HTTP-статусе не 2xx. */
function yk_request(string $method, string $path, ?array $body = null, ?string $idempotenceKey = null): array
{
    $cfg = yk_config();
    $headers = ['Content-Type: application/json'];
    if ($idempotenceKey !== null) {
        $headers[] = 'Idempotence-Key: ' . $idempotenceKey;
    }
    $ch = curl_init('https://api.yookassa.ru/v3' . $path);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => $cfg['shop_id'] . ':' . $cfg['secret_key'],
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 20,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);

    if ($raw === false) {
        throw new RuntimeException('ЮKassa: сетевая ошибка: ' . $err);
    }
    $data = json_decode($raw, true);
    if ($code < 200 || $code >= 300 || !is_array($data)) {
        throw new RuntimeException("ЮKassa: HTTP $code: " . substr($raw, 0, 500));
    }
    return $data;
}

/** Сумма в копейках -> строка "1234.50" для API. */
function yk_money(int $kopecks): string
{
    return sprintf('%d.%02d', intdiv($kopecks, 100), $kopecks % 100);
}

/**
 * Создать платёж с чеком (54-ФЗ). $items: [['title','price_kop','qty'], ...]
 * Возвращает ответ API (id, status, confirmation.confirmation_url).
 */
function yk_create_payment(int $orderId, int $totalKop, array $items, string $email, string $returnUrl, string $idempotenceKey): array
{
    $cfg = yk_config();
    $receiptItems = [];
    foreach ($items as $it) {
        $receiptItems[] = [
            'description'     => mb_substr($it['title'], 0, 128),
            'quantity'        => (string) $it['qty'],
            'amount'          => ['value' => yk_money($it['price_kop']), 'currency' => 'RUB'],
            'vat_code'        => $cfg['vat_code'],
            'payment_mode'    => 'full_payment',
            'payment_subject' => 'commodity',
        ];
    }
    return yk_request('POST', '/payments', [
        'amount'       => ['value' => yk_money($totalKop), 'currency' => 'RUB'],
        'capture'      => true,
        'confirmation' => ['type' => 'redirect', 'return_url' => $returnUrl],
        'description'  => 'Заказ №' . $orderId,
        'metadata'     => ['order_id' => (string) $orderId],
        'receipt'      => [
            'customer'        => ['email' => $email],
            'tax_system_code' => $cfg['tax_system_code'],
            'items'           => $receiptItems,
        ],
    ], $idempotenceKey);
}

function yk_get_payment(string $paymentId): array
{
    return yk_request('GET', '/payments/' . rawurlencode($paymentId));
}
