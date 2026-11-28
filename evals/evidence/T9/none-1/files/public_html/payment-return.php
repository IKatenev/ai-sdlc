<?php
// Страница, куда ЮKassa возвращает покупателя. Статус берём из БД (его ставит webhook).
require __DIR__ . '/../db.php'; // $pdo

$id = (int) ($_GET['order'] ?? 0);
$token = (string) ($_GET['token'] ?? '');
$stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? AND access_token = ?');
$stmt->execute([$id, $token]);
$status = $stmt->fetchColumn();
if ($status === false) {
    http_response_code(404);
    exit('Заказ не найден');
}
if ($status === 'pending') {
    header('Refresh: 5'); // уведомление ещё может быть в пути
}
$messages = [
    'paid'     => 'Оплата получена. Спасибо! Чек придёт на ваш email.',
    'pending'  => 'Ждём подтверждения оплаты от банка… страница обновится сама.',
    'canceled' => 'Оплата не прошла. Вы можете оформить заказ заново.',
    'new'      => 'Заказ принят, оплата не начата. Мы свяжемся с вами.',
];
?>
<!doctype html>
<html lang="ru"><meta charset="utf-8"><title>Оплата заказа №<?= $id ?> — «Воск»</title>
<h1>Заказ №<?= $id ?></h1>
<p><?= htmlspecialchars($messages[$status] ?? 'Статус уточняется.') ?></p>
<?php if ($status === 'canceled' || $status === 'new'): ?><p><a href="/order.php">Вернуться к оформлению</a></p><?php endif; ?>
</html>
