<?php
// Выход из панели. Только POST с CSRF-токеном, чтобы чужая страница не могла «выкинуть» сотрудника.
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && csrf_valid($_POST['csrf'] ?? null)) {
    logout_employee();
}
redirect('login.php');
