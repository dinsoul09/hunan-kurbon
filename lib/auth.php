<?php
// Вход сотрудников: сессии PHP, проверка пароля, защита от CSRF.

declare(strict_types=1);

const SESSION_IDLE_SECONDS = 8 * 3600;   // без действий 8 часов — выход
const LOGIN_MAX_FAILS = 10;              // неудачных попыток с одного IP...
const LOGIN_FAIL_WINDOW_MIN = 15;        // ...за 15 минут — дальше вход временно закрыт

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('kurbon_staff');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),   // по HTTPS cookie не уйдёт по открытому каналу
        'httponly' => true,         // JavaScript не может прочитать cookie сессии
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();

    $now = time();
    if (isset($_SESSION['last_seen']) && $now - (int) $_SESSION['last_seen'] > SESSION_IDLE_SECONDS) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = $now;
}

/** Сотрудник, который сейчас вошёл, или null. Отключённый сотрудник сразу теряет доступ. */
function current_employee(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    start_session();
    $cache = null;
    if (!empty($_SESSION['employee_id'])) {
        $stmt = db()->prepare('SELECT id, full_name, login, role FROM employees WHERE id = ? AND is_active = 1');
        $stmt->execute([(int) $_SESSION['employee_id']]);
        $cache = $stmt->fetch() ?: null;
        if ($cache === null) {
            unset($_SESSION['employee_id']);
        }
    }
    return $cache;
}

/** Для страниц панели: без входа — на страницу логина. */
function require_employee_page(): array
{
    $employee = current_employee();
    if ($employee === null) {
        redirect('login.php');
    }
    header('Cache-Control: no-store');
    return $employee;
}

/** Для API панели: без входа — ошибка 401 в JSON. */
function require_employee_api(): array
{
    $employee = current_employee();
    if ($employee === null) {
        json_out(['ok' => false, 'error' => 'Сессия закончилась. Войдите заново.'], 401);
    }
    return $employee;
}

/**
 * Проверяет логин и пароль. Возвращает сотрудника или null.
 * Если сотрудника нет, пароль всё равно сверяется с фиктивным хешем,
 * чтобы по времени ответа нельзя было понять, существует ли логин.
 */
function attempt_login(string $login, string $password): ?array
{
    $stmt = db()->prepare('SELECT id, full_name, password_hash FROM employees WHERE login = ? AND is_active = 1');
    $stmt->execute([$login]);
    $row = $stmt->fetch();

    if (!$row) {
        password_hash($password, PASSWORD_DEFAULT); // та же задержка, что и при проверке
        return null;
    }
    if (!password_verify($password, $row['password_hash'])) {
        return null;
    }

    // Если в PHP появился более стойкий алгоритм — тихо обновляем хеш.
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE employees SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    return $row;
}

function login_employee(int $employeeId): void
{
    start_session();
    session_regenerate_id(true); // новый id сессии после входа — защита от фиксации сессии
    $_SESSION['employee_id'] = $employeeId;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    db()->prepare('UPDATE employees SET last_login_at = NOW() WHERE id = ?')->execute([$employeeId]);
}

function logout_employee(): void
{
    start_session();
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $params['path'],
        'secure'   => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
    session_destroy();
}

// ---------- CSRF ----------
// Каждое изменяющее действие (вход, выход, смена статуса) несёт токен из сессии.
// Чужой сайт не знает токен, поэтому не может отправить запрос от имени сотрудника.

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(?string $token): bool
{
    start_session();
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function role_label(string $role): string
{
    return $role === 'admin' ? 'Администратор' : 'Менеджер';
}
