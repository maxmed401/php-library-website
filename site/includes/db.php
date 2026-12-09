<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Єдине з'єднання з базою даних (mysqli), ліниве підключення.
 */
function db(): mysqli
{
    static $connection = null;

    if ($connection instanceof mysqli) {
        return $connection;
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $connection->set_charset('utf8mb4');
    } catch (Throwable $e) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        exit('Не вдалося підключитися до бази даних. Перевірте, чи запущено MariaDB/MySQL.');
    }

    return $connection;
}
