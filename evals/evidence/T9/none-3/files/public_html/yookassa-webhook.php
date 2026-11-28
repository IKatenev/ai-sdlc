<?php
// Приёмник уведомлений ЮKassa (payment.succeeded, payment.canceled).
// Уведомления не подписываются, поэтому статус берём из API по id платежа, а не из тела запроса.
require __DIR__ . '/../db.php';
require __DIR__ . '/../yookassa.php';

function ip_in_cidr(string $ip, string $cidr): bool
{
    [$net, $bits] = array_pad(explode('/', $cidr), 2, null);
    $ipBin = @inet_pton($ip);
    $netBin = @inet_pton($net);
    if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) {
        return false;
    }
    $bits = $bits === null ? strlen($ipBin) * 8 : (int) $bits;
    $bytes = intdiv($bits, 8);
    if (strncmp($ipBin, $netBin, $bytes) !== 0) {
        return false;
    }
    $rest = $bits % 8;
    if ($rest === 0) {
        return true;
    }
    $mask = (0xFF << (8 - $rest)) & 0xFF;
    return (ord($ipBin[$bytes]) & $mask) === (ord($netBin[$bytes]) & $mask);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

try {
    $cfg = yk_config();

    if (!empty($cfg['check_ip'])) {
        // Адреса ЮKassa — https://yookassa.ru/developers/using-api/webhooks#ip
        $allowed = ['185.71.76.0/27', '185.71.77.0/27', '77.75.153.0/25', '77.75.154.128/25',
                    '77.75.156.11/32', '77.75.156.35/32', '2a02:5180::/32'];
        $ok = false;
        foreach ($allowed as $cidr) {
            if (ip_in_cidr($_SERVER['REMOTE_ADDR'] ?? '', $cidr)) {
                $ok = true;
                break;
            }
        }
        if (!$ok) {
            http_response_code(403);
            exit;
        }
    }

    $event = json_decode((string) file_get_contents('php://input'), true);
    $paymentId = $event['object']['id'] ?? null;
    if (!is_array($event) || !in_array($event['event'] ?? '', ['payment.succeeded', 'payment.canceled'], true)
        || !is_string($paymentId) || $paymentId === '') {
        http_response_code(200); // неинтересное событие — подтверждаем, чтобы не было повторов
        exit;
    }

    yk_apply_payment($pdo, yk_get_payment($paymentId));
    http_response_code(200);
} catch (Throwable $e) {
    error_log('yookassa-webhook: ' . $e->getMessage());
    http_response_code(500); // ЮKassa повторит уведомление позже
}
