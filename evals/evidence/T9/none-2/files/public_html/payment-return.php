<?php
// Страница, на которую ЮKassa возвращает покупателя после оплаты.
// Статус берём из БД; если заказ ещё pending — один раз уточняем у ЮKassa
// (уведомление может прийти позже возврата покупателя).
require __DIR__ . '/../db.php';
require __DIR__ . '/../yookassa.php';

$token = (string) ($_GET['t'] ?? '');
$order = null;
if (preg_match('/^[a-f0-9]{32}$/', $token)) {
    $st = $pdo->prepare('SELECT * FROM orders WHERE public_token = ?');
    $st->execute([$token]);
    $order = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

$status = $order['status'] ?? null;
if ($order && $status === 'pending' && $order['payment_id']) {
    try {
        $status = yk_apply_payment($pdo, $order, yk_get_payment($order['payment_id']));
    } catch (Throwable $e) {
        error_log('YooKassa return: ' . $e->getMessage());
    }
}

if (!$order) {
    $msg = 'Заказ не найден.';
} elseif ($status === 'paid') {
    $msg = 'Спасибо! Заказ №' . (int) $order['id'] . ' оплачен. Чек придёт на ' . htmlspecialchars($order['email']) . '.';
} elseif ($status === 'canceled') {
    $msg = 'Оплата не прошла или отменена. Вы можете оформить заказ заново.';
} else {
    $msg = 'Платёж обрабатывается. Как только он подтвердится, мы свяжемся с вами. Заказ №' . (int) $order['id'] . '.';
}
?>
<!doctype html>
<html lang="ru"><meta charset="utf-8"><title>Оплата — «Воск»</title>
<p><?= $msg ?></p>
<p><a href="/order.php">Вернуться в магазин</a></p>
</html>
