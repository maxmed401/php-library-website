# PHP/MySQL проєкт «Бібліотека» — технічне завдання

БАЗА: C:\Users\Дмитро\OneDrive\Desktop\PHP_КН-2528Б_Кулинич
Сайт: BASE\site

Середовище: XAMPP у C:\xampp (php.exe, mysqld.exe, mysql.exe).
PHP: C:\xampp\php\php.exe, MySQL: C:\xampp\mysql\bin\mysqld.exe.

## БД (MySQL, mysqli, prepared statements)
5+ таблиць: authors, genres, publishers, books (головна), users, comments.
books: id, title, author_id, genre_id, publisher_id, year, pages, price, description, cover, created_at.
users: id, login UNIQUE, password_hash, role ('user'/'admin'), created_at.
comments: id, book_id, user_id, text, status ('pending'/'approved'), created_at.
Зв'язки FK. sql/schema.sql + sql/seed.sql (10-15 книг, 5 авторів/жанрів/видавництв,
адмін admin/admin123, користувач user/user123; хеші password_hash згенерувати PHP).

## Сторінки (мін. 5, генеруються автоматично)
- index.php — каталог: пошук q, фільтри genre/author/publisher/year_min/year_max,
  сортування title|year|price + asc|desc, пагінація (6 на сторінку).
  Стан форми зберігається у GET і в посиланнях пагінації/сортування.
- book.php?id= — картка книги, схожі книги, коментарі (тільки approved),
  форма додавання коментаря для авторизованих (після додавання status=pending).
- register.php, login.php, logout.php — реєстрація з валідацією, password_hash/verify, сесії.
- admin/index.php — список книг, кнопки редагувати/видалити.
- admin/edit.php — додавання/редагування: html-форма, select-и з довідників,
  серверна валідація (обов'язкові поля, рік 1400..2026, ціна>0, сторінки>0),
  sticky-стан при помилках, повідомлення про помилки біля полів, CSRF-токен.
- admin/delete.php — видалення тільки POST + CSRF + підтвердження.
- admin/comments.php — модерація коментарів (схвалити/видалити).
- css/style.css — охайний сучасний дизайн (картки, адаптив, темна/світла тема не обов'язково).
- includes/header.php, footer.php, functions.php (хелпери, auth, csrf, пагінація).

## Вимоги
- Усі SQL — prepared statements; htmlspecialchars для виводу.
- Права: редагування/видалення книг і модерація — тільки admin; коментарі — авторизовані.
- Додаткова функція: коментарі з модерацією (реалізувати повністю).
- README.md: запуск, облікові дані, структура БД, перелік сторінок.

## Перевірка (обов'язково)
1. Запустити mysqld, створити БД library, імпортувати schema.sql і seed.sql.
2. Запустити `php -S 127.0.0.1:8080 -t site` у фоновому процесі.
3. urllib/python перевірити: головна 200 і містить книги; фільтри/сортування/пагінація
   змінюють вибірку; логін admin; додавання книги; редагування; видалення;
   реєстрація; коментар -> pending; модерація.
4. Зберегти результати в BASE\results\test_log.txt, скріншоти сторінок (Edge headless
   --screenshot) у BASE\results\shots\*.png.
5. Не чіпати інші папки, не робити git.
