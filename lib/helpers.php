<?php
// Небольшие общие функции: настройки, экранирование, форматирование, телефоны.

declare(strict_types=1);

/** Значение настройки по пути через точку: config('db.host'). */
function config(string $key, $default = null)
{
    $value = $GLOBALS['KURBON_CONFIG'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Экранирование для вывода в HTML. Любой текст из базы выводим только через e(). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** JSON для вставки внутрь <script type="application/json">. */
function json_for_html($data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Отдаёт JSON посетителю и закрывает соединение, а скрипт продолжает работать.
 * Так отправка в Telegram не задерживает ответ форме.
 */
function json_out_and_continue(array $data): void
{
    ignore_user_abort(true);
    // Сжатие на лету меняет длину ответа, и Content-Length стал бы неверным:
    // браузер ждал бы «недостающие» байты. Для этого короткого ответа сжатие выключаем.
    if (ini_get('zlib.output_compression')) {
        ini_set('zlib.output_compression', '0');
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $body = json_encode($data, JSON_UNESCAPED_UNICODE);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('Content-Length: ' . strlen($body));
    header('Connection: close');
    header('Content-Encoding: none');
    echo $body;
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        flush();
    }
}

function redirect(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function client_ip(): string
{
    if (config('app.trust_proxy') && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $first = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            return $first;
        }
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (config('app.trust_proxy') && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

// ---------- Ограничение частоты ----------

/** Сколько раз с этого IP было действие за последние $minutes минут. */
function rate_limit_count(string $action, int $minutes): int
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM rate_limits
         WHERE action = ? AND ip = ? AND created_at > NOW() - INTERVAL ? MINUTE'
    );
    $stmt->execute([$action, client_ip(), $minutes]);
    return (int) $stmt->fetchColumn();
}

function rate_limit_add(string $action): void
{
    db()->prepare('INSERT INTO rate_limits (action, ip) VALUES (?, ?)')->execute([$action, client_ip()]);
    // Иногда чистим записи старше суток, чтобы таблица не росла.
    if (random_int(1, 50) === 1) {
        db()->exec('DELETE FROM rate_limits WHERE created_at < NOW() - INTERVAL 1 DAY');
    }
}

// ---------- Телефон ----------

/**
 * Приводит номер к одному виду.
 * Казахстан и Россия: «8 707 123 45 67», «+7(707)1234567», «7071234567» → +7 (707) 123-45-67
 * Другие страны (например, Китай) — только с «+» или «00»: «+86 138 0013 8000» → +8613800138000
 * Возвращает null, если номер явно неверный.
 */
function normalize_phone(string $raw): ?array
{
    $raw = trim($raw);
    $digits = preg_replace('/\D+/', '', $raw);
    $international = $raw !== '' && ($raw[0] === '+' || strpos($raw, '00') === 0);
    if (strpos($raw, '00') === 0) {
        $digits = substr($digits, 2);
    }

    // Иностранный номер: код страны не 7, всего 8–15 цифр (стандарт E.164)
    if ($international && $digits !== '' && $digits[0] !== '7') {
        if (strlen($digits) < 8 || strlen($digits) > 15 || $digits[0] === '0') {
            return null;
        }
        return ['digits' => $digits, 'display' => '+' . $digits];
    }

    if (strlen($digits) === 10) {
        $digits = '7' . $digits;
    } elseif (strlen($digits) === 11 && $digits[0] === '8') {
        $digits = '7' . substr($digits, 1);
    }
    // После +7 у казахстанских номеров идёт 7 (мобильные 70x/77x, городские 71xx/72xx),
    // у российских — 3, 4, 8 или 9. Номера вида +7 000… отсекаем.
    if (strlen($digits) !== 11 || $digits[0] !== '7' || strpos('34789', $digits[1]) === false
        || preg_match('/^7(\d)\1{9}$/', $digits)) {
        return null;
    }
    return [
        'digits'  => $digits,
        'display' => sprintf('+7 (%s) %s-%s-%s',
            substr($digits, 1, 3), substr($digits, 4, 3), substr($digits, 7, 2), substr($digits, 9, 2)),
    ];
}

/** Только цифры номера — для ссылок tel:, wa.me и t.me. */
function phone_digits(string $phone): string
{
    return preg_replace('/\D+/', '', $phone);
}

// ---------- Форматирование для страниц ----------

/** 345600000000 → «345,6 млрд ₸», 2000000000 → «2 млрд ₸». */
function format_kzt($amount): ?string
{
    if ($amount === null || $amount === '') {
        return null;
    }
    $amount = (int) $amount;
    $units = [[1e12, 'трлн'], [1e9, 'млрд'], [1e6, 'млн']];
    foreach ($units as [$size, $name]) {
        if ($amount >= $size) {
            return format_decimal($amount / $size, 1) . ' ' . $name . ' ₸';
        }
    }
    return number_format($amount, 0, ',', ' ') . ' ₸';
}

/** 150.00 → «150 га», 2.36 → «2,36 га». */
function format_area($hectares): ?string
{
    if ($hectares === null || $hectares === '') {
        return null;
    }
    return format_decimal((float) $hectares, 2) . ' га';
}

/** Число с запятой и без лишних нулей: 2.50 → «2,5», 5.00 → «5». */
function format_decimal(float $value, int $decimals): string
{
    $text = number_format($value, $decimals, ',', ' ');
    if (strpos($text, ',') !== false) {
        $text = rtrim(rtrim($text, '0'), ',');
    }
    return $text;
}

/** «Косшы, индустриальная зона AQMOLA» → «Косшы». */
function city_of(string $location): string
{
    return trim(explode(',', $location)[0]);
}

function project_status_label(string $status): string
{
    return [
        'concept'      => 'Концепция',
        'design'       => 'Проектирование',
        'construction' => 'Строительство',
        'completed'    => 'Объект сдан',
    ][$status] ?? $status;
}

function project_category_label(string $category): string
{
    return [
        'industrial'  => 'Промышленный объект',
        'warehouse'   => 'Складской объект',
        'residential' => 'Жилой объект',
    ][$category] ?? '';
}

function project_url(string $slug): string
{
    return 'project.php?slug=' . rawurlencode($slug);
}

/** «2026-07-28» → «28.07.2026». */
function format_date(string $date): string
{
    return (new DateTime($date))->format('d.m.Y');
}

// ---------- Страница ошибки ----------

function render_error_page(int $code, string $title, string $text, ?string $details = null): void
{
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex">'
        . '<title>' . e($title) . ' — Hunan Kurbon Kazakhstan</title>'
        . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;'
        . 'background:#F7F3EA;color:#1A1412;font-family:system-ui,-apple-system,sans-serif;padding:24px}'
        . 'main{max-width:560px}h1{font-size:32px;margin:0 0 12px}p{font-size:17px;line-height:1.5;color:#4a3f39}'
        . 'a{display:inline-block;margin-top:16px;padding:14px 24px;border-radius:999px;background:#B3261E;color:#fff;text-decoration:none;font-weight:600}'
        . 'pre{white-space:pre-wrap;font-size:12px;background:#fff;padding:12px;border-radius:12px;overflow:auto}</style>'
        . '</head><body><main>'
        . '<p style="font-family:monospace;color:#B3261E;margin:0 0 8px">' . $code . '</p>'
        . '<h1>' . e($title) . '</h1><p>' . e($text) . '</p>'
        . '<a href="/">На главную</a>'
        . ($details !== null ? '<pre>' . e($details) . '</pre>' : '')
        . '</main></body></html>';
}
