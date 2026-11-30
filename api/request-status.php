<?php
// Смена статуса заявки из панели сотрудника.
// POST JSON: { id, status }, заголовок X-CSRF-Token
// Ответ: { ok: true, request: { id, status, employee } }

declare(strict_types=1);
define('KURBON_JSON', true);
require __DIR__ . '/../lib/bootstrap.php';

const STATUSES = ['new', 'in_progress', 'closed'];

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    json_out(['ok' => false, 'error' => 'Метод не поддерживается'], 405);
}

$employee = require_employee_api();

if (!csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    json_out(['ok' => false, 'error' => 'Страница устарела. Обновите её и повторите.'], 403);
}

$input = json_decode((string) file_get_contents('php://input'), true);
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$status = $input['status'] ?? null;
if ($id === false || !in_array($status, STATUSES, true)) {
    json_out(['ok' => false, 'error' => 'Неверные данные'], 422);
}

// Взял в работу — записываем, кто взял. Вернули в «новые» — заявка снова ничья.
// При закрытии оставляем того, кто вёл заявку.
if ($status === 'in_progress') {
    $sql = 'UPDATE requests SET status = ?, employee_id = ? WHERE id = ?';
    $params = [$status, $employee['id'], $id];
} elseif ($status === 'new') {
    $sql = 'UPDATE requests SET status = ?, employee_id = NULL WHERE id = ?';
    $params = [$status, $id];
} else {
    $sql = 'UPDATE requests SET status = ?, employee_id = COALESCE(employee_id, ?) WHERE id = ?';
    $params = [$status, $employee['id'], $id];
}
db()->prepare($sql)->execute($params);

$stmt = db()->prepare(
    'SELECT r.id, r.status, e.full_name AS employee
     FROM requests r LEFT JOIN employees e ON e.id = r.employee_id
     WHERE r.id = ?'
);
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    json_out(['ok' => false, 'error' => 'Заявка не найдена'], 404);
}

json_out(['ok' => true, 'request' => [
    'id'       => (int) $row['id'],
    'status'   => $row['status'],
    'employee' => $row['employee'],
]]);
