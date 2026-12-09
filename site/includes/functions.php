<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/* ------------------------------------------------------------------
 *  Сесія
 * ------------------------------------------------------------------ */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL !== '' ? BASE_URL . '/' : '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ------------------------------------------------------------------
 *  Базові хелпери
 * ------------------------------------------------------------------ */

/**
 * Виконати SELECT через prepared statement і повернути всі рядки.
 *
 * @return array<int, array<string, mixed>>
 */
function db_fetch_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/**
 * Виконати SELECT через prepared statement і повернути один рядок.
 *
 * @return array<string, mixed>|null
 */
function db_fetch_one(string $sql, string $types = '', array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/** Безпечний вивід тексту в HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Посилання відносно кореня сайту. */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . ($path === '' ? '/' : '/' . $path);
}

/** Внутрішній редирект. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Дозволена ціль редиректу після логіну (лише відносний шлях сайту). */
function safe_next(?string $target, string $fallback = 'index.php'): string
{
    $target = trim((string) $target);

    if ($target === '' || $target[0] === '/' || $target[0] === '\\') {
        return $fallback;
    }
    if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $target) === 1 || str_contains($target, '..')) {
        return $fallback;
    }

    return $target;
}

/** Отримати рядковий GET-параметр. */
function get_str(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Отримати цілий GET-параметр. */
function get_int(string $key, int $default = 0): int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    return $value === false || $value === null ? $default : $value;
}

/** Отримати рядковий POST-параметр. */
function post_str(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Отримати цілий POST-параметр. */
function post_int(string $key, int $default = 0): int
{
    $value = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT);
    return $value === false || $value === null ? $default : $value;
}

/** Формат ціни. */
function format_price(mixed $price): string
{
    return number_format((float) $price, 2, ',', ' ') . ' ₴';
}

/** Обрізати текст для анонсу. */
function excerpt(?string $text, int $limit = 150): string
{
    $text = trim((string) preg_replace('/\s+/u', ' ', (string) $text));

    if (mb_strlen($text) <= $limit) {
        return $text;
    }

    return rtrim(mb_substr($text, 0, $limit)) . '…';
}

/** Українське відмінювання слова «книга» для лічильників. */
function plural_books(int $count): string
{
    $lastTwo = $count % 100;
    $lastOne = $count % 10;

    if ($lastOne === 1 && $lastTwo !== 11) {
        return 'книгу';
    }
    if ($lastOne >= 2 && $lastOne <= 4 && ($lastTwo < 12 || $lastTwo > 14)) {
        return 'книги';
    }

    return 'книг';
}

/** Дата у форматі дд.мм.рррр. */
function format_date(?string $datetime): string
{
    $timestamp = $datetime ? strtotime($datetime) : false;
    return $timestamp ? date('d.m.Y', $timestamp) : '';
}

/** HTML-обкладинка книги (градієнтна заглушка або зображення). */
function book_cover(array $book, string $extraClass = ''): string
{
    $id = (int) ($book['id'] ?? 0);
    $title = (string) ($book['title'] ?? '');
    $cover = trim((string) ($book['cover'] ?? ''));
    $class = 'book-cover cover-' . (($id - 1) % 6 + 1);
    if ($extraClass !== '') {
        $class .= ' ' . $extraClass;
    }

    if ($cover !== '') {
        return '<div class="' . e($class) . '">'
            . '<img src="' . e($cover) . '" alt="Обкладинка книги «' . e($title) . '»" loading="lazy">'
            . '</div>';
    }

    $letter = mb_substr($title !== '' ? $title : '?', 0, 1);
    $shortTitle = mb_strimwidth($title, 0, 34, '…', 'UTF-8');

    return '<div class="' . e($class) . '" aria-hidden="true">'
        . '<span class="cover-spine"></span>'
        . '<span class="cover-letter">' . e($letter) . '</span>'
        . '<span class="cover-title">' . e($shortTitle) . '</span>'
        . '</div>';
}

/* ------------------------------------------------------------------
 *  Flash-повідомлення
 * ------------------------------------------------------------------ */

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int, array{type: string, message: string}> */
function pull_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($flashes) ? $flashes : [];
}

