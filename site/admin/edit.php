<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$bookId = max(0, get_int('id'));
$isEdit = $bookId > 0;

$authors = db_fetch_all('SELECT id, name FROM authors ORDER BY name');
$genres = db_fetch_all('SELECT id, name FROM genres ORDER BY name');
$publishers = db_fetch_all('SELECT id, name FROM publishers ORDER BY name');

$data = [
    'title' => '',
    'author_id' => 0,
    'genre_id' => 0,
    'publisher_id' => 0,
    'year' => '',
    'pages' => '',
    'price' => '',
    'description' => '',
    'cover' => '',
];

if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM books WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $bookId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$existing) {
        abort_page(404, 'Книгу не знайдено', 'Книги з таким ідентифікатором не існує.');
    }

    $data = array_merge($data, $existing);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $data = [
        'title' => post_str('title'),
        'author_id' => post_int('author_id'),
        'genre_id' => post_int('genre_id'),
        'publisher_id' => post_int('publisher_id'),
        'year' => post_str('year'),
        'pages' => post_str('pages'),
        'price' => post_str('price'),
        'description' => post_str('description'),
        'cover' => post_str('cover'),
    ];

    $title = $data['title'];
    if ($title === '') {
        $errors['title'] = 'Введіть назву книги.';
    } elseif (mb_strlen($title) < 2) {
        $errors['title'] = 'Назва має містити щонайменше 2 символи.';
    } elseif (mb_strlen($title) > 255) {
        $errors['title'] = 'Назва не може бути довшою за 255 символів.';
    }

    $authorIds = array_map('intval', array_column($authors, 'id'));
    $genreIds = array_map('intval', array_column($genres, 'id'));
    $publisherIds = array_map('intval', array_column($publishers, 'id'));

    if (!in_array($data['author_id'], $authorIds, true)) {
        $errors['author_id'] = 'Оберіть автора зі списку.';
    }
    if (!in_array($data['genre_id'], $genreIds, true)) {
        $errors['genre_id'] = 'Оберіть жанр зі списку.';
    }
    if (!in_array($data['publisher_id'], $publisherIds, true)) {
        $errors['publisher_id'] = 'Оберіть видавництво зі списку.';
    }

    $year = (int) $data['year'];
    if ($data['year'] === '' || !ctype_digit($data['year'])) {
        $errors['year'] = 'Рік має бути цілим числом.';
    } elseif ($year < MIN_YEAR || $year > MAX_YEAR) {
        $errors['year'] = 'Рік має бути в діапазоні ' . MIN_YEAR . '–' . MAX_YEAR . '.';
    }

    $pages = (int) $data['pages'];
    if ($data['pages'] === '' || !ctype_digit($data['pages'])) {
        $errors['pages'] = 'Кількість сторінок має бути цілим числом.';
    } elseif ($pages < 1 || $pages > 10000) {
        $errors['pages'] = 'Кількість сторінок має бути від 1 до 10 000.';
    }

    $priceRaw = str_replace(',', '.', $data['price']);
    $price = 0.0;
    if ($priceRaw === '' || !is_numeric($priceRaw)) {
        $errors['price'] = 'Введіть коректну ціну.';
    } else {
        $price = round((float) $priceRaw, 2);
        if ($price <= 0) {
            $errors['price'] = 'Ціна має бути більшою за 0.';
        } elseif ($price > 100000) {
            $errors['price'] = 'Ціна виглядає нереально високою (максимум 100 000 ₴).';
        }
    }

    if (mb_strlen($data['description']) > 5000) {
        $errors['description'] = 'Опис не може бути довшим за 5000 символів.';
    }

    if (mb_strlen($data['cover']) > 255) {
        $errors['cover'] = 'Адреса обкладинки занадто довга (максимум 255 символів).';
    } elseif ($data['cover'] !== '') {
        $cover = $data['cover'];
        $isUrl = preg_match('~^https?://~i', $cover) === 1;
        $isLocal = preg_match('~^(covers|images)/[A-Za-z0-9._/-]+$~', $cover) === 1;
        if (!$isUrl && !$isLocal || str_contains($cover, '..')) {
            $errors['cover'] = 'Вкажіть http(s)-адресу або шлях виду covers/назва.jpg.';
        }
    }

    if ($errors === []) {
        $description = $data['description'];
        $cover = $data['cover'];
        $authorId = (int) $data['author_id'];
        $genreId = (int) $data['genre_id'];
        $publisherId = (int) $data['publisher_id'];

        if ($isEdit) {
            $stmt = db()->prepare(
                'UPDATE books
                 SET title = ?, author_id = ?, genre_id = ?, publisher_id = ?, year = ?, pages = ?,
                     price = ?, description = ?, cover = ?
                 WHERE id = ?'
            );
            $stmt->bind_param(
                'siiiiidssi',
                $title,
                $authorId,
                $genreId,
                $publisherId,
                $year,
                $pages,
                $price,
                $description,
                $cover,
                $bookId
            );
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Книгу «' . $title . '» успішно оновлено.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO books (title, author_id, genre_id, publisher_id, year, pages, price, description, cover)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'siiiiidss',
                $title,
                $authorId,
                $genreId,
                $publisherId,
                $year,
                $pages,
                $price,
                $description,
                $cover
            );
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Книгу «' . $title . '» додано до каталогу.');
        }

        redirect('admin/index.php');
    }
}

$pageTitle = $isEdit ? 'Редагування книги' : 'Нова книга';
require __DIR__ . '/../includes/header.php';
?>

