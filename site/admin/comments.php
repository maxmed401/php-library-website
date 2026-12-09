<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$allowedStatuses = ['pending', 'approved', 'all'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $action = post_str('action');
    $commentId = post_int('id');
    $returnStatus = post_str('status', 'pending');
    if (!in_array($returnStatus, $allowedStatuses, true)) {
        $returnStatus = 'pending';
    }

    if ($commentId <= 0) {
        set_flash('error', 'Не вказано коментар.');
        redirect('admin/comments.php?status=' . $returnStatus);
    }

    if ($action === 'approve') {
        $stmt = db()->prepare("UPDATE comments SET status = 'approved' WHERE id = ?");
        $stmt->bind_param('i', $commentId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected > 0) {
            set_flash('success', 'Коментар схвалено й опубліковано.');
        } else {
            set_flash('info', 'Коментар не знайдено або він уже схвалений.');
        }
    } elseif ($action === 'delete') {
        $stmt = db()->prepare('DELETE FROM comments WHERE id = ?');
        $stmt->bind_param('i', $commentId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected > 0) {
            set_flash('success', 'Коментар видалено.');
        } else {
            set_flash('error', 'Коментар не знайдено.');
        }
    } else {
        set_flash('error', 'Невідома дія.');
    }

    redirect('admin/comments.php?status=' . $returnStatus);
}

$status = get_str('status', 'pending');
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'pending';
}

$counts = ['pending' => 0, 'approved' => 0, 'all' => 0];
$countResult = db_fetch_all('SELECT status, COUNT(*) AS total FROM comments GROUP BY status');
foreach ($countResult as $row) {
    $counts[$row['status']] = (int) $row['total'];
    $counts['all'] += (int) $row['total'];
}

$sql = "SELECT c.id, c.text, c.status, c.created_at, u.login, b.id AS book_id, b.title AS book_title
        FROM comments c
        JOIN users u ON u.id = c.user_id
        JOIN books b ON b.id = c.book_id";
$params = [];
$types = '';

if ($status !== 'all') {
    $sql .= ' WHERE c.status = ?';
    $params[] = $status;
    $types = 's';
}

$sql .= ' ORDER BY c.created_at DESC, c.id DESC LIMIT 100';

$stmt = db()->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Модерація коментарів';
require __DIR__ . '/../includes/header.php';
?>

<div class="admin-head">
    <div>
        <span class="eyebrow">Адміністративна панель</span>
        <h1>Модерація коментарів</h1>
        <p class="muted">Схвалюйте змістовні коментарі та видаляйте недоречні. На сайті показуються лише схвалені.</p>
    </div>
    <div class="admin-actions">
        <a class="btn btn-ghost" href="<?= e(url('admin/index.php')) ?>">← До книг</a>
    </div>
</div>

<nav class="tabs" aria-label="Фільтр коментарів">
    <a class="tab<?= $status === 'pending' ? ' active' : '' ?>" href="<?= e(url('admin/comments.php?status=pending')) ?>">
        На модерації <span class="count-badge"><?= $counts['pending'] ?></span>
    </a>
    <a class="tab<?= $status === 'approved' ? ' active' : '' ?>" href="<?= e(url('admin/comments.php?status=approved')) ?>">
        Схвалені <span class="count-badge"><?= $counts['approved'] ?></span>
    </a>
    <a class="tab<?= $status === 'all' ? ' active' : '' ?>" href="<?= e(url('admin/comments.php?status=all')) ?>">
        Усі <span class="count-badge"><?= $counts['all'] ?></span>
    </a>
</nav>

<?php if ($comments === []): ?>
    <div class="empty-state card">
        <div class="empty-icon">💬</div>
        <h2>Коментарів немає</h2>
        <p><?= $status === 'pending' ? 'Усі коментарі вже переглянуто — черга модерації порожня.' : 'У цій категорії поки що немає коментарів.' ?></p>
        <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">До каталогу</a>
    </div>
<?php else: ?>
    <div class="moderation-list">
        <?php foreach ($comments as $comment): ?>
            <article class="comment moderation-card card">
                <div class="comment-avatar" aria-hidden="true"><?= e(mb_substr($comment['login'], 0, 1)) ?></div>
                <div class="comment-body">
                    <div class="comment-head">
                        <strong><?= e($comment['login']) ?></strong>
                        <time datetime="<?= e($comment['created_at']) ?>"><?= e(format_date($comment['created_at'])) ?></time>
                        <span class="status-badge <?= $comment['status'] === 'approved' ? 'approved' : 'pending' ?>"><?= $comment['status'] === 'approved' ? 'схвалено' : 'на модерації' ?></span>
                    </div>

                    <p class="moderation-book">
                        до книги:
                        <a href="<?= e(url('book.php?id=' . (int) $comment['book_id'])) ?>">«<?= e($comment['book_title']) ?>»</a>
                    </p>

                    <p class="moderation-text"><?= nl2br(e($comment['text'])) ?></p>

                    <div class="row-actions moderation-actions">
                        <?php if ($comment['status'] === 'pending'): ?>
                            <form method="post" action="<?= e(url('admin/comments.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="id" value="<?= (int) $comment['id'] ?>">
                                <input type="hidden" name="status" value="<?= e($status) ?>">
                                <button class="btn btn-primary btn-sm" type="submit">✓ Схвалити</button>
                            </form>
                        <?php endif; ?>

                        <form method="post" action="<?= e(url('admin/comments.php')) ?>" onsubmit="return confirm('Видалити цей коментар назавжди?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $comment['id'] ?>">
                            <input type="hidden" name="status" value="<?= e($status) ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Видалити</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
