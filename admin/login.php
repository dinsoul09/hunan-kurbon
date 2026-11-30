<?php
// Вход сотрудников. Логин и пароль сверяются с таблицей employees (password_verify).
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';

if (current_employee()) {
    redirect('requests.php');
}

$error = '';
$loginValue = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $loginValue = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $error = 'Страница устарела. Попробуйте войти ещё раз.';
    } elseif (rate_limit_count('login_fail', LOGIN_FAIL_WINDOW_MIN) >= LOGIN_MAX_FAILS) {
        $error = 'Слишком много неудачных попыток. Подождите 15 минут.';
    } elseif ($loginValue === '' || $password === '') {
        $error = 'Введите логин и пароль';
    } else {
        $employee = attempt_login($loginValue, $password);
        if ($employee) {
            login_employee((int) $employee['id']);
            redirect('requests.php');
        }
        rate_limit_add('login_fail');
        // Одно сообщение для обоих случаев: не подсказываем, что именно неверно.
        $error = 'Неверный логин или пароль';
    }
}
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="ru" translate="no">
<head>
<meta charset="utf-8">
<!-- У сайта свой переключатель языка, поэтому просим браузер не предлагать автоперевод -->
<meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Вход для сотрудников — Hunan Kurbon Kazakhstan</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Serif+SC:wght@900&amp;display=swap">
<link rel="stylesheet" href="../assets/css/style.css?v=22">
</head>
<body class="login-page">

<div class="login">
  <!-- Левая часть: фото и название компании -->
  <aside class="login-side dark">
    <img src="../assets/img/park.jpg" alt="" aria-hidden="true">
    <a class="logo" href="../">
      <span class="logo-seal" aria-hidden="true">湖<br>南</span>
      <span class="logo-text">
        <span class="logo-name">HUNAN KURBON</span>
        <span class="logo-sub">KAZAKHSTAN CO.</span>
      </span>
    </a>
    <div class="login-side-text">
      <p class="login-side-title">Панель сотрудника</p>
      <p>Заявки с сайта, их статусы и контакты клиентов — в одном месте.</p>
    </div>
  </aside>

  <!-- Правая часть: форма входа -->
  <main class="login-main">
    <div class="lang-menu on-light">
      <button type="button" class="lang-toggle" aria-label="Язык сайта" aria-haspopup="true" aria-expanded="false">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/></svg>
      </button>
      <div class="lang-list">
        <button type="button" data-lang="ru" aria-pressed="true">Русский</button>
        <button type="button" data-lang="zh" aria-pressed="false" lang="zh">中文</button>
      </div>
    </div>
    <form class="login-card<?= $error ? ' shake' : '' ?>" id="login-form" action="login.php" method="post" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="login-head">
        <h1>Вход</h1>
        <p>Только для сотрудников компании</p>
      </div>

      <div class="field<?= $error ? ' has-error' : '' ?>" id="field-login">
        <label for="l-login">Логин</label>
        <input id="l-login" name="login" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Например, manager" value="<?= e($loginValue) ?>" required<?= $loginValue === '' ? ' autofocus' : '' ?>>
      </div>

      <div class="field field-password<?= $error ? ' has-error' : '' ?>" id="field-password">
        <label for="l-password">Пароль</label>
        <input id="l-password" name="password" type="password" autocomplete="current-password" placeholder="Введите пароль" required<?= $loginValue !== '' ? ' autofocus' : '' ?>>
        <button type="button" class="pass-toggle" id="pass-toggle" aria-label="Показать пароль" aria-pressed="false">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M4 4l16 16"/></svg>
        </button>
      </div>

      <p class="form-status" id="login-status" role="alert"><?= e($error) ?></p>

      <button type="submit" class="btn btn-primary btn-submit">
        <span>Войти</span>
        <span aria-hidden="true">→</span>
      </button>
    </form>

    <a class="login-back" href="../">← Вернуться на сайт</a>
  </main>
</div>

<script src="../assets/js/i18n.js?v=7"></script>
<script src="../assets/js/login.js?v=2"></script>
</body>
</html>
