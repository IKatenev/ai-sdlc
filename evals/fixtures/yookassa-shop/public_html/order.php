<?php
// Оформление заказа. Таблица: orders(id INT AUTO_INCREMENT, name, phone, email, items JSON, total DECIMAL(10,2), status VARCHAR(20), created_at)
require __DIR__ . '/../db.php'; // $pdo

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
    $stmt = $pdo->prepare('INSERT INTO orders (name, phone, email, items, total, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
    $stmt->execute([trim($_POST['name'] ?? ''), trim($_POST['phone'] ?? ''), trim($_POST['email'] ?? ''), json_encode($items, JSON_UNESCAPED_UNICODE), $total, 'new']);
    header('Location: /thanks.html');
    exit;
}
?>
<!doctype html>
<html lang="ru"><meta charset="utf-8"><title>Заказ — «Воск»</title>
<form method="post">
<?php foreach ($products as $sku => $p): ?>
  <label><?= htmlspecialchars($p['title']) ?> — <?= number_format($p['price'], 0, ',', ' ') ?> ₽ <input type="number" name="qty[<?= $sku ?>]" value="0" min="0"></label><br>
<?php endforeach; ?>
  <input name="name" placeholder="Имя" required> <input name="phone" placeholder="Телефон" required> <input name="email" type="email" placeholder="Email для чека" required>
  <button>Оформить заказ</button>
</form>
</html>
