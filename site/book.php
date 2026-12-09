<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$bookId = get_int('id');
if ($bookId <= 0) {
    abort_page(404, 'Книгу не знайдено', 'Невірний ідентифікатор книги.');
}

$stmt = db()->prepare(
    'SELECT b.*, a.name AS author_name, a.bio AS author_bio,
            g.name AS genre_name, p.name AS publisher_name, p.city AS publisher_city
     FROM books b
     JOIN authors a ON a.id = b.author_id
     JOIN genres g ON g.id = b.genre_id
     JOIN publishers p ON p.id = b.publisher_id
     WHERE b.id = ? LIMIT 1'
);
$stmt->bind_param('i', $bookId);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$book) {
    abort_page(404, 'Книгу не знайдено', 'Книги з таким ідентифікатором не існує або її видалено.');
}

$user = current_user();
$commentError = '';
$commentText = '';

/* ------------------------- Додавання коментаря ------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user === null) {
        set_flash('error', 'Щоб залишити коментар, увійдіть до акаунта.');
        redirect('login.php?next=' . urlencode('book.php?id=' . $bookId));
    }

    require_csrf();

    $commentText = post_str('text');
    $length = mb_strlen($commentText);

    if ($length < 5) {
        $commentError = 'Коментар має містити щонайменше 5 символів.';
    } elseif ($length > MAX_COMMENT_LENGTH) {
        $commentError = 'Коментар не може бути довшим за ' . MAX_COMMENT_LENGTH . ' символів.';
    } else {
        $insert = db()->prepare("INSERT INTO comments (book_id, user_id, text, status) VALUES (?, ?, ?, 'pending')");
        $insert->bind_param('iis', $bookId, $user['id'], $commentText);
        $insert->execute();
        $insert->close();

        set_flash('success', 'Дякуємо! Коментар надіслано на модерацію — він з\'явиться після схвалення адміністратором.');
        redirect('book.php?id=' . $bookId);
    }
}

/* ------------------------- Схвалені коментарі ------------------------- */

$stmt = db()->prepare(
    "SELECT c.id, c.text, c.created_at, u.login
     FROM comments c
     JOIN users u ON u.id = c.user_id
     WHERE c.book_id = ? AND c.status = 'approved'
     ORDER BY c.created_at DESC, c.id DESC
     LIMIT 50"
);
$stmt->bind_param('i', $bookId);
$stmt->execute();
$comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* ------------------------- Схожі книги ------------------------- */

$similarSql = 'SELECT b.*, a.name AS author_name, g.name AS genre_name
    FROM books b
    JOIN authors a ON a.id = b.author_id
    JOIN genres g ON g.id = b.genre_id
    WHERE b.genre_id = ? AND b.id <> ?
    ORDER BY b.year DESC, b.title ASC
    LIMIT 4';
