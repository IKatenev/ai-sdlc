<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $code, string $message): never
{
    http_response_code($code);
    echo json_encode(['ok' => $code === 200, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function log_error(string $text): void
{
    $dir = dirname(__DIR__) . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    @file_put_contents($dir . '/error.log', date('c') . ' ' . $text . "\n", FILE_APPEND | LOCK_EX);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, 'Метод не поддерживается.');
}

// Конфиг лежит выше public_html — из браузера недоступен.
$configFile = dirname(__DIR__) . '/config.php';
$config = is_file($configFile) ? require $configFile : [];
$token   = (string)($config['bot_token'] ?? '');
$chatIds = array_filter((array)($config['chat_ids'] ?? []), static fn($v) => $v !== '' && $v !== null);

if ($token === '' || !$chatIds) {
    log_error('config.php отсутствует или не заполнен (bot_token / chat_ids)');
    respond(500, 'Приём заявок временно не настроен. Позвоните нам, пожалуйста.');
}

// Honeypot: поле скрыто от людей, боты его заполняют. Отвечаем "успехом", ничего не отправляя.
if (trim((string)($_POST['website'] ?? '')) !== '') {
    respond(200, 'Спасибо! Мы скоро свяжемся с вами.');
}

// Простое ограничение частоты: не чаще 1 заявки в 30 секунд с одного IP.
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$stamp = sys_get_temp_dir() . '/lead_' . md5($ip);
if (is_file($stamp) && time() - (int)@filemtime($stamp) < 30) {
    respond(429, 'Слишком часто. Попробуйте через минуту.');
}

$name    = trim((string)($_POST['name'] ?? ''));
$phone   = trim((string)($_POST['phone'] ?? ''));
$service = trim((string)($_POST['service'] ?? ''));
$comment = trim((string)($_POST['comment'] ?? ''));

$allowedServices = ['Маникюр', 'Педикюр', 'Наращивание'];
$digits = preg_replace('/\D+/', '', $phone);

if ($name === '' || mb_strlen($name) > 100) {
    respond(422, 'Укажите имя.');
}
if (!preg_match('/^[\d\s+()\-]{6,25}$/', $phone) || strlen($digits) < 10 || strlen($digits) > 15) {
    respond(422, 'Укажите корректный телефон.');
}
if (!in_array($service, $allowedServices, true)) {
    respond(422, 'Выберите услугу из списка.');
}
if (mb_strlen($comment) > 1000) {
    respond(422, 'Комментарий слишком длинный.');
}

$esc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$text = "<b>Новая заявка с сайта</b>\n"
    . "Имя: " . $esc($name) . "\n"
    . "Телефон: " . $esc($phone) . "\n"
    . "Услуга: " . $esc($service) . "\n"
    . "Комментарий: " . ($comment !== '' ? $esc($comment) : '—') . "\n"
    . "Время: " . date('d.m.Y H:i');

function telegram_send(string $token, string $chatId, string $text): bool
{
    $url  = 'https://api.telegram.org/bot' . $token . '/sendMessage';
    $body = http_build_query([
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => 'true',
    ]);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
        ]);
        $resp = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err  = curl_error($ch);
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $body,
            'timeout' => 10,
            'ignore_errors' => true,
        ]]);
        $resp = @file_get_contents($url, false, $ctx);
        $http = 0;
        $err = $resp === false ? 'file_get_contents failed' : '';
        $headers = function_exists('http_get_last_response_headers')
            ? http_get_last_response_headers()
            : ($http_response_header ?? []);
        if (isset($headers[0]) && preg_match('/\s(\d{3})\s/', $headers[0], $m)) {
            $http = (int)$m[1];
        }
    }

    if ($resp === false || $http !== 200) {
        // Токен в лог не пишем.
        log_error("Telegram chat {$chatId}: HTTP {$http} {$err} " . (is_string($resp) ? $resp : ''));
        return false;
    }
    return true;
}

$sent = 0;
foreach ($chatIds as $chatId) {
    if (telegram_send($token, (string)$chatId, $text)) {
        $sent++;
    }
}

if ($sent === 0) {
    respond(502, 'Не удалось отправить заявку. Попробуйте позже или позвоните нам.');
}

@touch($stamp);
respond(200, 'Спасибо! Мы скоро свяжемся с вами.');
