-- ============================================================
--  Бібліотека — структура бази даних
--  MySQL / MariaDB, InnoDB, utf8mb4
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS publishers;
DROP TABLE IF EXISTS genres;
DROP TABLE IF EXISTS authors;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Автори
-- ------------------------------------------------------------
CREATE TABLE authors (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(150) NOT NULL,
    bio         TEXT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_authors_name (name)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Жанри
-- ------------------------------------------------------------
CREATE TABLE genres (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_genres_name (name)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Видавництва
-- ------------------------------------------------------------
CREATE TABLE publishers (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(150) NOT NULL,
    city        VARCHAR(100) NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_publishers_name (name)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Книги
-- ------------------------------------------------------------
CREATE TABLE books (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title         VARCHAR(255) NOT NULL,
    author_id     INT UNSIGNED NOT NULL,
    genre_id      INT UNSIGNED NOT NULL,
    publisher_id  INT UNSIGNED NOT NULL,
    year          SMALLINT UNSIGNED NOT NULL,
    pages         SMALLINT UNSIGNED NOT NULL,
    price         DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
    description   TEXT NULL,
    cover         VARCHAR(255) NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_books_title (title),
    KEY idx_books_year (year),
    KEY idx_books_price (price),
    KEY idx_books_author (author_id),
    KEY idx_books_genre (genre_id),
    KEY idx_books_publisher (publisher_id),
    CONSTRAINT fk_books_author
        FOREIGN KEY (author_id) REFERENCES authors (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_books_genre
        FOREIGN KEY (genre_id) REFERENCES genres (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_books_publisher
        FOREIGN KEY (publisher_id) REFERENCES publishers (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Користувачі
-- ------------------------------------------------------------
CREATE TABLE users (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    login          VARCHAR(50) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_login (login)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Коментарі (з модерацією)
-- ------------------------------------------------------------
CREATE TABLE comments (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    book_id     INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    text        TEXT NOT NULL,
    status      ENUM('pending', 'approved') NOT NULL DEFAULT 'pending',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_comments_book_status (book_id, status),
    KEY idx_comments_user (user_id),
    CONSTRAINT fk_comments_book
        FOREIGN KEY (book_id) REFERENCES books (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_comments_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