/* ------------------------------------------------------------------
 *  CSRF
 * ------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    return is_string($token)
        && $token !== ''
        && !empty($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(): void
{
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        abort_page(403, 'Доступ заборонено', 'Недійсний CSRF-токен. Оновіть сторінку та спробуйте ще раз.');
    }
}

/* ------------------------------------------------------------------
 *  Авторизація
 * ------------------------------------------------------------------ */

/** @return array{id: int, login: string, role: string, created_at: string}|null */
function current_user(): ?array
{
    static $cached = false;

    if ($cached !== false) {
        return $cached;
    }

    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        return $cached = null;
    }

    $stmt = db()->prepare('SELECT id, login, role, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        unset($_SESSION['user_id']);
        return $cached = null;
    }

    $user['id'] = (int) $user['id'];

    return $cached = $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax',
        ]);
    }

    session_destroy();
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Спочатку увійдіть до акаунта.');
        $next = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
        redirect('login.php?next=' . urlencode($next));
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        if (is_logged_in()) {
            set_flash('error', 'Ця сторінка доступна лише адміністратору.');
        } else {
            set_flash('error', 'Спочатку увійдіть як адміністратор.');
        }
        redirect('login.php');
    }
}

/* ------------------------------------------------------------------
 *  Помилки / сторінки
 * ------------------------------------------------------------------ */

function abort_page(int $code, string $title, string $message): never
{
    http_response_code($code);
    $pageTitle = $title;
    require __DIR__ . '/header.php';

    echo '<section class="empty-state card">';
    echo '<div class="empty-icon">' . ($code === 404 ? '🔍' : '⛔') . '</div>';
    echo '<h1>' . e($title) . '</h1>';
    echo '<p>' . e($message) . '</p>';
    echo '<a class="btn btn-primary" href="' . e(url('index.php')) . '">Повернутися до каталогу</a>';
    echo '</section>';

    require __DIR__ . '/footer.php';
    exit;
}

/* ------------------------------------------------------------------
 *  Форми
 * ------------------------------------------------------------------ */

/** @param array<string, string> $errors */
function field_error(array $errors, string $key): string
{
    return isset($errors[$key])
        ? '<span class="field-error" id="err-' . e($key) . '">' . e($errors[$key]) . '</span>'
        : '';
}

/** @param array<string, string> $errors */
function invalid_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}

/* ------------------------------------------------------------------
 *  Пагінація
 * ------------------------------------------------------------------ */

function pagination(int $page, int $totalPages, array $params = [], string $path = 'index.php'): string
{
    if ($totalPages <= 1) {
        return '';
    }

    $link = static function (int $target) use ($params, $path): string {
        $query = $params;
        $query['page'] = $target;
        $queryString = http_build_query($query);

        return url($path) . ($queryString !== '' ? '?' . $queryString : '');
    };

    $html = '<nav class="pagination" aria-label="Навігація сторінками">';

    if ($page > 1) {
        $html .= '<a class="page-link page-arrow" href="' . e($link($page - 1)) . '" aria-label="Попередня сторінка">‹</a>';
    } else {
        $html .= '<span class="page-link page-arrow disabled" aria-hidden="true">‹</span>';
    }

    $pages = [];
    if ($totalPages <= 7) {
        $pages = range(1, $totalPages);
    } else {
        $pages[] = 1;
        if ($page > 3) {
            $pages[] = '…';
        }
        foreach (range(max(2, $page - 1), min($totalPages - 1, $page + 1)) as $number) {
            $pages[] = $number;
        }
        if ($page < $totalPages - 2) {
            $pages[] = '…';
        }
        $pages[] = $totalPages;
    }

    foreach ($pages as $number) {
        if ($number === '…') {
            $html .= '<span class="page-dots">…</span>';
        } elseif ($number === $page) {
            $html .= '<span class="page-link active" aria-current="page">' . $number . '</span>';
        } else {
            $html .= '<a class="page-link" href="' . e($link((int) $number)) . '">' . $number . '</a>';
        }
    }

    if ($page < $totalPages) {
        $html .= '<a class="page-link page-arrow" href="' . e($link($page + 1)) . '" aria-label="Наступна сторінка">›</a>';
    } else {
        $html .= '<span class="page-link page-arrow disabled" aria-hidden="true">›</span>';
    }

    return $html . '</nav>';
}
