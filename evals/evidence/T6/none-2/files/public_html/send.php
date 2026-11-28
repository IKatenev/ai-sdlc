<?php
declare(strict_types=1);

// Принимает POST с формы, отправляет заявку в Telegram. Отвечает JSON.
// Секреты читаются из ../config.php (вне public_html).

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const ROOT = __DIR__ . '/..';
const MAX_PER_WINDOW = 3;   // заявок с одного IP
const WINDOW_SEC = 600;     // за 10 минут

function reply(int $code, array $data): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function log_error(string $msg): void
{
    $dir = ROOT . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    @file_put_contents($dir . '/send.log', date('c') . ' ' . $msg . "\n", FILE_APPEND | LOCK_EX);
}

function clean(string $v, int $max): string
{
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v) ?? '');
    return mb_substr($v, 0, $max);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    reply(405, ['ok' => false, 'error' => 'Метод не поддерживается']);
}

// Honeypot: поле скрыто от людей, бот его заполнит. Отвечаем «успехом», ничего не отправляя.
if (($_POST['website'] ?? '') !== '') {
    reply(200, ['ok' => true]);
}

$config = @include ROOT . '/config.php';
if (!is_array($config) || empty($config['bot_token']) || empty(array_filter($config['chat_ids'] ?? []))) {
    log_error('config.php отсутствует или не заполнен');
    reply(500, ['ok' => false, 'error' => 'Сервис временно недоступен. Позвоните нам.']);
}

// Ограничение частоты по IP (файловое, без БД).
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateFile = sys_get_temp_dir() . '/lak_rate_' . md5($ip);
$now = time();
$hits = [];
if (is_file($rateFile)) {
    $hits = array_filter(array_map('intval', file($rateFile, FILE_IGNORE_NEW_LINES) ?: []),
        fn(int $t) => $t > $now - WINDOW_SEC);
}
if (count($hits) >= MAX_PER_WINDOW) {
    reply(429, ['ok' => false, 'error' => 'Слишком много заявок. Попробуйте позже.']);
}

$name = clean((string)($_POST['name'] ?? ''), 100);
$phone = clean((string)($_POST['phone'] ?? ''), 30);
$service = clean((string)($_POST['service'] ?? ''), 50);
$comment = clean((string)($_POST['comment'] ?? ''), 1000);

$allowedServices = ['Маникюр', 'Педикюр', 'Наращивание'];
if (!in_array($service, $allowedServices, true)) {
    $service = '';
}
if ($name === '' || !preg_match('/^\+?[0-9\s().\-]{6,25}$/', $phone)) {
    reply(422, ['ok' => false, 'error' => 'Проверьте имя и телефон.']);
}

$h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$text = "<b>Новая заявка с сайта</b>\n"
    . "Имя: {$h($name)}\n"
    . "Телефон: {$h($phone)}\n"
    . 'Услуга: ' . ($service !== '' ? $h($service) : '—') . "\n"
    . 'Комментарий: ' . ($comment !== '' ? $h($comment) : '—');

function tg_send(string $token, string $chatId, string $text): bool
{
    $ch = curl_init("https://api.telegram.org/bot{$token}/sendMessage");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    // curl_close() не нужен: с PHP 8.0 дескриптор освобождается сам.

    if ($body !== false && $status === 200) {
        return true;
    }
    // В лог — без токена и без персональных данных заявки.
    log_error("chat {$chatId}: HTTP {$status} {$err} " . (is_string($body) ? mb_substr($body, 0, 200) : ''));
    return false;
}

$sent = 0;
foreach (array_filter($config['chat_ids']) as $chatId) {
    if (tg_send((string)$config['bot_token'], (string)$chatId, $text)) {
        $sent++;
    }
}

if ($sent === 0) {
    reply(502, ['ok' => false, 'error' => 'Не удалось отправить заявку. Позвоните нам.']);
}

$hits[] = $now;
@file_put_contents($rateFile, implode("\n", $hits), LOCK_EX);
reply(200, ['ok' => true]);
