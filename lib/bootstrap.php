<?php
// Общий старт для всех PHP-страниц: настройки, обработка ошибок, функции.
// Подключается первой строкой: require __DIR__ . '/lib/bootstrap.php';

declare(strict_types=1);

define('ROOT_DIR', dirname(__DIR__));

$configFile = ROOT_DIR . '/config.local.php';
if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Нет файла config.local.php.\nСкопируйте config.example.php в config.local.php и заполните настройки.";
    exit;
}
$GLOBALS['KURBON_CONFIG'] = require $configFile;

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/telegram.php';

date_default_timezone_set((string) config('app.timezone', 'Asia/Almaty'));
mb_internal_encoding('UTF-8');

// ---------- Ошибки ----------
// Локально (debug = true) ошибки видны на экране.
// На рабочем сайте — только в storage/logs/app.log, посетитель видит общее сообщение.
$logDir = ROOT_DIR . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0750, true);
}
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/app.log');
ini_set('display_errors', config('app.debug') ? '1' : '0');

// Предупреждения PHP превращаем в исключения, чтобы ошибки не проходили молча.
// Устаревшие функции (E_DEPRECATED) только пишем в лог: после обновления PHP
// на хостинге сайт не должен падать из-за них.
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
        error_log("Deprecated: {$message} in {$file}:{$line}");
        return true;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function (Throwable $e): void {
    error_log(sprintf('[%s] %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Ошибка: ' . $e->getMessage() . "\n");
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    $debug = (bool) config('app.debug');
    if (defined('KURBON_JSON')) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'ok'    => false,
            'error' => $debug ? $e->getMessage() : 'Ошибка сервера. Попробуйте позже или позвоните нам.',
        ], JSON_UNESCAPED_UNICODE);
        return;
    }
    render_error_page(500, 'Сайт временно недоступен', 'Мы уже разбираемся. Попробуйте открыть страницу через несколько минут.', $debug ? (string) $e : null);
});
