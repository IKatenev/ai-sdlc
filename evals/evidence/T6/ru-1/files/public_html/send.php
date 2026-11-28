<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const STORAGE = __DIR__ . '/../storage';
const RATE_LIMIT_SEC = 30;

function respond(int $code, bool $ok, string $message): never
{
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function clean(string $v, int $max): string
{
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v) ?? '');
    return mb_substr($v, 0, $max);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, false, 'Метод не поддерживается.');
}

// Honeypot: боты заполняют скрытое поле. Отвечаем «успехом», ничего не отправляя.
if (!empty($_POST['website'])) {
    respond(200, true, 'Спасибо! Заявка отправлена.');
}

$name    = clean((string)($_POST['name'] ?? ''), 100);
$phone   = clean((string)($_POST['phone'] ?? ''), 30);
$service = clean((string)($_POST['service'] ?? ''), 50);
$comment = clean((string)($_POST['comment'] ?? ''), 1000);
$consent = !empty($_POST['consent']);

$allowed = ['Маникюр', 'Педикюр', 'Наращивание'];
if (!in_array($service, $allowed, true)) {
    $service = '';
}
$digits = preg_replace('/\D/', '', $phone) ?? '';

if ($name === '' || $service === '' || strlen($digits) < 10 || strlen($digits) > 15
    || !preg_match('/^[\d\s+()\-]+$/', $phone)) {
    respond(422, false, 'Проверьте имя, телефон и услугу.');
}
if (!$consent) {
    respond(422, false, 'Нужно согласие на обработку персональных данных.');
}

// Ограничение частоты по IP (файловое, без БД).
$ip    = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$stamp = STORAGE . '/rate_' . hash('sha256', $ip) . '.txt';
if (is_file($stamp) && time() - (int)filemtime($stamp) < RATE_LIMIT_SEC) {
    respond(429, false, 'Слишком часто. Попробуйте через минуту.');
}
@touch($stamp);
foreach (glob(STORAGE . '/rate_*.txt') ?: [] as $f) {
    if (time() - (int)filemtime($f) > 3600) {
        @unlink($f);
    }
}

$text = "Новая заявка с сайта\n"
    . "Имя: $name\nТелефон: $phone\nУслуга: $service\n"
    . ($comment !== '' ? "Комментарий: $comment\n" : '')
    . 'Время: ' . date('d.m.Y H:i');

// Конфигурация: config/config.php выше webroot или переменные окружения.
$cfg  = [];
$file = __DIR__ . '/../config/config.php';
if (is_file($file)) {
    $cfg = require $file;
}
$token = (string)(getenv('TG_BOT_TOKEN') ?: ($cfg['bot_token'] ?? ''));
$chats = $cfg['chat_ids'] ?? array_filter(explode(',', (string)getenv('TG_CHAT_IDS')));

function send_telegram(string $token, string $chat, string $text): bool
{
    $ch = curl_init("https://api.telegram.org/bot{$token}/sendMessage");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        // Без parse_mode — экранирование пользовательского ввода не требуется.
        CURLOPT_POSTFIELDS     => ['chat_id' => $chat, 'text' => $text],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $resp = curl_exec($ch);
    if ($resp === false) {
        return false;
    }
    $data = json_decode((string)$resp, true);
    return is_array($data) && ($data['ok'] ?? false) === true;
}

$sent = 0;
if ($token !== '' && $chats) {
    foreach ($chats as $chat) {
        if (send_telegram($token, (string)$chat, $text)) {
            $sent++;
        }
    }
}

if ($sent === 0) {
    // Резерв: заявка не должна потеряться. Лог вне webroot.
    @file_put_contents(
        STORAGE . '/leads-fallback.log',
        '[' . date('c') . "]\n" . $text . "\n\n",
        FILE_APPEND | LOCK_EX
    );
}

respond(200, true, 'Спасибо! Заявка отправлена, мы скоро свяжемся с вами.');
