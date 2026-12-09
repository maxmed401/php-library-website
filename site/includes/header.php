<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? SITE_NAME;
$metaDescription = $metaDescription ?? 'Каталог книг, авторів і видавництв. Навчальний проєкт PHP/MySQL.';
$bodyClass = $bodyClass ?? '';
$user = current_user();
$flashes = pull_flashes();

$pendingComments = 0;
if ($user !== null && $user['role'] === 'admin') {
    $pendingRow = db_fetch_one("SELECT COUNT(*) AS total FROM comments WHERE status = 'pending'");
    $pendingComments = (int) ($pendingRow['total'] ?? 0);
}

$currentScript = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
$inAdmin = str_contains($currentScript, '/admin/');

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($metaDescription) ?>">
    <title><?= e($pageTitle) ?> — <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body class="<?= e(trim('site ' . $bodyClass)) ?>">
<a class="skip-link" href="#main">Перейти до вмісту</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="Бібліотека — на головну">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15.5H6.5A2.5 2.5 0 0 0 4 21V5.5Z"/>
                    <path d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20"/>
                    <path d="M8 7h8M8 10.5h5"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>Бібліотека</strong>
                <small>каталог книг</small>
            </span>
        </a>

        <nav class="site-nav" aria-label="Головна навігація">
            <a class="nav-link<?= (!$inAdmin && basename($currentScript) === 'index.php') ? ' active' : '' ?>" href="<?= e(url('index.php')) ?>">Каталог</a>
            <?php if ($user !== null && $user['role'] === 'admin'): ?>
                <a class="nav-link<?= $inAdmin ? ' active' : '' ?>" href="<?= e(url('admin/index.php')) ?>">
                    Адмінка
                    <?php if ($pendingComments > 0): ?>
                        <span class="nav-badge" title="Коментарів на модерації"><?= $pendingComments ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        </nav>

        <div class="header-user">
            <?php if ($user !== null): ?>
                <span class="user-chip">
                    <span class="user-avatar"><?= e(mb_substr($user['login'], 0, 1)) ?></span>
                    <span class="user-name"><?= e($user['login']) ?></span>
                    <?php if ($user['role'] === 'admin'): ?>
                        <span class="role-badge">адмін</span>
                    <?php endif; ?>
                </span>
                <form class="logout-form" action="<?= e(url('logout.php')) ?>" method="post">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm" type="submit">Вийти</button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('login.php')) ?>">Увійти</a>
                <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Реєстрація</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main id="main" class="site-main">
    <div class="container">
        <?php if ($flashes !== []): ?>
            <div class="flash-stack" role="status" aria-live="polite">
                <?php foreach ($flashes as $flash): ?>
                    <div class="flash flash-<?= e($flash['type']) ?>">
                        <span class="flash-icon" aria-hidden="true"><?= $flash['type'] === 'success' ? '✓' : ($flash['type'] === 'error' ? '!' : 'i') ?></span>
                        <span><?= e($flash['message']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
