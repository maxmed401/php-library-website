<?php
declare(strict_types=1);

/**
 * Конфігурація проєкту «Бібліотека».
 */

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'library';

const SITE_NAME = 'Бібліотека';
const BOOKS_PER_PAGE = 6;
const ADMIN_BOOKS_PER_PAGE = 10;
const MIN_YEAR = 1400;
const MAX_YEAR = 2026;
const MAX_COMMENT_LENGTH = 1000;

/**
 * Базовий URL сайту відносно document root.
 * Працює і для `php -S -t site`, і для підпапки в Apache/XAMPP.
 */
$siteRoot = realpath(dirname(__DIR__));
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
$baseUrl = '';

if ($siteRoot !== false && $docRoot !== false) {
    $normalizedSite = str_replace('\\', '/', $siteRoot);
    $normalizedDoc = rtrim(str_replace('\\', '/', $docRoot), '/');
    if ($normalizedDoc !== '' && str_starts_with($normalizedSite, $normalizedDoc)) {
        $baseUrl = substr($normalizedSite, strlen($normalizedDoc));
    }
}

define('BASE_URL', rtrim($baseUrl, '/'));
