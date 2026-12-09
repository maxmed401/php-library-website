# Бібліотека — навчальний PHP/MySQL проєкт

Каталог книг із фільтрами, сортуванням, пагінацією, картками книг, реєстрацією,
авторизацією, коментарями з модерацією та адміністративною панеллю.

**Технології:** PHP 8.6 (mysqli, prepared statements), MariaDB/MySQL 13.2, HTML5, CSS3.
Без фреймворків і Composer — лише стандартні можливості PHP.

---

## 1. Запуск

### 1.1. MariaDB

Сервер MariaDB має бути запущений на `127.0.0.1:3306` (у цьому середовищі він уже працює).
За потреби запустіть його у фоновому режимі:

```powershell
Start-Process "C:\mariadb\bin\mysqld.exe"
```

Перевірка підключення:

```powershell
C:\mariadb\bin\mysql.exe -uroot -e "SELECT VERSION();"
```

### 1.2. Створення та наповнення бази

```powershell
C:\mariadb\bin\mysql.exe -uroot -e "CREATE DATABASE IF NOT EXISTS library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

cmd /c "C:\mariadb\bin\mysql.exe -uroot --default-character-set=utf8mb4 library < site\sql\schema.sql"
cmd /c "C:\mariadb\bin\mysql.exe -uroot --default-character-set=utf8mb4 library < site\sql\seed.sql"
```

> У PowerShell оператор `<` не працює, тому імпорт виконується через `cmd /c`.
> `schema.sql` містить `DROP TABLE` — повторний імпорт повністю очищує базу.
> Щоб повернути чистий початковий стан, імпортуйте `schema.sql`, а потім `seed.sql`.

Параметри підключення зберігаються в `site/includes/config.php`
(`127.0.0.1:3306`, користувач `root`, без пароля, база `library`).

### 1.3. Веб-сервер

З папки проєкту (`BASE`):

```powershell
C:\php\php.exe -S 127.0.0.1:8080 -t site
```

Або у фоновому режимі:

```powershell
Start-Process "C:\php\php.exe" -ArgumentList "-S","127.0.0.1:8080","-t","site" -WorkingDirectory (Get-Location)
```

Сайт: **http://127.0.0.1:8080/index.php**

---

## 2. Облікові дані

| Роль | Логін | Пароль | Доступ |
|------|-------|--------|--------|
| Адміністратор | `admin` | `admin123` | Керування книгами, модерація коментарів |
| Користувач | `user` | `user123` | Перегляд каталогу, коментарі |

Паролі зберігаються у вигляді bcrypt-хешів, згенерованих `password_hash()`.
Після входу адміністратор автоматично потрапляє до `/admin/index.php`.

---

## 3. Структура бази даних

База: `library`, кодування `utf8mb4`, рушій InnoDB.

| Таблиця | Поля | Призначення |
|---------|------|-------------|
| `authors` | `id`, `name` (UNIQUE), `bio`, `created_at` | Автори книг |
| `genres` | `id`, `name` (UNIQUE), `created_at` | Жанри |
| `publishers` | `id`, `name` (UNIQUE), `city`, `created_at` | Видавництва |
| `books` | `id`, `title`, `author_id`, `genre_id`, `publisher_id`, `year`, `pages`, `price`, `description`, `cover`, `created_at` | Головна таблиця книг |
| `users` | `id`, `login` (UNIQUE), `password_hash`, `role` (`user`/`admin`), `created_at` | Користувачі |
| `comments` | `id`, `book_id`, `user_id`, `text`, `status` (`pending`/`approved`), `created_at` | Коментарі з модерацією |

Зв'язки:

- `books.author_id → authors.id` — `ON DELETE RESTRICT`;
- `books.genre_id → genres.id` — `ON DELETE RESTRICT`;
- `books.publisher_id → publishers.id` — `ON DELETE RESTRICT`;
- `comments.book_id → books.id` — `ON DELETE CASCADE`;
- `comments.user_id → users.id` — `ON DELETE CASCADE`.

Індекси: назва/рік/ціна книги, зовнішні ключі, складений індекс
`comments(book_id, status)`, унікальні індекси логінів і назв довідників.

Початкові дані (`seed.sql`): 5 авторів, 5 жанрів, 5 видавництв, 15 книг,
2 користувачі, 5 коментарів (3 схвалені, 2 на модерації).

---

## 4. Сторінки та функціональність

