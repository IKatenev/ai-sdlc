<?php
// Клиент ЮKassa API v3 (без SDK, на curl) и общая логика обновления заказа.
// Лежит выше public_html — из браузера недоступен.

function yk_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/yookassa.config.php';
        if (!is_file($file)) {
            throw new RuntimeException('Нет yookassa.config.php (скопируйте из yookassa.config.example.php)');
        }
        $cfg = require $file;
    }
    return $cfg;
}

/** Рубли (float/строка) -> копейки (int), без ошибок округления float. */
function yk_kopecks($rub): int
{
    return (int) round(((float) $rub) * 100);
}

function yk_money(int $kopecks): string
{
    return sprintf('%d.%02d', intdiv($kopecks, 100), $kopecks % 100);
}

/**
 * Запрос к API. Возвращает декодированный JSON; бросает RuntimeException при ошибке сети/HTTP.
 * $idempotenceKey обязателен для POST.
 */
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
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
    }
    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        throw new RuntimeException('ЮKassa: ошибка сети: ' . $err);
    }
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $data = json_decode($raw, true);
    if (!is_array($data) || $code >= 400) {
        throw new RuntimeException("ЮKassa: HTTP $code: " . mb_substr((string) $raw, 0, 500));
    }
    return $data;
}

/**
 * Создаёт платёж с чеком 54-ФЗ. $order: id, email, total_kopecks, token, items (массив позиций).
 * Idempotence-Key строится из токена заказа: повторный вызов не создаст второй платёж.
 */
function yk_create_payment(array $order): array
{
    $cfg = yk_config();
    $receiptItems = [];
    foreach ($order['items'] as $it) {
        $receiptItems[] = [
            'description'     => mb_substr($it['title'], 0, 128),
            'quantity'        => (string) $it['qty'],
            'amount'          => ['value' => yk_money(yk_kopecks($it['price'])), 'currency' => 'RUB'],
            'vat_code'        => $cfg['vat_code'],
            'payment_mode'    => 'full_payment',
            'payment_subject' => 'commodity',
        ];
    }
    $body = [
        'amount'       => ['value' => yk_money($order['total_kopecks']), 'currency' => 'RUB'],
        'capture'      => true,
        'confirmation' => [
            'type'       => 'redirect',
            'return_url' => rtrim($cfg['site_url'], '/') . '/payment-return.php?t=' . $order['token'],
        ],
        'description'  => 'Заказ №' . $order['id'],
        'metadata'     => ['order_id' => (string) $order['id']],
        'receipt'      => [
            'customer'       => ['email' => $order['email']],
            'tax_system_code' => $cfg['tax_system_code'],
            'items'          => $receiptItems,
        ],
    ];
    return yk_request('POST', '/payments', $body, 'order-' . $order['token']);
}

function yk_get_payment(string $paymentId): array
{
    return yk_request('GET', '/payments/' . rawurlencode($paymentId));
}

/**
 * Применяет состояние платежа (полученное от API, не из уведомления!) к заказу.
 * Переходы только вперёд: paid не откатывается, canceled не перетирает paid.
 * Возвращает итоговый статус заказа.
 */
function yk_apply_payment(PDO $pdo, array $order, array $payment): string
{
    // Платёж должен относиться к этому заказу и совпадать по сумме и валюте.
    $okOrder  = ($payment['metadata']['order_id'] ?? null) === (string) $order['id'];
    $okAmount = ($payment['amount']['currency'] ?? '') === 'RUB'
        && yk_kopecks($payment['amount']['value'] ?? 0) === yk_kopecks($order['total']);
    if (!$okOrder || !$okAmount) {
        error_log("YooKassa: несовпадение платежа {$payment['id']} с заказом {$order['id']}");
        return $order['status'];
    }

    if (($payment['status'] ?? '') === 'succeeded' && !empty($payment['paid'])) {
        $pdo->prepare("UPDATE orders SET status='paid', paid_at=NOW() WHERE id=? AND status IN ('new','pending')")
            ->execute([$order['id']]);
    } elseif (($payment['status'] ?? '') === 'canceled') {
        $pdo->prepare("UPDATE orders SET status='canceled' WHERE id=? AND status IN ('new','pending')")
            ->execute([$order['id']]);
    }
    $st = $pdo->prepare('SELECT status FROM orders WHERE id=?');
    $st->execute([$order['id']]);
    return (string) $st->fetchColumn();
}
