<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    set_flash('info', 'Ви вже увійшли в акаунт.');
    redirect('index.php');
}

$errors = [];
$login = '';
$password = '';
$passwordConfirm = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $login = mb_substr(post_str('login'), 0, 50);
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($login === '') {
        $errors['login'] = 'Введіть логін.';
    } elseif (preg_match('/^[a-zA-Z0-9_]{3,30}$/', $login) !== 1) {
        $errors['login'] = 'Логін: 3–30 символів, лише латинські літери, цифри та підкреслення.';
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE login = ? LIMIT 1');
        $stmt->bind_param('s', $login);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existing) {
            $errors['login'] = 'Користувач з таким логіном уже існує.';
        }
    }

    if ($password === '') {
        $errors['password'] = 'Введіть пароль.';
    } elseif (mb_strlen($password) < 6) {
        $errors['password'] = 'Пароль має містити щонайменше 6 символів.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Пароль не може бути довшим за 72 байти.';
    }

    if ($passwordConfirm === '') {
        $errors['password_confirm'] = 'Повторіть пароль.';
    } elseif ($password !== $passwordConfirm) {
        $errors['password_confirm'] = 'Паролі не збігаються.';
    }

    if ($errors === []) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = db()->prepare("INSERT INTO users (login, password_hash, role) VALUES (?, ?, 'user')");
        $stmt->bind_param('ss', $login, $hash);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Реєстрація успішна! Тепер увійдіть зі своїм логіном і паролем.');
        redirect('login.php?login=' . urlencode($login));
    }
}

$pageTitle = 'Реєстрація';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-layout">
    <aside class="auth-aside">
        <span class="eyebrow">Новий читач</span>
        <h1>Приєднуйтесь до спільноти</h1>
        <p>Зареєстрований користувач може залишати коментарі до книг. Усі коментарі проходять модерацію, тому обговорення залишаються ввічливими та змістовними.</p>
        <ul class="feature-list">
            <li>Особистий акаунт із безпечним хешуванням пароля</li>
            <li>Коментарі до будь-якої книги каталогу</li>
            <li>Доступ до повної інформації про видання</li>
        </ul>
    </aside>

    <section class="auth-card card">
        <h2>Створити акаунт</h2>
        <p class="muted">Уже маєте акаунт? <a href="<?= e(url('login.php')) ?>">Увійдіть</a>.</p>

        <form method="post" action="<?= e(url('register.php')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="form-field">
                <label for="login">Логін</label>
                <input class="input<?= invalid_class($errors, 'login') ?>" type="text" id="login" name="login" value="<?= e($login) ?>" autocomplete="username" maxlength="30" required>
                <?= field_error($errors, 'login') ?>
                <span class="field-hint">3–30 символів: латинські літери, цифри, підкреслення.</span>
            </div>

            <div class="form-field">
                <label for="password">Пароль</label>
                <input class="input<?= invalid_class($errors, 'password') ?>" type="password" id="password" name="password" autocomplete="new-password" minlength="6" required>
                <?= field_error($errors, 'password') ?>
            </div>

            <div class="form-field">
                <label for="password_confirm">Повторіть пароль</label>
                <input class="input<?= invalid_class($errors, 'password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" minlength="6" required>
                <?= field_error($errors, 'password_confirm') ?>
            </div>

            <button class="btn btn-primary btn-block" type="submit">Зареєструватися</button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
