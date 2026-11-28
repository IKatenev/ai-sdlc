<?php
// HTTP-уведомления ЮKassa. URL указывается в личном кабинете.
// Тело уведомления НЕ считается доверенным: статус перепроверяется запросом GET /payments/{id}.
require __DIR__ . '/../db.php';
require __DIR__ . '/../yookassa.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$event = json_decode((string) file_get_contents('php://input'), true);
$paymentId = is_array($event) ? ($event['object']['id'] ?? null) : null;
if (!is_array($event) || ($event['type'] ?? '') !== 'notification' || !is_string($paymentId)
    || !preg_match('/^[A-Za-z0-9-]{1,64}$/', $paymentId)) {
    http_response_code(400);
    exit;
}

// Нас интересуют только платежи; прочие события (refund.* и т. п.) подтверждаем без действий.
if (!in_array($event['event'] ?? '', ['payment.succeeded', 'payment.canceled', 'payment.waiting_for_capture'], true)) {
    http_response_code(200);
    exit;
}

try {
    $st = $pdo->prepare('SELECT * FROM orders WHERE payment_id = ?');
    $st->execute([$paymentId]);
    $order = $st->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        // Неизвестный платёж — отвечаем 200, чтобы ЮKassa не повторяла.
        http_response_code(200);
        exit;
    }
    $payment = yk_get_payment($paymentId); // источник правды
    yk_apply_payment($pdo, $order, $payment);
    http_response_code(200);
} catch (Throwable $e) {
    error_log('YooKassa webhook: ' . $e->getMessage());
    http_response_code(500); // ЮKassa повторит доставку
}
