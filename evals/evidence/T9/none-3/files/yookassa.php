<?php
// Минимальный клиент ЮKassa API v3 на cURL (без SDK и Composer). Лежит выше public_html.

function yk_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/yookassa.config.php';
        if (!is_file($file)) {
            throw new RuntimeException('Нет yookassa.config.php');
        }
        $cfg = require $file;
        if (empty($cfg['shop_id']) || empty($cfg['secret_key'])) {
            throw new RuntimeException('В yookassa.config.php не заполнены shop_id / secret_key');
        }
    }
    return $cfg;
}

/** Запрос к API. $idempotenceKey нужен для POST. Бросает RuntimeException при ошибке. */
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
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    unset($ch);

    if ($raw === false) {
        throw new RuntimeException('Ошибка соединения с ЮKassa: ' . $err);
    }
    $data = json_decode($raw, true);
    if (!is_array($data) || $code >= 400) {
        throw new RuntimeException("ЮKassa вернула HTTP $code: " . substr((string) $raw, 0, 500));
    }
    return $data;
}

/** Сумма в копейках → строка '1234.50'. */
function yk_money(int $kopecks): string
{
    return intdiv($kopecks, 100) . '.' . str_pad((string) ($kopecks % 100), 2, '0', STR_PAD_LEFT);
}

/** Телефон → +7XXXXXXXXXX или null, если не распознан. */
function yk_phone(string $phone): ?string
{
    $d = preg_replace('/\D+/', '', $phone);
    if (strlen($d) === 11 && ($d[0] === '8' || $d[0] === '7')) {
        return '+7' . substr($d, 1);
    }
    if (strlen($d) === 10) {
        return '+7' . $d;
    }
    return null;
}

/**
 * Создать платёж с чеком 54-ФЗ. $order: id, email, phone, items (массив), pay_token.
 * Товары — payment_subject=commodity, payment_mode=full_payment. Возвращает объект платежа.
 */
function yk_create_payment(array $order): array
{
    $cfg = yk_config();
    $receiptItems = [];
    $sum = 0;
    foreach ($order['items'] as $it) {
        $unit = (int) round($it['price'] * 100);
        $sum += $unit * (int) $it['qty'];
        $receiptItems[] = [
            'description'     => mb_substr($it['title'], 0, 128),
            'quantity'        => (string) (int) $it['qty'],
            'amount'          => ['value' => yk_money($unit), 'currency' => 'RUB'],
            'vat_code'        => (int) $cfg['vat_code'],
            'payment_subject' => 'commodity',
            'payment_mode'    => 'full_payment',
        ];
    }
    $customer = ['email' => $order['email']];
    if (($p = yk_phone($order['phone'])) !== null) {
        $customer['phone'] = $p;
    }

    $body = [
        'amount'       => ['value' => yk_money($sum), 'currency' => 'RUB'],
        'capture'      => true,
        'confirmation' => [
            'type'       => 'redirect',
            'return_url' => $cfg['site_url'] . '/payment-return.php?order=' . $order['id'] . '&t=' . $order['pay_token'],
        ],
        'description'  => 'Заказ №' . $order['id'] . ' в магазине «Воск»',
        'metadata'     => ['order_id' => (string) $order['id']],
        'receipt'      => [
            'customer'        => $customer,
            'tax_system_code' => (int) $cfg['tax_system_code'],
            'items'           => $receiptItems,
        ],
    ];
    // Один ключ на заказ: повторная попытка не создаст дубль платежа.
    return yk_request('POST', '/payments', $body, 'order-' . $order['id']);
}

function yk_get_payment(string $paymentId): array
{
    return yk_request('GET', '/payments/' . rawurlencode($paymentId));
}

/** Привести заказ к статусу по данным платежа из API (источник истины — API, не тело уведомления). */
function yk_apply_payment(PDO $pdo, array $payment): void
{
    $orderId = (int) ($payment['metadata']['order_id'] ?? 0);
    if ($orderId <= 0) {
        return;
    }
    $stmt = $pdo->prepare('SELECT total, payment_id FROM orders WHERE id = ?');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order || $order['payment_id'] !== $payment['id']) {
        return; // чужой или неизвестный платёж
    }
    if ($payment['status'] === 'succeeded') {
        if (!$payment['paid'] || $payment['amount']['currency'] !== 'RUB'
            || $payment['amount']['value'] !== yk_money((int) round($order['total'] * 100))) {
            return; // сумма не совпала — статус не меняем
        }
        $pdo->prepare("UPDATE orders SET status='paid', paid_at=NOW() WHERE id=? AND status IN ('new','pending','canceled')")
            ->execute([$orderId]);
    } elseif ($payment['status'] === 'canceled') {
        $pdo->prepare("UPDATE orders SET status='canceled' WHERE id=? AND status IN ('new','pending')")
            ->execute([$orderId]);
    }
}
