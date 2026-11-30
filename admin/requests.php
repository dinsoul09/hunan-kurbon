<?php
// CRM заявок. Доступ только после входа.
// Заявки берутся из requests (JOIN clients, services, employees),
// смена статуса — через api/request-status.php с CSRF-токеном.
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';

$employee = require_employee_page();

$rows = db()->query(
    'SELECT r.id, r.created_at, r.object_type, r.contact_channel, r.status, r.notified_at,
            cl.name AS client, cl.phone, sv.title AS service, e.full_name AS employee
     FROM requests r
     JOIN clients  cl ON cl.id = r.client_id
     JOIN services sv ON sv.id = r.service_id
     LEFT JOIN employees e ON e.id = r.employee_id
     ORDER BY r.created_at DESC, r.id DESC'
)->fetchAll();

$requests = array_map(function (array $r): array {
    $created = new DateTime($r['created_at']);
    return [
        'id'       => (int) $r['id'],
        'date'     => $created->format('d.m.Y'),
        'time'     => $created->format('H:i'),
        'client'   => $r['client'],
        'phone'    => $r['phone'],
        'digits'   => phone_digits($r['phone']),
        'service'  => $r['service'],
        'object'   => $r['object_type'],
        'channel'  => $r['contact_channel'],
        'status'   => $r['status'],
        'employee' => $r['employee'],
        'notified' => $r['notified_at'] !== null,
    ];
}, $rows);

$pageData = [
    'requests'        => $requests,
    'csrf'            => csrf_token(),
    'statusUrl'       => '../api/request-status.php',
    'telegramEnabled' => telegram_enabled(),
];
$initial = mb_strtoupper(mb_substr($employee['full_name'], 0, 1));
?>
<!doctype html>
<html lang="ru" translate="no">
<head>
<meta charset="utf-8">
<!-- У сайта свой переключатель языка, поэтому просим браузер не предлагать автоперевод -->
<meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>CRM заявок — Hunan Kurbon Kazakhstan</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Serif+SC:wght@900&amp;display=swap">
<link rel="stylesheet" href="../assets/css/style.css?v=22">
</head>
<body>

<!-- Кнопка в строке меняет статус: Новая → В работе → Закрыта.
     На сервере это UPDATE requests SET status = ? WHERE id = ? (api/request-status.php) -->

<div class="admin">
  <!-- Верхняя полоса: логотип, сотрудник, выход. Других разделов в панели нет. -->
  <header class="admin-bar">
    <a class="logo" href="requests.php">
      <span class="logo-seal" aria-hidden="true">湖<br>南</span>
      <span class="logo-text">
        <span class="logo-name">HUNAN KURBON</span>
        <span class="logo-sub">ПАНЕЛЬ СОТРУДНИКА</span>
      </span>
    </a>
    <div class="admin-user">
      <div class="lang-menu on-light">
        <button type="button" class="lang-toggle" aria-label="Язык сайта" aria-haspopup="true" aria-expanded="false">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/></svg>
        </button>
        <div class="lang-list">
          <button type="button" data-lang="ru" aria-pressed="true">Русский</button>
          <button type="button" data-lang="zh" aria-pressed="false" lang="zh">中文</button>
        </div>
      </div>
      <span class="avatar" aria-hidden="true"><?= e($initial) ?></span>
      <span class="who">
        <span class="who-name"><?= e($employee['full_name']) ?></span>
        <span class="who-role"><?= e(role_label($employee['role'])) ?></span>
      </span>
      <form method="post" action="logout.php" style="margin: 0">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="btn btn-outline btn-row btn-sm">Выйти</button>
      </form>
    </div>
  </header>

  <main class="admin-main">
    <header class="admin-head">
      <div>
        <h1>Заявки</h1>
        <span class="sub">Заявки, отправленные с формы на сайте</span>
      </div>
    </header>

    <!-- Счётчики заодно работают как фильтр по статусу -->
    <div class="kpis" role="group" aria-label="Фильтр по статусу" id="filters">
      <button type="button" class="kpi" data-filter="all" aria-pressed="true">
        <span class="label">Все заявки</span>
        <span class="value" id="kpi-total">0</span>
      </button>
      <button type="button" class="kpi kpi-new" data-filter="new" aria-pressed="false">
        <span class="label"><i class="dot"></i>Новые</span>
        <span class="value" id="kpi-new">0</span>
      </button>
      <button type="button" class="kpi kpi-in_progress" data-filter="in_progress" aria-pressed="false">
        <span class="label"><i class="dot"></i>В работе</span>
        <span class="value" id="kpi-in_progress">0</span>
      </button>
      <button type="button" class="kpi kpi-closed" data-filter="closed" aria-pressed="false">
        <span class="label"><i class="dot"></i>Закрытые</span>
        <span class="value" id="kpi-closed">0</span>
      </button>
    </div>

    <section class="table-card" aria-labelledby="list-title">
      <div class="table-top">
        <h2 id="list-title">Список заявок <span class="list-count" id="list-count"></span></h2>
        <label class="search">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          <span class="visually-hidden">Поиск по клиенту</span>
          <input id="adm-search" type="search" autocomplete="off" placeholder="Имя или телефон">
        </label>
      </div>

      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th scope="col">№</th>
              <th scope="col">Дата</th>
              <th scope="col">Клиент</th>
              <th scope="col">Услуга и объект</th>
              <th scope="col">Связь</th>
              <th scope="col">Статус</th>
              <th scope="col"><span class="visually-hidden">Действие</span></th>
            </tr>
          </thead>
          <tbody id="requests-body"></tbody>
        </table>
      </div>
    </section>
  </main>
</div>

<!-- Данные для таблицы: заявки из базы и CSRF-токен для смены статуса -->
<script type="application/json" id="page-data"><?= json_for_html($pageData) ?></script>
<script src="../assets/js/i18n.js?v=7"></script>
<script src="../assets/js/admin.js?v=4"></script>
</body>
</html>
