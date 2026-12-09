<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$q = mb_substr(get_str('q'), 0, 100);
$page = max(1, get_int('page', 1));

$whereSql = '';
$types = '';
$params = [];

if ($q !== '') {
    $whereSql = ' WHERE (b.title LIKE ? OR a.name LIKE ? OR p.name LIKE ?)';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like];
    $types = 'sss';
}

$fromSql = ' FROM books b
    JOIN authors a ON a.id = b.author_id
    JOIN genres g ON g.id = b.genre_id
    JOIN publishers p ON p.id = b.publisher_id';

$countStmt = db()->prepare('SELECT COUNT(*) AS total' . $fromSql . $whereSql);
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalBooks = (int) ($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
$countStmt->close();

$totalPages = max(1, (int) ceil($totalBooks / ADMIN_BOOKS_PER_PAGE));
$page = min($page, $totalPages);
$offset = ($page - 1) * ADMIN_BOOKS_PER_PAGE;

$sql = 'SELECT b.*, a.name AS author_name, g.name AS genre_name, p.name AS publisher_name,
        (SELECT COUNT(*) FROM comments c WHERE c.book_id = b.id) AS comments_count,
        (SELECT COUNT(*) FROM comments c WHERE c.book_id = b.id AND c.status = \'pending\') AS pending_count'
    . $fromSql . $whereSql
    . ' ORDER BY b.created_at DESC, b.id DESC LIMIT ? OFFSET ?';

$stmt = db()->prepare($sql);
$queryParams = array_merge($params, [ADMIN_BOOKS_PER_PAGE, $offset]);
$stmt->bind_param($types . 'ii', ...$queryParams);
$stmt->execute();
$books = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pendingTotal = (int) (db_fetch_one("SELECT COUNT(*) AS total FROM comments WHERE status = 'pending'")['total'] ?? 0);

$listParams = $q !== '' ? ['q' => $q] : [];

$pageTitle = 'Керування книгами';
require __DIR__ . '/../includes/header.php';
?>

<div class="admin-head">
    <div>
        <span class="eyebrow">Адміністративна панель</span>
        <h1>Керування книгами</h1>
        <p class="muted">Усього книг у каталозі: <strong><?= $totalBooks ?></strong></p>
    </div>
    <div class="admin-actions">
        <a class="btn btn-ghost" href="<?= e(url('admin/comments.php')) ?>">
            Модерація коментарів
            <?php if ($pendingTotal > 0): ?><span class="count-badge"><?= $pendingTotal ?></span><?php endif; ?>
        </a>
        <a class="btn btn-primary" href="<?= e(url('admin/edit.php')) ?>">+ Додати книгу</a>
    </div>
</div>

<div class="admin-toolbar card">
    <form method="get" action="<?= e(url('admin/index.php')) ?>" class="admin-search">
        <label class="sr-only" for="q">Пошук книг</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Пошук за назвою, автором або видавництвом…">
        <button class="btn btn-primary btn-sm" type="submit">Знайти</button>
        <?php if ($q !== ''): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/index.php')) ?>">Скинути</a>
        <?php endif; ?>
    </form>
    <span class="muted small">Показано <?= count($books) ?> з <?= $totalBooks ?></span>
</div>

<?php if ($books === []): ?>
    <div class="empty-state card">
        <div class="empty-icon">📚</div>
        <h2>Книг не знайдено</h2>
        <p><?= $q !== '' ? 'Спробуйте інший пошуковий запит.' : 'Додайте першу книгу до каталогу.' ?></p>
        <a class="btn btn-primary" href="<?= e(url('admin/edit.php')) ?>">Додати книгу</a>
    </div>
<?php else: ?>
    <div class="table-card card">
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Книга</th>
                        <th scope="col">Жанр</th>
                        <th scope="col">Рік</th>
                        <th scope="col">Ціна</th>
                        <th scope="col">Коментарі</th>
                        <th scope="col" class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                        <tr>
                            <td class="muted">#<?= (int) $book['id'] ?></td>
                            <td>
                                <div class="table-book">
                                    <span class="table-cover cover-<?= ((int) $book['id'] - 1) % 6 + 1 ?>" aria-hidden="true"><?= e(mb_substr($book['title'], 0, 1)) ?></span>
                                    <div>
                                        <a class="table-title" href="<?= e(url('book.php?id=' . (int) $book['id'])) ?>"><?= e($book['title']) ?></a>
                                        <span class="table-sub"><?= e($book['author_name']) ?> · <?= e($book['publisher_name']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($book['genre_name']) ?></td>
                            <td><?= (int) $book['year'] ?></td>
                            <td class="nowrap"><?= e(format_price($book['price'])) ?></td>
                            <td>
                                <span class="muted"><?= (int) $book['comments_count'] ?></span>
                                <?php if ((int) $book['pending_count'] > 0): ?>
                                    <span class="status-badge pending" title="На модерації">+<?= (int) $book['pending_count'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/edit.php?id=' . (int) $book['id'])) ?>">Редагувати</a>
                                    <form method="post" action="<?= e(url('admin/delete.php')) ?>" onsubmit="return confirm('Видалити цю книгу? Дію не можна скасувати.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                                        <button class="btn btn-danger btn-sm" type="submit">Видалити</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?= pagination($page, $totalPages, $listParams, 'admin/index.php') ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
