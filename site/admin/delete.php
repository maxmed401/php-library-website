<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    abort_page(405, 'Метод не дозволено', 'Видалення книги доступне лише через POST-запит із підтвердженням.');
}

require_csrf();

$bookId = post_int('id');
if ($bookId <= 0) {
    set_flash('error', 'Не вказано книгу для видалення.');
    redirect('admin/index.php');
}

$stmt = db()->prepare('SELECT title FROM books WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $bookId);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$book) {
    set_flash('error', 'Книгу не знайдено — можливо, її вже видалено.');
    redirect('admin/index.php');
}

$stmt = db()->prepare('DELETE FROM books WHERE id = ?');
$stmt->bind_param('i', $bookId);
$stmt->execute();
$stmt->close();

set_flash('success', 'Книгу «' . $book['title'] . '» та пов\'язані з нею коментарі видалено.');
redirect('admin/index.php');
