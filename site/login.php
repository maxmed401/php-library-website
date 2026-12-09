<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$next = safe_next($_POST['next'] ?? $_GET['next'] ?? '', '');

if (is_logged_in()) {
    redirect($next !== '' ? $next : (is_admin() ? 'admin/index.php' : 'index.php'));
}

$error = '';
$login = get_str('login');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $login = mb_substr(post_str('login'), 0, 50);
    $password = (string) ($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Заповніть логін і пароль.';
    } else {
        $stmt = db()->prepare('SELECT id, login, password_hash, role FROM users WHERE login = ? LIMIT 1');
        $stmt->bind_param('s', $login);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password_hash'])) {
            login_user((int) $user['id']);
            set_flash('success', 'Вітаємо, ' . $user['login'] . '! Ви успішно увійшли.');

            if ($next !== '') {
                redirect($next);
            }

            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
        }

        $error = 'Невірний логін або пароль.';
    }
}

$pageTitle = 'Вхід';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-layout">
    <aside class="auth-aside">
        <span class="eyebrow">З поверненням</span>
        <h1>Увійдіть до бібліотеки</h1>
        <p>Авторизація відкриває можливість коментувати книги. Адміністратор отримує доступ до керування каталогом і модерації коментарів.</p>

        <div class="demo-box">
            <h3>Тестові акаунти</h3>
            <div class="demo-row"><span>Адміністратор</span><code>admin / admin123</code></div>
            <div class="demo-row"><span>Користувач</span><code>user / user123</code></div>
        </div>
    </aside>

    <section class="auth-card card">
        <h2>Вхід</h2>
        <p class="muted">Немає акаунта? <a href="<?= e(url('register.php')) ?>">Зареєструйтеся</a>.</p>

        <?php if ($error !== ''): ?>
            <div class="flash flash-error"><span class="flash-icon">!</span><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('login.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="form-field">
                <label for="login">Логін</label>
                <input class="input" type="text" id="login" name="login" value="<?= e($login) ?>" autocomplete="username" required autofocus>
            </div>

            <div class="form-field">
                <label for="password">Пароль</label>
                <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
            </div>

            <button class="btn btn-primary btn-block" type="submit">Увійти</button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
