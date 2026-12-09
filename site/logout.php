<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

require_csrf();
logout_user();

// Нова сесія — лише для flash-повідомлення після виходу.
session_set_cookie_params([
    'lifetime' => 0,
    'path' => BASE_URL !== '' ? BASE_URL . '/' : '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
set_flash('success', 'Ви вийшли з акаунта.');

redirect('index.php');
