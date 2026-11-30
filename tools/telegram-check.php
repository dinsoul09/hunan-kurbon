<?php
// =====================================================================
// Проверка Telegram-бота. Только из консоли.
//
//   php tools/telegram-check.php         — проверяет токен и показывает chat_id
//                                          чатов, куда недавно писали боту
//   php tools/telegram-check.php --send  — отправляет тестовое сообщение
//                                          в chat_id из config.local.php
// =====================================================================

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../lib/bootstrap.php';
restore_error_handler();

if (trim((string) config('telegram.bot_token', '')) === '') {
    echo "В config.local.php не указан telegram.bot_token.\n"
       . "Создайте бота у @BotFather (команда /newbot) и вставьте токен.\n";
    exit(1);
}

$me = telegram_api('getMe');
if (empty($me['ok'])) {
    echo "Токен не подошёл или нет связи с api.telegram.org.\n";
    exit(1);
}
echo "Бот найден: @" . $me['result']['username'] . "\n\n";

if (in_array('--send', $argv, true)) {
    if (!telegram_enabled()) {
        echo "Не указан telegram.chat_id в config.local.php.\n";
        exit(1);
    }
    $ok = telegram_send("✅ Тест: уведомления с сайта Hunan Kurbon работают.");
    echo $ok ? "Тестовое сообщение отправлено.\n" : "Не отправилось — подробности в storage/logs/app.log\n";
    exit($ok ? 0 : 1);
}

$updates = telegram_api('getUpdates', ['limit' => 50]);
$chats = [];
foreach ($updates['result'] ?? [] as $u) {
    $msg = $u['message'] ?? $u['my_chat_member'] ?? $u['channel_post'] ?? null;
    if (!$msg || empty($msg['chat'])) {
        continue;
    }
    $c = $msg['chat'];
    $title = $c['title'] ?? trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
    $chats[$c['id']] = sprintf('%-16s %-12s %s', $c['id'], $c['type'], $title);
}

if (!$chats) {
    echo "Боту пока никто не писал.\n"
       . "1. Добавьте бота в рабочую группу менеджеров.\n"
       . "2. Напишите в группе любое сообщение (например, /start).\n"
       . "3. Запустите эту команду ещё раз.\n";
    exit(0);
}

echo "Чаты, где есть бот (chat_id, тип, название):\n";
foreach ($chats as $line) {
    echo "  {$line}\n";
}
echo "\nВставьте нужный chat_id (у групп он начинается с минуса) в config.local.php,\n"
   . "затем проверьте: php tools/telegram-check.php --send\n";
