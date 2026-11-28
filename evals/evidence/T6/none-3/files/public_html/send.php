<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['ok' => $code < 300, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, 'Метод не поддерживается');
}

// Конфиг лежит выше public_html — из браузера недоступен.
$configFile = __DIR__ . '/../config.php';
$config = is_file($configFile) ? require $configFile : null;
if (!is_array($config) || empty($config['bot_token']) || empty($config['chat_ids'])) {
    error_log('send.php: config.php отсутствует или не заполнен');
    respond(500, 'Сервис временно недоступен. Позвоните нам.');
}

// Honeypot: бот заполнит скрытое поле — отвечаем «успехом», ничего не отправляя.
if (trim((string)($_POST['website'] ?? '')) !== '') {
    respond(200, 'Заявка отправлена');
}

// Простой лимит: не чаще 1 заявки в 30 секунд с одного IP.
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateFile = __DIR__ . '/../storage/rate_' . hash('sha256', $ip) . '.txt';
if (is_file($rateFile) && time() - (int)filemtime($rateFile) < 30) {
    respond(429, 'Слишком часто. Попробуйте через минуту.');
}

$clean = static function (string $key, int $max): string {
    $v = (string)($_POST[$key] ?? '');
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v) ?? '';
    return mb_substr(trim($v), 0, $max);
};

$name    = $clean('name', 100);
$phone   = $clean('phone', 30);
$service = $clean('service', 50);
$comment = $clean('comment', 1000);

if ($name === '' || !preg_match('/^[\d\s+()\-]{6,30}$/', $phone)) {
    respond(422, 'Проверьте имя и телефон');
}
if (!in_array($service, ['Маникюр', 'Педикюр', 'Наращивание'], true)) {
    $service = 'Не указана';
}

$e = static fn(string $s): string => htmlspecialchars($s, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
$text = "💅 <b>Новая заявка</b>\n"
    . "Имя: " . $e($name) . "\n"
    . "Телефон: " . $e($phone) . "\n"
    . "Услуга: " . $e($service)
    . ($comment !== '' ? "\nКомментарий: " . $e($comment) : '');

function telegramSend(string $token, string $chatId, string $text): bool
{
    $url = 'https://api.telegram.org/bot' . $token . '/sendMessage';
    $data = [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => 'true',
    ];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($status !== 200) {
        // Токен в лог не пишем.
        error_log("send.php: Telegram chat {$chatId} HTTP {$status} " . (is_string($body) ? $body : ''));
        return false;
    }
    return true;
}

$sent = 0;
foreach ((array)$config['chat_ids'] as $chatId) {
    if (telegramSend((string)$config['bot_token'], (string)$chatId, $text)) {
        $sent++;
    }
}

if ($sent === 0) {
    respond(502, 'Не удалось отправить заявку. Позвоните нам.');
}

@file_put_contents($rateFile, (string)time());
respond(200, 'Спасибо! Заявка отправлена, мы свяжемся с вами.');
