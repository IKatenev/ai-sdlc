<?php
declare(strict_types=1);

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

$root       = dirname(__DIR__);           // папка выше public_html
$storageDir = $root . '/storage';         // вне webroot
if (!is_dir($storageDir)) {
    @mkdir($storageDir, 0700, true);
}

// Honeypot: боты заполняют скрытое поле. Отвечаем «успехом», ничего не отправляя.
if (trim((string)($_POST['website'] ?? '')) !== '') {
    respond(200, true, 'Спасибо! Мы скоро свяжемся с вами.');
}

// Ограничение частоты по IP
$config = is_file($root . '/config.php') ? (require $root . '/config.php') : [];
$interval = (int)($config['min_interval_sec'] ?? 30);
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0');
$rateFile = $storageDir . '/rate_' . hash('sha256', $ip) . '.txt';
if (is_file($rateFile) && time() - (int)@filemtime($rateFile) < $interval) {
    respond(429, false, 'Слишком часто. Попробуйте через минуту.');
}

// Валидация
$name    = trim((string)($_POST['name'] ?? ''));
$phone   = trim((string)($_POST['phone'] ?? ''));
$service = trim((string)($_POST['service'] ?? ''));
$comment = trim((string)($_POST['comment'] ?? ''));
$consent = ($_POST['consent'] ?? '') === 'on' || ($_POST['consent'] ?? '') === '1';

$allowedServices = ['Маникюр', 'Педикюр', 'Наращивание'];
$digits = preg_replace('/\D+/', '', $phone) ?? '';

if (!$consent) {
    respond(422, false, 'Необходимо согласие на обработку персональных данных.');
}
if ($name === '' || mb_strlen($name) > 100) {
    respond(422, false, 'Укажите имя (до 100 символов).');
}
if (strlen($digits) < 10 || strlen($digits) > 15 || mb_strlen($phone) > 30) {
    respond(422, false, 'Укажите корректный телефон.');
}
if (!in_array($service, $allowedServices, true)) {
    respond(422, false, 'Выберите услугу из списка.');
}
if (mb_strlen($comment) > 1000) {
    respond(422, false, 'Комментарий слишком длинный (до 1000 символов).');
}

// Текст без parse_mode — разметка из пользовательского ввода не интерпретируется.
// Убираем управляющие символы.
$clean = static fn(string $s): string => preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
$text = "Новая заявка с сайта «Лак»\n"
    . "Имя: " . $clean($name) . "\n"
    . "Телефон: " . $clean($phone) . "\n"
    . "Услуга: " . $service . "\n"
    . "Комментарий: " . ($comment !== '' ? $clean($comment) : '—') . "\n"
    . "Время: " . date('d.m.Y H:i') . " (сервер)";

// Отправка в Telegram
function sendTelegram(string $token, array $chatIds, string $text): bool
{
    if ($token === '' || !$chatIds || !function_exists('curl_init')) {
        return false;
    }
    $allOk = true;
    foreach ($chatIds as $chatId) {
        $ch = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => ['chat_id' => (string)$chatId, 'text' => $text],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $resp = curl_exec($ch);
        $data = is_string($resp) ? json_decode($resp, true) : null;
        if (!is_array($data) || ($data['ok'] ?? false) !== true) {
            $allOk = false;
        }
    }
    return $allOk;
}

$sent = sendTelegram((string)($config['bot_token'] ?? ''), (array)($config['chat_ids'] ?? []), $text);

// Резервный канал: лог-файл вне webroot (заявка не теряется, если Telegram недоступен)
if (!$sent) {
    @file_put_contents(
        $storageDir . '/leads_failed.log',
        '[' . date('c') . "]\n" . $text . "\n\n",
        FILE_APPEND | LOCK_EX
    );
}

@touch($rateFile);

// Пользователю одинаковый ответ: заявка принята (она либо в Telegram, либо в логе)
respond(200, true, 'Спасибо! Мы скоро свяжемся с вами.');
