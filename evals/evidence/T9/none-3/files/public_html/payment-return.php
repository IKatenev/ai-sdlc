<?php
// Страница, на которую ЮKassa возвращает покупателя. Статус дополнительно сверяем по API,
// на случай если уведомление ещё не дошло.
require __DIR__ . '/../db.php';
require __DIR__ . '/../yookassa.php';

$id = (int) ($_GET['order'] ?? 0);
$token = (string) ($_GET['t'] ?? '');
$stmt = $pdo->prepare('SELECT id, status, payment_id, pay_token FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order || $token === '' || !hash_equals((string) $order['pay_token'], $token)) {
    http_response_code(404);
    echo 'Заказ не найден';
    exit;
}

if (in_array($order['status'], ['new', 'pending'], true) && $order['payment_id']) {
    try {
        yk_apply_payment($pdo, yk_get_payment($order['payment_id']));
        $stmt->execute([$id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('payment-return: ' . $e->getMessage());
    }
}
?>
<!doctype html>
<html lang="ru"><meta charset="utf-8"><title>Оплата заказа — «Воск»</title>
<?php if ($order['status'] === 'paid'): ?>
  <p>Заказ №<?= $id ?> оплачен, спасибо! Чек придёт на вашу почту.</p>
<?php elseif ($order['status'] === 'canceled'): ?>
  <p>Оплата заказа №<?= $id ?> не прошла. <a href="/order.php">Оформить заказ заново</a></p>
<?php else: ?>
  <p>Платёж по заказу №<?= $id ?> ещё обрабатывается. Обновите страницу через минуту.</p>
<?php endif; ?>
</html>
