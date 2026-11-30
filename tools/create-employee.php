<?php
// =====================================================================
// Создание сотрудника (или смена пароля существующему). Только из консоли.
//
//   php tools/create-employee.php                 — спросит всё по очереди
//   php tools/create-employee.php --sql           — не пишет в базу, а печатает
//                                                   SQL для phpMyAdmin (если на
//                                                   хостинге нет SSH)
// =====================================================================

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$sqlOnly = in_array('--sql', $argv, true);
if (!$sqlOnly) {
    require __DIR__ . '/../lib/bootstrap.php';
    restore_error_handler();
}

function ask(string $question, string $default = ''): string
{
    echo $question . ($default !== '' ? " [{$default}]" : '') . ': ';
    $line = trim((string) fgets(STDIN));
    return $line === '' ? $default : $line;
}

function ask_hidden(string $question): string
{
    echo $question . ': ';
    $canHide = DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec');
    if ($canHide) {
        shell_exec('stty -echo');
    }
    $line = rtrim((string) fgets(STDIN), "\r\n");
    if ($canHide) {
        shell_exec('stty echo');
    }
    echo "\n";
    return $line;
}

echo "\n=== Новый сотрудник панели Hunan Kurbon ===\n\n";

$fullName = '';
while (mb_strlen($fullName) < 2) {
    $fullName = ask('Имя и фамилия (как показывать в панели)');
}

$login = '';
while (!preg_match('/^[a-z0-9._-]{3,60}$/', $login)) {
    $login = strtolower(ask('Логин (латиница, цифры, . _ -, от 3 символов)'));
}

$role = '';
while (!in_array($role, ['admin', 'manager'], true)) {
    $role = ask('Роль: admin или manager', 'manager');
}

while (true) {
    $password = ask_hidden('Пароль (не меньше 10 символов, ввод не отображается)');
    if (mb_strlen($password) < 10) {
        echo "Слишком короткий пароль.\n";
        continue;
    }
    if (ask_hidden('Повторите пароль') !== $password) {
        echo "Пароли не совпали.\n";
        continue;
    }
    break;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

if ($sqlOnly) {
    $q = fn(string $s): string => "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $s) . "'";
    echo "\nСкопируйте и выполните в phpMyAdmin (вкладка SQL) в базе сайта:\n\n";
    echo "INSERT INTO employees (full_name, login, password_hash, role) VALUES ("
        . $q($fullName) . ', ' . $q($login) . ', ' . $q($hash) . ', ' . $q($role) . ");\n\n";
    exit(0);
}

$stmt = db()->prepare('SELECT id FROM employees WHERE login = ?');
$stmt->execute([$login]);
$existingId = $stmt->fetchColumn();

if ($existingId) {
    $answer = strtolower(ask("Сотрудник с логином «{$login}» уже есть. Обновить имя, роль и пароль? (y/n)", 'n'));
    if ($answer !== 'y') {
        echo "Ничего не изменено.\n";
        exit(0);
    }
    db()->prepare('UPDATE employees SET full_name = ?, password_hash = ?, role = ?, is_active = 1 WHERE id = ?')
        ->execute([$fullName, $hash, $role, $existingId]);
    echo "\nГотово: данные сотрудника «{$login}» обновлены.\n";
} else {
    db()->prepare('INSERT INTO employees (full_name, login, password_hash, role) VALUES (?, ?, ?, ?)')
        ->execute([$fullName, $login, $hash, $role]);
    echo "\nГотово: сотрудник «{$login}» создан. Вход: /admin/login.php\n";
}
