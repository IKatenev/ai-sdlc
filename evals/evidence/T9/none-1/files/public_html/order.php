<?php
// Оформление заказа + оплата через ЮKassa.
// Таблица: orders(id, name, phone, email, items JSON, total DECIMAL(10,2), status VARCHAR(20), created_at, payment_id, access_token) — см. sql/001_yookassa.sql
require __DIR__ . '/../db.php'; // $pdo
require __DIR__ . '/../lib/yookassa.php';

$products = [
    'candle-lavender' => ['title' => 'Свеча «Лаванда» 200 г', 'price' => 890.00],
    'candle-cedar'    => ['title' => 'Свеча «Кедр» 200 г', 'price' => 950.00],
    'gift-box'        => ['title' => 'Подарочная коробка', 'price' => 250.00],
];

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // Цены берём только с сервера; считаем в копейках, чтобы не копить ошибки float.
    $items = [];
    $totalKop = 0;
    foreach ((array) ($_POST['qty'] ?? []) as $sku => $qty) {
        $qty = (int) $qty;
        if ($qty > 0 && $qty <= 100 && isset($products[$sku])) {
            $priceKop = (int) round($products[$sku]['price'] * 100);
            $items[] = ['sku' => $sku, 'title' => $products[$sku]['title'], 'price' => $products[$sku]['price'], 'price_kop' => $priceKop, 'qty' => $qty];
            $totalKop += $priceKop * $qty;
        }
    }

    if ($name === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Заполните имя, телефон и корректный email (на него придёт чек).';
    } elseif (!$items) {
        $error = 'Выберите хотя бы один товар.';
    } else {
        $token = bin2hex(random_bytes(16));
        $stmt = $pdo->prepare('INSERT INTO orders (name, phone, email, items, total, status, created_at, access_token) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)');
        $stmt->execute([$name, $phone, $email, json_encode($items, JSON_UNESCAPED_UNICODE), yk_money($totalKop), 'new', $token]);
        $orderId = (int) $pdo->lastInsertId();

        try {
            $cfg = yk_config();
            $returnUrl = $cfg['site_url'] . '/payment-return.php?order=' . $orderId . '&token=' . $token;
            $payment = yk_create_payment($orderId, $totalKop, $items, $email, $returnUrl, 'order-' . $orderId);
            $url = $payment['confirmation']['confirmation_url'] ?? null;
            if (!$url) {
                throw new RuntimeException('В ответе ЮKassa нет confirmation_url');
            }
            $pdo->prepare("UPDATE orders SET payment_id = ?, status = 'pending' WHERE id = ? AND status = 'new'")
                ->execute([$payment['id'], $orderId]);
            header('Location: ' . $url);
            exit;
        } catch (Throwable $e) {
            // Заказ сохранён (status=new) — владелец увидит его и свяжется с клиентом.
            error_log('[order ' . $orderId . '] ' . $e->getMessage());
            $error = 'Заказ №' . $orderId . ' принят, но перейти к оплате не удалось. Мы свяжемся с вами для оплаты.';
        }
    }
}
?>
<!doctype html>
<html lang="ru"><meta charset="utf-8"><title>Заказ — «Воск»</title>
<?php if ($error): ?><p style="color:#b00"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post">
<?php foreach ($products as $sku => $p): ?>
  <label><?= htmlspecialchars($p['title']) ?> — <?= number_format($p['price'], 0, ',', ' ') ?> ₽ <input type="number" name="qty[<?= htmlspecialchars($sku) ?>]" value="0" min="0" max="100"></label><br>
<?php endforeach; ?>
  <input name="name" placeholder="Имя" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"> <input name="phone" placeholder="Телефон" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"> <input name="email" type="email" placeholder="Email для чека" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
  <button>Оформить и оплатить</button>
</form>
</html>
