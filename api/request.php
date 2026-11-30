<?php
// Приём заявки с формы на главной.
// POST: name, phone, service, object_type, contact_channel (+ скрытое поле-ловушка website)
// Ответ: JSON { ok: true, message } или { ok: false, error, field }

declare(strict_types=1);
define('KURBON_JSON', true);
require __DIR__ . '/../lib/bootstrap.php';

const OBJECT_TYPES = ['Промышленный', 'Склад', 'Жилой дом', 'Другое'];
const CHANNELS = ['Звонок', 'WhatsApp', 'Telegram'];
const REQUESTS_PER_IP = 5;      // не больше 5 заявок...
const REQUESTS_WINDOW_MIN = 30; // ...с одного IP за 30 минут

$success = ['ok' => true, 'message' => 'Спасибо! Заявка отправлена. Менеджер свяжется с вами в ближайшее время.'];

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    json_out(['ok' => false, 'error' => 'Метод не поддерживается'], 405);
}

// Ловушка для ботов: поле скрыто от людей, его заполняют только программы.
// Боту отвечаем «успехом», чтобы он не пробовал обойти защиту.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    json_out($success);
}

// ---------- Проверка полей на сервере ----------
// Проверка в браузере — только для удобства, её легко обойти.
function fail(string $error, ?string $field = null, int $code = 422): void
{
    json_out(['ok' => false, 'error' => $error, 'field' => $field], $code);
}

$name = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['name'] ?? '')));
$name = preg_replace('/[\p{C}<>]/u', '', $name); // без управляющих символов и угловых скобок
if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
    fail('Укажите имя (от 2 до 120 символов).', 'name');
}

$phone = normalize_phone((string) ($_POST['phone'] ?? ''));
if ($phone === null) {
    fail('Проверьте номер телефона, например +7 707 123 45 67. Иностранный номер пишите с кодом страны через «+».', 'phone');
}

$serviceTitle = trim((string) ($_POST['service'] ?? ''));
$stmt = db()->prepare('SELECT id FROM services WHERE title = ?');
$stmt->execute([$serviceTitle]);
$serviceId = $stmt->fetchColumn();
if ($serviceId === false) {
    fail('Выберите услугу.', 'service');
}

$objectType = (string) ($_POST['object_type'] ?? '');
if (!in_array($objectType, OBJECT_TYPES, true)) {
    fail('Выберите тип объекта.', 'object_type');
}

$channel = (string) ($_POST['contact_channel'] ?? 'Звонок');
if (!in_array($channel, CHANNELS, true)) {
    $channel = 'Звонок';
}

if (rate_limit_count('request', REQUESTS_WINDOW_MIN) >= REQUESTS_PER_IP) {
    fail('Слишком много заявок подряд. Попробуйте позже или позвоните нам.', null, 429);
}

// ---------- Сохранение ----------
// Клиент и заявка пишутся вместе: либо оба, либо ничего (транзакция).
$pdo = db();
$pdo->beginTransaction();
try {
    // Клиента ищем по телефону: если уже обращался — обновляем имя, иначе создаём.
    // id = LAST_INSERT_ID(id) нужен, чтобы lastInsertId() вернул id и для существующего клиента.
    $pdo->prepare(
        'INSERT INTO clients (name, phone) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE name = VALUES(name), id = LAST_INSERT_ID(id)'
    )->execute([$name, $phone['display']]);
    $clientId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO requests (client_id, service_id, object_type, contact_channel) VALUES (?, ?, ?, ?)'
    )->execute([$clientId, (int) $serviceId, $objectType, $channel]);
    $requestId = (int) $pdo->lastInsertId();

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

rate_limit_add('request');

// Сначала отвечаем посетителю, потом шлём уведомление в Telegram.
// Если Telegram недоступен, заявка всё равно сохранена и видна в панели.
json_out_and_continue($success);
try {
    notify_new_request($requestId);
} catch (Throwable $e) {
    error_log('Уведомление о заявке ' . $requestId . ' не отправлено: ' . $e->getMessage());
}
