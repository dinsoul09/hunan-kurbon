<?php
// /admin/ → список заявок (или вход, если сотрудник не вошёл)
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';

redirect(current_employee() ? 'requests.php' : 'login.php');