$stmt = db()->prepare($similarSql);
$stmt->bind_param('ii', $book['genre_id'], $bookId);
$stmt->execute();
$similar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if ($similar === []) {
    $stmt = db()->prepare(
        'SELECT b.*, a.name AS author_name, g.name AS genre_name
         FROM books b
         JOIN authors a ON a.id = b.author_id
         JOIN genres g ON g.id = b.genre_id
         WHERE b.author_id = ? AND b.id <> ?
         ORDER BY b.year DESC, b.title ASC
         LIMIT 4'
    );
    $stmt->bind_param('ii', $book['author_id'], $bookId);
    $stmt->execute();
    $similar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$pageTitle = $book['title'];
$metaDescription = excerpt($book['description'], 160);

require __DIR__ . '/includes/header.php';
?>

<nav class="breadcrumbs" aria-label="Навігаційний ланцюжок">
    <a href="<?= e(url('index.php')) ?>">Каталог</a>
    <span aria-hidden="true">/</span>
    <a href="<?= e(url('index.php?genre=' . (int) $book['genre_id'])) ?>"><?= e($book['genre_name']) ?></a>
    <span aria-hidden="true">/</span>
    <span><?= e($book['title']) ?></span>
</nav>

<article class="book-detail card">
    <div class="book-detail-cover">
        <?= book_cover($book, 'cover-large') ?>
    </div>

    <div class="book-detail-info">
        <div class="book-tags">
            <a class="genre-tag" href="<?= e(url('index.php?genre=' . (int) $book['genre_id'])) ?>"><?= e($book['genre_name']) ?></a>
            <span class="year-tag"><?= (int) $book['year'] ?></span>
        </div>
        <h1><?= e($book['title']) ?></h1>
        <p class="book-detail-author">
            <span class="muted">Автор:</span>
            <a href="<?= e(url('index.php?author=' . (int) $book['author_id'])) ?>"><?= e($book['author_name']) ?></a>
        </p>
        <p class="book-detail-description"><?= nl2br(e($book['description'] ?? '')) ?></p>

        <dl class="book-specs">
            <div>
                <dt>Видавництво</dt>
                <dd><a href="<?= e(url('index.php?publisher=' . (int) $book['publisher_id'])) ?>"><?= e($book['publisher_name']) ?></a><?php if (!empty($book['publisher_city'])): ?>, <?= e($book['publisher_city']) ?><?php endif; ?></dd>
            </div>
            <div>
                <dt>Рік видання</dt>
                <dd><?= (int) $book['year'] ?></dd>
            </div>
            <div>
                <dt>Кількість сторінок</dt>
                <dd><?= (int) $book['pages'] ?></dd>
            </div>
            <div>
                <dt>Додано до каталогу</dt>
                <dd><?= e(format_date($book['created_at'])) ?></dd>
            </div>
        </dl>

        <div class="book-price-row">
            <div>
                <span class="price price-large"><?= e(format_price($book['price'])) ?></span>
                <span class="price-note">ціна в каталозі</span>
            </div>
            <a class="btn btn-ghost" href="<?= e(url('index.php')) ?>">← До каталогу</a>
        </div>
    </div>
</article>

<section class="comments-section" id="comments">
    <div class="section-head">
        <h2>Коментарі <span class="count-badge"><?= count($comments) ?></span></h2>
        <p class="muted">Показуються лише схвалені адміністратором коментарі.</p>
    </div>

    <?php if ($comments === []): ?>
        <div class="empty-state card small">
            <div class="empty-icon">💬</div>
            <p>Поки що коментарів немає. Будьте першим!</p>
        </div>
    <?php else: ?>
        <div class="comment-list">
            <?php foreach ($comments as $comment): ?>
                <article class="comment card">
                    <div class="comment-avatar" aria-hidden="true"><?= e(mb_substr($comment['login'], 0, 1)) ?></div>
                    <div class="comment-body">
                        <div class="comment-head">
                            <strong><?= e($comment['login']) ?></strong>
                            <time datetime="<?= e($comment['created_at']) ?>"><?= e(format_date($comment['created_at'])) ?></time>
                            <span class="status-badge approved">схвалено</span>
                        </div>
                        <p><?= nl2br(e($comment['text'])) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($user !== null): ?>
        <div class="comment-form-card card">
            <h3>Залишити коментар</h3>
            <p class="muted">Коментар з'явиться на сторінці після перевірки адміністратором.</p>

            <?php if ($commentError !== ''): ?>
                <div class="flash flash-error"><span class="flash-icon">!</span><span><?= e($commentError) ?></span></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('book.php?id=' . $bookId)) ?>" class="comment-form">
                <?= csrf_field() ?>
                <label class="sr-only" for="text">Текст коментаря</label>
                <textarea id="text" name="text" rows="4" minlength="5" maxlength="<?= MAX_COMMENT_LENGTH ?>" required placeholder="Поділіться враженнями про книгу…"><?= e($commentText) ?></textarea>
                <div class="form-actions">
                    <span class="muted small">Від імені <strong><?= e($user['login']) ?></strong></span>
                    <button class="btn btn-primary" type="submit">Надіслати на модерацію</button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="comment-form-card card login-prompt">
            <h3>Хочете залишити коментар?</h3>
            <p>Увійдіть до акаунта або зареєструйтеся — це займе кілька секунд.</p>
            <div class="form-actions">
                <a class="btn btn-primary" href="<?= e(url('login.php?next=' . urlencode('book.php?id=' . $bookId))) ?>">Увійти</a>
                <a class="btn btn-ghost" href="<?= e(url('register.php')) ?>">Реєстрація</a>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php if ($similar !== []): ?>
    <section class="similar-section">
        <div class="section-head">
            <h2>Схожі книги</h2>
            <p class="muted">Інші видання, які можуть вас зацікавити.</p>
        </div>
        <div class="book-grid book-grid-small">
            <?php foreach ($similar as $item): ?>
                <article class="book-card">
                    <a class="book-cover-link" href="<?= e(url('book.php?id=' . (int) $item['id'])) ?>" tabindex="-1" aria-hidden="true">
                        <?= book_cover($item) ?>
                    </a>
                    <div class="book-card-body">
                        <span class="genre-tag"><?= e($item['genre_name']) ?></span>
                        <h3 class="book-title"><a href="<?= e(url('book.php?id=' . (int) $item['id'])) ?>"><?= e($item['title']) ?></a></h3>
                        <p class="book-author"><?= e($item['author_name']) ?></p>
                        <div class="book-card-footer">
                            <span class="price"><?= e(format_price($item['price'])) ?></span>
                            <a class="btn btn-ghost btn-sm" href="<?= e(url('book.php?id=' . (int) $item['id'])) ?>">Детальніше</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
