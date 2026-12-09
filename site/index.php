<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

/* ----------------------------- Параметри ----------------------------- */

$q = mb_substr(get_str('q'), 0, 100);
$genre = max(0, get_int('genre'));
$author = max(0, get_int('author'));
$publisher = max(0, get_int('publisher'));

$yearMin = get_int('year_min');
$yearMax = get_int('year_max');
$yearMin = ($yearMin >= MIN_YEAR && $yearMin <= MAX_YEAR) ? $yearMin : 0;
$yearMax = ($yearMax >= MIN_YEAR && $yearMax <= MAX_YEAR) ? $yearMax : 0;
if ($yearMin > 0 && $yearMax > 0 && $yearMin > $yearMax) {
    [$yearMin, $yearMax] = [$yearMax, $yearMin];
}

$sort = get_str('sort', 'title');
if (!in_array($sort, ['title', 'year', 'price'], true)) {
    $sort = 'title';
}
$dir = strtolower(get_str('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

$page = max(1, get_int('page', 1));

$baseParams = [];
if ($q !== '') {
    $baseParams['q'] = $q;
}
if ($genre > 0) {
    $baseParams['genre'] = $genre;
}
if ($author > 0) {
    $baseParams['author'] = $author;
}
if ($publisher > 0) {
    $baseParams['publisher'] = $publisher;
}
if ($yearMin > 0) {
    $baseParams['year_min'] = $yearMin;
}
if ($yearMax > 0) {
    $baseParams['year_max'] = $yearMax;
}

$catalogParams = $baseParams;
$catalogParams['sort'] = $sort;
$catalogParams['dir'] = $dir;

/* ----------------------------- Запит ----------------------------- */

$where = [];
$types = '';
$params = [];

if ($q !== '') {
    $where[] = '(b.title LIKE ? OR a.name LIKE ? OR p.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
    $types .= 'sss';
}
if ($genre > 0) {
    $where[] = 'b.genre_id = ?';
    $params[] = $genre;
    $types .= 'i';
}
if ($author > 0) {
    $where[] = 'b.author_id = ?';
    $params[] = $author;
    $types .= 'i';
}
if ($publisher > 0) {
    $where[] = 'b.publisher_id = ?';
    $params[] = $publisher;
    $types .= 'i';
}
if ($yearMin > 0) {
    $where[] = 'b.year >= ?';
    $params[] = $yearMin;
    $types .= 'i';
}
if ($yearMax > 0) {
    $where[] = 'b.year <= ?';
    $params[] = $yearMax;
    $types .= 'i';
}

$whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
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

$totalPages = max(1, (int) ceil($totalBooks / BOOKS_PER_PAGE));
$page = min($page, $totalPages);
$offset = ($page - 1) * BOOKS_PER_PAGE;

$orderColumns = ['title' => 'b.title', 'year' => 'b.year', 'price' => 'b.price'];
$orderBy = $orderColumns[$sort];

$sql = 'SELECT b.*, a.name AS author_name, g.name AS genre_name, p.name AS publisher_name'
    . $fromSql . $whereSql
    . ' ORDER BY ' . $orderBy . ' ' . strtoupper($dir) . ', b.id ASC'
    . ' LIMIT ? OFFSET ?';

$stmt = db()->prepare($sql);
$queryTypes = $types . 'ii';
$queryParams = array_merge($params, [BOOKS_PER_PAGE, $offset]);
$stmt->bind_param($queryTypes, ...$queryParams);
$stmt->execute();
$books = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* ----------------------------- Довідники ----------------------------- */

$genres = db_fetch_all('SELECT id, name FROM genres ORDER BY name');
$authors = db_fetch_all('SELECT id, name FROM authors ORDER BY name');
$publishers = db_fetch_all('SELECT id, name FROM publishers ORDER BY name');

$stats = db_fetch_one('SELECT
        (SELECT COUNT(*) FROM books) AS books,
        (SELECT COUNT(*) FROM authors) AS authors,
        (SELECT COUNT(*) FROM genres) AS genres') ?? ['books' => 0, 'authors' => 0, 'genres' => 0];

$pageTitle = 'Каталог книг';

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">Онлайн-каталог</span>
        <h1>Книги, які варто прочитати</h1>
        <p>Шукайте за назвою, автором чи видавництвом, фільтруйте за жанром і роками, сортуйте за ціною чи роком видання.</p>
        <div class="hero-stats">
            <span><strong><?= (int) $stats['books'] ?></strong> книг</span>
            <span><strong><?= (int) $stats['authors'] ?></strong> авторів</span>
            <span><strong><?= (int) $stats['genres'] ?></strong> жанрів</span>
        </div>
    </div>
    <div class="hero-art" aria-hidden="true">
        <div class="hero-book hero-book-1"><span>К</span></div>
        <div class="hero-book hero-book-2"><span>Л</span></div>
        <div class="hero-book hero-book-3"><span>П</span></div>
    </div>
</section>

<section class="catalog-layout" id="catalog">
    <aside class="filters">
        <div class="filters-inner card">
            <div class="filters-head">
                <h2>Фільтри</h2>
                <a class="filters-reset" href="<?= e(url('index.php')) ?>">Скинути</a>
            </div>
            <form method="get" action="<?= e(url('index.php')) ?>" class="filter-form">
                <input type="hidden" name="sort" value="<?= e($sort) ?>">
                <input type="hidden" name="dir" value="<?= e($dir) ?>">

                <div class="filter-group">
                    <label for="q">Пошук</label>
                    <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Назва, автор, видавництво">
                </div>

                <div class="filter-group">
                    <label for="genre">Жанр</label>
                    <select id="genre" name="genre">
                        <option value="">Усі жанри</option>
                        <?php foreach ($genres as $item): ?>
                            <option value="<?= (int) $item['id'] ?>"<?= $genre === (int) $item['id'] ? ' selected' : '' ?>><?= e($item['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="author">Автор</label>
                    <select id="author" name="author">
                        <option value="">Усі автори</option>
                        <?php foreach ($authors as $item): ?>
                            <option value="<?= (int) $item['id'] ?>"<?= $author === (int) $item['id'] ? ' selected' : '' ?>><?= e($item['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="publisher">Видавництво</label>
                    <select id="publisher" name="publisher">
                        <option value="">Усі видавництва</option>
                        <?php foreach ($publishers as $item): ?>
                            <option value="<?= (int) $item['id'] ?>"<?= $publisher === (int) $item['id'] ? ' selected' : '' ?>><?= e($item['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <fieldset class="filter-group filter-years">
                    <legend>Рік видання</legend>
                    <div class="year-inputs">
                        <input type="number" name="year_min" value="<?= $yearMin > 0 ? $yearMin : '' ?>" min="<?= MIN_YEAR ?>" max="<?= MAX_YEAR ?>" placeholder="від" aria-label="Рік від">
                        <span>—</span>
                        <input type="number" name="year_max" value="<?= $yearMax > 0 ? $yearMax : '' ?>" min="<?= MIN_YEAR ?>" max="<?= MAX_YEAR ?>" placeholder="до" aria-label="Рік до">
                    </div>
                </fieldset>

                <button class="btn btn-primary btn-block" type="submit">Застосувати</button>
            </form>
        </div>
    </aside>

    <div class="catalog-content">
        <div class="catalog-toolbar">
            <p class="result-count">
                Знайдено <strong><?= $totalBooks ?></strong>
                <?= e(plural_books($totalBooks)) ?>
                <?php if ($q !== ''): ?>
                    за запитом «<span><?= e($q) ?></span>»
                <?php endif; ?>
            </p>
            <div class="sort-links">
                <span>Сортувати:</span>
                <?php
                $sortOptions = ['title' => 'Назва', 'year' => 'Рік', 'price' => 'Ціна'];
                foreach ($sortOptions as $field => $label):
                    $isActive = $sort === $field;
                    $nextDir = $isActive && $dir === 'asc' ? 'desc' : 'asc';
                    $sortUrl = url('index.php') . '?' . http_build_query(array_merge($baseParams, [
                        'sort' => $field,
                        'dir' => $nextDir,
                    ]));
                ?>
                    <a class="sort-link<?= $isActive ? ' active' : '' ?>" href="<?= e($sortUrl) ?>"<?= $isActive ? ' aria-current="true"' : '' ?>>
                        <?= e($label) ?><?php if ($isActive): ?><span class="sort-arrow"><?= $dir === 'asc' ? '↑' : '↓' ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($books === []): ?>
            <div class="empty-state card">
                <div class="empty-icon">📚</div>
                <h2>Нічого не знайдено</h2>
                <p>Спробуйте змінити умови пошуку або скинути фільтри.</p>
                <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Скинути фільтри</a>
            </div>
        <?php else: ?>
            <div class="book-grid">
                <?php foreach ($books as $book): ?>
                    <article class="book-card">
                        <a class="book-cover-link" href="<?= e(url('book.php?id=' . (int) $book['id'])) ?>" tabindex="-1" aria-hidden="true">
                            <?= book_cover($book) ?>
                        </a>
                        <div class="book-card-body">
                            <span class="genre-tag"><?= e($book['genre_name']) ?></span>
                            <h2 class="book-title">
                                <a href="<?= e(url('book.php?id=' . (int) $book['id'])) ?>"><?= e($book['title']) ?></a>
                            </h2>
                            <p class="book-author"><?= e($book['author_name']) ?></p>
                            <p class="book-desc"><?= e(excerpt($book['description'], 92)) ?></p>
                            <div class="book-card-meta">
                                <span><?= (int) $book['year'] ?></span>
                                <span><?= (int) $book['pages'] ?> с.</span>
                            </div>
                            <div class="book-card-footer">
                                <span class="price"><?= e(format_price($book['price'])) ?></span>
                                <a class="btn btn-ghost btn-sm" href="<?= e(url('book.php?id=' . (int) $book['id'])) ?>">Детальніше</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?= pagination($page, $totalPages, $catalogParams, 'index.php') ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
