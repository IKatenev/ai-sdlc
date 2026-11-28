<?php
declare(strict_types=1);

// Приём заявки и отправка в Telegram. Токен и chat_id — в config.php ВНЕ public_html.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $code, bool $ok, string $message): never
{
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, false, 'Метод не поддерживается.');
}

$root = dirname(__DIR__); // папка выше public_html
$configFile = $root . '/config.php';
$config = is_file($configFile) ? require $configFile : [];
$storage = $root . '/storage';
if (!is_dir($storage)) {
    @mkdir($storage, 0750, true);
}

// Антиспам: honeypot. Бот получает «успех», но ничего не уходит.
if (trim((string)($_POST['website'] ?? '')) !== '') {
    respond(200, true, 'Спасибо! Заявка отправлена.');
}

// Антиспам: не чаще одной заявки с IP в 30 секунд.
$ip = $_SERVER['REMOTE_ADDR'] ?? '0';
$rateFile = $storage . '/rate_' . hash('sha256', $ip) . '.txt';
if (is_file($rateFile) && time() - (int)@filemtime($rateFile) < 30) {
    respond(429, false, 'Слишком часто. Попробуйте через минуту.');
}

// Чистка ввода: убрать управляющие символы, обрезать длину.
$clean = static function (string $key, int $max): string {
    $v = (string)($_POST[$key] ?? '');
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr(trim($v), 0, $max);
};

$name = $clean('name', 100);
$phone = $clean('phone', 30);
$service = $clean('service', 50);
$comment = $clean('comment', 1000);

$allowedServices = ['Маникюр', 'Педикюр', 'Наращивание'];

if ($name === '' || mb_strlen($name) < 2) {
    respond(422, false, 'Укажите имя.');
}
if (!preg_match('/^\+?[0-9\s\-()]{10,20}$/', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 10) {
    respond(422, false, 'Проверьте номер телефона.');
}
if (!in_array($service, $allowedServices, true)) {
    respond(422, false, 'Выберите услугу из списка.');
}
if (empty($_POST['consent'])) {
    respond(422, false, 'Необходимо согласие на обработку персональных данных.');
}

// Текст без parse_mode — Telegram не интерпретирует разметку, экранирование не нужно.
$text = "Новая заявка с сайта «Лак»\n"
    . "Имя: $name\n"
    . "Телефон: $phone\n"
    . "Услуга: $service\n"
    . 'Комментарий: ' . ($comment !== '' ? $comment : '—') . "\n"
    . 'Время: ' . date('d.m.Y H:i') . "\n"
    . 'Согласие на обработку ПДн: да';

function tg_send(string $token, string $chatId, string $text): bool
{
    $ch = curl_init("https://api.telegram.org/bot{$token}/sendMessage");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => ['chat_id' => $chatId, 'text' => $text, 'disable_web_page_preview' => 'true'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
    ]);
    $resp = curl_exec($ch);
    if ($resp === false) {
        return false;
    }
    $data = json_decode((string)$resp, true);
    return is_array($data) && ($data['ok'] ?? false) === true;
}

$token = (string)($config['telegram_token'] ?? '');
$chatIds = (array)($config['telegram_chat_ids'] ?? []);
$delivered = false;

if ($token !== '' && $chatIds && function_exists('curl_init')) {
    foreach ($chatIds as $chatId) {
        if (tg_send($token, (string)$chatId, $text)) {
            $delivered = true;
        } else {
            error_log('[lead] Telegram: не доставлено в chat ' . $chatId);
        }
    }
}

// Резерв: если Telegram недоступен — письмо и/или лог вне webroot, чтобы заявка не потерялась.
if (!$delivered) {
    $email = (string)($config['fallback_email'] ?? '');
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        @mail($email, '=?UTF-8?B?' . base64_encode('Заявка с сайта (Telegram недоступен)') . '?=', $text,
            "Content-Type: text/plain; charset=UTF-8\r\n");
    }
    @file_put_contents($storage . '/leads-failed.log', '[' . date('c') . "]\n" . $text . "\n\n", FILE_APPEND | LOCK_EX);
}

@touch($rateFile);

// Пользователю — без технических деталей. Заявка сохранена в любом случае.
respond(200, true, 'Спасибо! Заявка отправлена, мы скоро свяжемся с вами.');
