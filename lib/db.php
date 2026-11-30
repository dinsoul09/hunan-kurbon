<?php
// Подключение к MySQL через PDO. Одно соединение на запрос страницы.

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        config('db.host', '127.0.0.1'),
        (int) config('db.port', 3306),
        config('db.name', 'kurbon')
    );

    $pdo = new PDO($dsn, (string) config('db.user', ''), (string) config('db.pass', ''), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // ошибки SQL — исключения
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,                  // настоящие подготовленные запросы
    ]);

    // Время в базе показываем в том же поясе, что и PHP (Казахстан, UTC+5).
    $offset = (new DateTime('now'))->format('P');
    $pdo->exec("SET time_zone = " . $pdo->quote($offset));

    return $pdo;
}
