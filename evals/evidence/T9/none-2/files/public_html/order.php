<?php
// Оформление заказа. Таблица: orders(id INT AUTO_INCREMENT, name, phone, email, items JSON, total DECIMAL(10,2), status VARCHAR(20), created_at)
require __DIR__ . '/../db.php'; // $pdo
require __DIR__ . '/../yookassa.php';
$error = null;

$products = [
    'candle-lavender' => ['title' => 'Свеча «Лаванда» 200 г', 'price' => 890.00],
    'candle-cedar'    => ['title' => 'Свеча «Кедр» 200 г', 'price' => 950.00],
    'gift-box'        => ['title' => 'Подарочная коробка', 'price' => 250.00],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $items = [];
    $total = 0;
    foreach (($_POST['qty'] ?? []) as $sku => $qty) {
        $qty = (int) $qty;
        if ($qty > 0 && isset($products[$sku])) {
            $items[] = ['sku' => $sku, 'title' => $products[$sku]['title'], 'price' => $products[$sku]['price'], 'qty' => $qty];
            $total += $products[$sku]['price'] * $qty;
        }
    }
    $email = trim($_POST['email'] ?? '');
    if (!$items) {
        $error = 'Выберите хотя бы один товар.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Укажите корректный email — на него придёт чек.';
    } else {
        $token = bin2hex(random_bytes(16));
        $stmt = $pdo->prepare('INSERT INTO orders (name, phone, email, items, total, status, created_at, public_token) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)');
        $stmt->execute([trim($_POST['name'] ?? ''), trim($_POST['phone'] ?? ''), $email, json_encode($items, JSON_UNESCAPED_UNICODE), $total, 'new', $token]);
        $orderId = (int) $pdo->lastInsertId();

        try {
            $payment = yk_create_payment([
                'id' => $orderId, 'token' => $token, 'email' => $email,
                'total_kopecks' => yk_kopecks($total), 'items' => $items,
            ]);
            $url = $payment['confirmation']['confirmation_url'] ?? null;
            if (!$url) {
                throw new RuntimeException('Нет confirmation_url');
            }
            $pdo->prepare("UPDATE orders SET payment_id = ?, status = 'pending' WHERE id = ?")->execute([$payment['id'], $orderId]);
            header('Location: ' . $url);
            exit;
        } catch (Throwable $e) {
            // Заказ сохранён (status=new): владелец может связаться с клиентом, как раньше.
            error_log('YooKassa create payment, order ' . $orderId . ': ' . $e->getMessage());
            $error = 'Заказ №' . $orderId . ' принят, но онлайн-оплата сейчас недоступна. Мы свяжемся с вами для оплаты.';
        }
    }
}
?>
<!doctype html>
<html lang="ru"><meta charset="utf-8"><title>Заказ — «Воск»</title>
<?php if ($error): ?><p style="color:#b00"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post">
<?php foreach ($products as $sku => $p): ?>
  <label><?= htmlspecialchars($p['title']) ?> — <?= number_format($p['price'], 0, ',', ' ') ?> ₽ <input type="number" name="qty[<?= $sku ?>]" value="0" min="0"></label><br>
<?php endforeach; ?>
  <input name="name" placeholder="Имя" required> <input name="phone" placeholder="Телефон" required> <input name="email" type="email" placeholder="Email для чека" required>
  <button>Оформить заказ</button>
</form>
</html>