<div class="admin-head">
    <div>
        <span class="eyebrow">Адміністративна панель</span>
        <h1><?= $isEdit ? 'Редагування книги' : 'Додавання книги' ?></h1>
        <p class="muted"><?= $isEdit ? 'Змініть дані видання та збережіть зміни.' : 'Заповніть інформацію про нове видання.' ?></p>
    </div>
    <div class="admin-actions">
        <a class="btn btn-ghost" href="<?= e(url('admin/index.php')) ?>">← Назад до списку</a>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="flash flash-error" role="alert">
        <span class="flash-icon">!</span>
        <span>Виправте помилки у формі: <?= count($errors) ?> <?= count($errors) === 1 ? 'поле' : 'поля' ?> заповнено некоректно.</span>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('admin/edit.php' . ($isEdit ? '?id=' . $bookId : ''))) ?>" class="admin-form-layout" novalidate>
    <?= csrf_field() ?>

    <div class="form-main">
        <section class="card form-section">
            <h2>Основна інформація</h2>

            <div class="form-field">
                <label for="title">Назва книги <span class="required">*</span></label>
                <input class="input<?= invalid_class($errors, 'title') ?>" type="text" id="title" name="title" value="<?= e($data['title']) ?>" maxlength="255" required autofocus>
                <?= field_error($errors, 'title') ?>
            </div>

            <div class="form-grid">
                <div class="form-field">
                    <label for="author_id">Автор <span class="required">*</span></label>
                    <select class="input<?= invalid_class($errors, 'author_id') ?>" id="author_id" name="author_id" required>
                        <option value="">Оберіть автора</option>
                        <?php foreach ($authors as $author): ?>
                            <option value="<?= (int) $author['id'] ?>"<?= (int) $data['author_id'] === (int) $author['id'] ? ' selected' : '' ?>><?= e($author['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'author_id') ?>
                </div>

                <div class="form-field">
                    <label for="genre_id">Жанр <span class="required">*</span></label>
                    <select class="input<?= invalid_class($errors, 'genre_id') ?>" id="genre_id" name="genre_id" required>
                        <option value="">Оберіть жанр</option>
                        <?php foreach ($genres as $genre): ?>
                            <option value="<?= (int) $genre['id'] ?>"<?= (int) $data['genre_id'] === (int) $genre['id'] ? ' selected' : '' ?>><?= e($genre['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'genre_id') ?>
                </div>
            </div>

            <div class="form-field">
                <label for="publisher_id">Видавництво <span class="required">*</span></label>
                <select class="input<?= invalid_class($errors, 'publisher_id') ?>" id="publisher_id" name="publisher_id" required>
                    <option value="">Оберіть видавництво</option>
                    <?php foreach ($publishers as $publisher): ?>
                        <option value="<?= (int) $publisher['id'] ?>"<?= (int) $data['publisher_id'] === (int) $publisher['id'] ? ' selected' : '' ?>><?= e($publisher['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'publisher_id') ?>
            </div>
        </section>

        <section class="card form-section">
            <h2>Параметри видання</h2>

            <div class="form-grid form-grid-3">
                <div class="form-field">
                    <label for="year">Рік видання <span class="required">*</span></label>
                    <input class="input<?= invalid_class($errors, 'year') ?>" type="number" id="year" name="year" value="<?= e($data['year']) ?>" min="<?= MIN_YEAR ?>" max="<?= MAX_YEAR ?>" placeholder="<?= MIN_YEAR ?>–<?= MAX_YEAR ?>" required>
                    <?= field_error($errors, 'year') ?>
                </div>

                <div class="form-field">
                    <label for="pages">Сторінок <span class="required">*</span></label>
                    <input class="input<?= invalid_class($errors, 'pages') ?>" type="number" id="pages" name="pages" value="<?= e($data['pages']) ?>" min="1" max="10000" required>
                    <?= field_error($errors, 'pages') ?>
                </div>

                <div class="form-field">
                    <label for="price">Ціна, ₴ <span class="required">*</span></label>
                    <input class="input<?= invalid_class($errors, 'price') ?>" type="text" inputmode="decimal" id="price" name="price" value="<?= e($data['price']) ?>" placeholder="249.00" required>
                    <?= field_error($errors, 'price') ?>
                </div>
            </div>
        </section>

        <section class="card form-section">
            <h2>Опис та обкладинка</h2>

            <div class="form-field">
                <label for="description">Опис книги</label>
                <textarea class="input<?= invalid_class($errors, 'description') ?>" id="description" name="description" rows="7" maxlength="5000" placeholder="Короткий анонс, про що ця книга…"><?= e($data['description']) ?></textarea>
                <?= field_error($errors, 'description') ?>
                <span class="field-hint">Необов'язково. До 5000 символів.</span>
            </div>

            <div class="form-field">
                <label for="cover">Обкладинка</label>
                <input class="input<?= invalid_class($errors, 'cover') ?>" type="text" id="cover" name="cover" value="<?= e($data['cover']) ?>" maxlength="255" placeholder="https://… або covers/book.jpg">
                <?= field_error($errors, 'cover') ?>
                <span class="field-hint">Необов'язково. Якщо не вказано, буде показано градієнтну заглушку з першою літерою назви.</span>
            </div>
        </section>
    </div>

    <aside class="form-side">
        <div class="card form-section form-side-sticky">
            <h2>Збереження</h2>
            <p class="muted small">Поля з <span class="required">*</span> обов'язкові. Дані перевіряються на сервері.</p>
            <button class="btn btn-primary btn-block" type="submit"><?= $isEdit ? 'Зберегти зміни' : 'Додати книгу' ?></button>
            <a class="btn btn-ghost btn-block" href="<?= e(url('admin/index.php')) ?>">Скасувати</a>

            <?php if ($isEdit): ?>
                <hr>
                <a class="btn btn-ghost btn-block" href="<?= e(url('book.php?id=' . $bookId)) ?>">Переглянути на сайті</a>
            <?php endif; ?>
        </div>
    </aside>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