| Файл | Що робить |
|------|-----------|
| `site/index.php` | Каталог: пошук `q`, фільтри `genre`, `author`, `publisher`, `year_min`, `year_max`, сортування `sort=title\|year\|price` + `dir=asc\|desc`, пагінація по 6 книг. Усі параметри зберігаються в GET і в посиланнях сортування/пагінації. |
| `site/book.php?id=` | Картка книги, характеристики, схожі книги, лише схвалені коментарі, форма коментаря для авторизованих (новий коментар → `pending`). |
| `site/register.php` | Реєстрація з серверною валідацією логіна/пароля/підтвердження, перевіркою унікальності, `password_hash()`, sticky-полями та помилками біля полів. |
| `site/login.php` | Вхід через `password_verify()`, захист від session fixation (`session_regenerate_id`), безпечний редирект `next`, підказка тестових акаунтів. |
| `site/logout.php` | Вихід лише POST + CSRF, знищення сесії та cookie. |
| `site/admin/index.php` | Список книг, пошук, пагінація, кількість коментарів, кнопки редагування/видалення; доступ лише адміністратору. |
| `site/admin/edit.php` | Додавання та редагування книги: select-и з довідників, серверна валідація (обов'язкові поля, рік 1400–2026, сторінки 1–10 000, ціна > 0), sticky-стан, помилки біля полів, CSRF. |
| `site/admin/delete.php` | Видалення книги лише POST + CSRF; на клієнті — підтвердження; коментарі видаляються каскадно. GET повертає 405. |
| `site/admin/comments.php` | Модерація: вкладки «На модерації / Схвалені / Усі», схвалення та видалення коментарів (POST + CSRF). |
| `site/includes/header.php`, `footer.php` | Спільний каркас, навігація, flash-повідомлення, лічильник коментарів на модерації. |
| `site/includes/functions.php` | Хелпери: `e()`, `url()`, `redirect()`, flash, CSRF, auth, `current_user()`, пагінація, обкладинки, форматування. |
| `site/includes/config.php`, `db.php` | Конфігурація, базовий URL, ліниве mysqli-підключення. |
| `site/css/style.css` | Сучасний світлий дизайн: картки, градієнтні обкладинки, адаптивні сітки, мобільна навігація, таблиці адмінки. |
| `site/sql/schema.sql`, `seed.sql` | Структура та початкові дані. |

Структура проєкту:

```
PHP_КН-2528Б_Кулинич/
├── README.md
├── TASK.md
├── site/
│   ├── index.php, book.php, register.php, login.php, logout.php
│   ├── admin/       index.php, edit.php, delete.php, comments.php
│   ├── includes/    config.php, db.php, functions.php, header.php, footer.php
│   ├── css/         style.css
│   └── sql/         schema.sql, seed.sql
└── results/
    ├── test_log.txt
    ├── test_project.py
    └── shots/       *.png
```

---

## 5. Реалізовані вимоги

- [x] 6 таблиць із зовнішніми ключами та індексами.
- [x] Усі SQL-запити — **prepared statements**; динамічні `ORDER BY` і `LIMIT/OFFSET` контрольовані білим списком/цілими числами.
- [x] Весь користувацький вивід — через `htmlspecialchars()` (хелпер `e()`).
- [x] CSRF-токен для кожної POST-форми; недійсний токен → HTTP 403.
- [x] Паролі — `password_hash()` / `password_verify()`, сесії з `HttpOnly` + `SameSite=Lax`.
- [x] Розмежування прав: редагування/видалення книг і модерація — лише `admin`; коментарі — авторизовані.
- [x] Модерація коментарів: нові мають `pending`, на сторінці книги показуються лише `approved`.
- [x] Фільтри, сортування й пагінація зберігають стан у GET; пошук за назвою/автором/видавництвом.
- [x] Серверна валідація форми книги з діапазонами, sticky-станом і повідомленнями біля полів.
- [x] Видалення тільки POST + CSRF + підтвердження; каскадне видалення коментарів.
- [x] Охайний адаптивний дизайн: картки, обкладинки-заглушки, грід, мобільні брейкпоінти.
- [x] Пагінація: 6 книг на сторінці каталогу, 10 книг в адмінці.

---

## 6. Перевірка та результати

Автоматичний тест: `results/test_project.py` (Python 3 + urllib, cookie jar,
перевірка HTTP-статусів, HTML, CSRF, редиректів).

Запуск (сервер має працювати):

```powershell
py -3 results\test_project.py
```

Результат останнього запуску (**2026-12-09 17:26**):

- **92 перевірки, 92 PASS, 0 FAIL**;
- перевірено: головна, 3 сторінки пагінації, фільтри за жанром/автором/видавництвом/роком,
  пошук, сортування за ціною та роком, збереження параметрів у посиланнях;
  картка книги, приховані `pending`-коментарі, 404;
  реєстрація (короткий логін, короткий пароль, дубль, успіх), вхід користувача й адміністратора;
  додавання книги (валідація + успіх), редагування, видалення, заборона GET-видалення,
  відмова без CSRF; коментар → `pending`, схвалення, поява на сайті, видалення модератором;
  вихід і заборона доступу до адмінки після нього.

Повний журнал: `results/test_log.txt`.

### Скріншоти

`results/shots/`:

| Файл | Сторінка |
|------|----------|
| `home.png` | Головна (каталог, hero, фільтри, картки) |
| `book.png` | Картка книги «Кобзар» із коментарями |
| `login.png` | Вхід + тестові акаунти |
| `register.png` | Реєстрація |
| `admin.png` | Адмінка: список книг |
| `edit.png` | Форма редагування книги |
| `comments.png` | Модерація коментарів |

Скріншоти зроблено Edge headless (`--headless=new --screenshot --window-size=1366,900`).
Усі файли непорожні.

---

## 7. Примітки

- Тестовий скрипт створює тимчасового користувача, книгу й коментарі. Після завершення
  тесту книга та частина коментарів видаляються; для повернення еталонного стану
  повторно імпортуйте `schema.sql` і `seed.sql` (команди в розділі 1.2).
- Якщо порт 8080 зайнятий, запустіть PHP-сервер на іншому порту й змініть `BASE`
  у тестовому скрипті.
- Якщо сторінка показує повідомлення про помилку БД — перевірте, чи запущено MariaDB
  і чи створена база `library`.
- Проєкт не використовує Composer, git чи зовнішні CDN; усі стилі локальні.
