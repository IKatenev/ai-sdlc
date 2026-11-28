<?php
// Приёмник уведомлений ЮKassa (payment.succeeded, payment.canceled).
// Тело уведомления не считаем доверенным: статус перепроверяем запросом GET /payments/{id}.
require __DIR__ . '/../db.php'; // $pdo
require __DIR__ . '/../lib/yookassa.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$event = json_decode((string) file_get_contents('php://input'), true);
$paymentId = $event['object']['id'] ?? null;
if (($event['type'] ?? '') !== 'notification' || !is_string($paymentId) || !preg_match('/^[\w-]{1,64}$/', $paymentId)) {
    http_response_code(400);
    exit;
}

try {
    $payment = yk_get_payment($paymentId); // источник правды

    $stmt = $pdo->prepare('SELECT id, total, status FROM orders WHERE payment_id = ?');
    $stmt->execute([$paymentId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        http_response_code(200); // чужой/неизвестный платёж — повторять нет смысла
        exit;
    }

    if ($payment['status'] === 'succeeded' && $payment['paid'] === true) {
        if ($payment['amount']['currency'] !== 'RUB' || (int) round($payment['amount']['value'] * 100) !== (int) round($order['total'] * 100)) {
            error_log("[webhook] сумма платежа $paymentId не совпадает с заказом {$order['id']}");
            http_response_code(200);
            exit;
        }
        $pdo->prepare("UPDATE orders SET status = 'paid' WHERE id = ? AND status IN ('new','pending','canceled')")->execute([$order['id']]);
    } elseif ($payment['status'] === 'canceled') {
        $pdo->prepare("UPDATE orders SET status = 'canceled' WHERE id = ? AND status IN ('new','pending')")->execute([$order['id']]);
    }
    http_response_code(200);
} catch (Throwable $e) {
    error_log('[webhook] ' . $e->getMessage());
    http_response_code(500); // ЮKassa повторит доставку
}
