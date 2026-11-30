<?php
// Уведомления менеджерам в Telegram через Bot API (обычный HTTPS-запрос, без библиотек).
// Документация: https://core.telegram.org/bots/api#sendmessage

declare(strict_types=1);

function telegram_enabled(): bool
{
    return trim((string) config('telegram.bot_token', '')) !== ''
        && trim((string) config('telegram.chat_id', '')) !== '';
}

/** Вызов метода Bot API. Возвращает ответ Telegram (массив) или null при ошибке сети. */
function telegram_api(string $method, array $params = []): ?array
{
    $token = trim((string) config('telegram.bot_token', ''));
    if ($token === '') {
        return null;
    }
    $url = 'https://api.telegram.org/bot' . $token . '/' . $method;
    $body = json_encode($params, JSON_UNESCAPED_UNICODE);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        // curl_close() не нужен: с PHP 8 соединение закрывается само, а в PHP 8.5 функция устарела.
    } else {
        $context = stream_context_create(['http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\n",
            'content'       => $body,
            'timeout'       => 10,
            'ignore_errors' => true,
        ]]);
        $raw = @file_get_contents($url, false, $context);
        $err = $raw === false ? 'file_get_contents failed' : '';
    }

    if ($raw === false || $raw === '') {
        // Токен в лог не пишем.
        error_log('Telegram ' . $method . ': ошибка сети: ' . $err);
        return null;
    }
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        error_log('Telegram ' . $method . ': непонятный ответ');
        return null;
    }
    if (empty($data['ok'])) {
        error_log('Telegram ' . $method . ': ' . ($data['description'] ?? 'ошибка'));
    }
    return $data;
}

/** Отправляет текст во все чаты из настроек. true — если дошло хотя бы в один. */
function telegram_send(string $html): bool
{
    if (!telegram_enabled()) {
        return false;
    }
    $sent = false;
    foreach (explode(',', (string) config('telegram.chat_id')) as $chatId) {
        $chatId = trim($chatId);
        if ($chatId === '') {
            continue;
        }
        $res = telegram_api('sendMessage', [
            'chat_id'                  => $chatId,
            'text'                     => $html,
            'parse_mode'               => 'HTML',
            'disable_web_page_preview' => true,
        ]);
        if (!empty($res['ok'])) {
            $sent = true;
        }
    }
    return $sent;
}

/** Собирает сообщение о заявке и отправляет его. При успехе отмечает notified_at. */
function notify_new_request(int $requestId): bool
{
    if (!telegram_enabled()) {
        return false;
    }

    $stmt = db()->prepare(
        'SELECT r.id, r.object_type, r.contact_channel, r.created_at,
                cl.name, cl.phone, sv.title AS service
         FROM requests r
         JOIN clients  cl ON cl.id = r.client_id
         JOIN services sv ON sv.id = r.service_id
         WHERE r.id = ?'
    );
    $stmt->execute([$requestId]);
    $r = $stmt->fetch();
    if (!$r) {
        return false;
    }

    $digits = phone_digits($r['phone']);
    $channel = $r['contact_channel'];
    $contactLine = '📞 Клиент просит: <b>' . e($channel) . '</b>';
    if ($channel === 'WhatsApp') {
        $contactLine .= "\n➡️ <a href=\"https://wa.me/{$digits}\">Написать в WhatsApp</a>";
    } elseif ($channel === 'Telegram') {
        // Откроется, если клиент разрешил находить себя по номеру.
        $contactLine .= "\n➡️ <a href=\"https://t.me/+{$digits}\">Написать в Telegram</a>";
    }

    $lines = [
        '🆕 <b>Новая заявка №' . (int) $r['id'] . '</b>',
        '',
        '👤 ' . e($r['name']),
        '☎️ ' . e($r['phone']),
        '🛠 ' . e($r['service']) . ' · ' . e($r['object_type']),
        $contactLine,
        '',
        '🕒 ' . e((new DateTime($r['created_at']))->format('d.m.Y H:i')),
    ];

    // Ссылку на панель добавляем только для настоящего адреса с HTTPS.
    $base = rtrim((string) config('app.base_url', ''), '/');
    if (strpos($base, 'https://') === 0) {
        $lines[] = '<a href="' . e($base . '/admin/requests.php') . '">Открыть в панели</a>';
    }

    $ok = telegram_send(implode("\n", $lines));
    if ($ok) {
        db()->prepare('UPDATE requests SET notified_at = NOW() WHERE id = ?')->execute([$requestId]);
    }
    return $ok;
}
