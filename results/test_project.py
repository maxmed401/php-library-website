# -*- coding: utf-8 -*-
"""
Автоматичне тестування навчального проєкту «Бібліотека».
Python 3 + urllib: перевіряє каталог, фільтри, сортування, пагінацію,
авторизацію, CRUD книг, коментарі та модерацію.
"""

import html
import http.cookiejar
import re
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

BASE = "http://127.0.0.1:8080"
OUT = Path(__file__).resolve().parent / "test_log.txt"
STAMP = time.strftime("%Y%m%d_%H%M%S")
TEST_USER = ("qa_" + STAMP)[:30]
TEST_PASSWORD = "qaPass123"
BOOK_TITLE = "QA Тестова книга " + STAMP
BOOK_TITLE_UPDATED = "QA Оновлена книга " + STAMP
COMMENT_TEXT = "Автоматичний тестовий коментар " + STAMP + " — перевірка модерації."
COMMENT_TEXT_2 = "Другий тестовий коментар " + STAMP + " — перевірка видалення."

results = []
passed = 0
failed = 0


def log(line=""):
    results.append(line)


def check(name, condition, detail=""):
    global passed, failed
    if condition:
        passed += 1
        log(f"[PASS] {name}" + (f" | {detail}" if detail else ""))
    else:
        failed += 1
        log(f"[FAIL] {name}" + (f" | {detail}" if detail else ""))


def csrf_from(body):
    match = re.search(r'name="csrf_token"\s+value="([a-f0-9]+)"', body)
    return match.group(1) if match else ""


def snippet(text, limit=120):
    return re.sub(r"\s+", " ", text)[:limit]


class Client:
    def __init__(self, label):
        self.label = label
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(self.jar)
        )

    def request(self, path, fields=None):
        url = path if path.startswith("http") else BASE + "/" + path.lstrip("/")
        data = urllib.parse.urlencode(fields).encode("utf-8") if fields is not None else None
        request = urllib.request.Request(
            url,
            data=data,
            headers={
                "User-Agent": "LibraryE2E/1.0 (Python urllib)",
                "Accept-Language": "uk",
            },
        )
        try:
            response = self.opener.open(request, timeout=30)
            status = response.status
            final = response.geturl()
            body = response.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as error:
            status = error.code
            final = error.geturl()
            body = error.read().decode("utf-8", "replace")
        return status, final, body

    def get(self, path):
        return self.request(path)

    def post(self, path, fields):
        return self.request(path, fields)


def book_cards(body):
    return re.findall(r'<article class="book-card">(.*?)</article>', body, re.S)


def first_book_card(body):
    cards = book_cards(body)
    return cards[0] if cards else ""


def first_field_value(body, field_id):
    match = re.search(
        rf'<input[^>]+id="{re.escape(field_id)}"[^>]+value="([^"]*)"', body
    )
    return html.unescape(match.group(1)) if match else ""


started = time.strftime("%Y-%m-%d %H:%M:%S")
log("=" * 78)
log("ТЕСТУВАННЯ ПРОЄКТУ «БІБЛІОТЕКА»")
log(f"Дата запуску: {started}")
log(f"Сервер: {BASE}")
log(f"Тестовий користувач: {TEST_USER} / {TEST_PASSWORD}")
log("=" * 78)
log()

# ---------------------------------------------------------------------------
# 1. Головна сторінка, пагінація
# ---------------------------------------------------------------------------
log("--- 1. Головна сторінка та пагінація ---")
guest = Client("guest")
status, final, home = guest.get("/index.php")
check("Головна сторінка відкривається (HTTP 200)", status == 200, f"status={status}")
check("Головна містить заголовок каталогу", "Книги, які варто прочитати" in home)
check("На першій сторінці 6 карток книг", len(book_cards(home)) == 6, f"cards={len(book_cards(home))}")
check("Лічильник показує 15 книг", "Знайдено <strong>15</strong>" in home)
check("На головній є книга з каталогу", "Fata Morgana" in home)

status, _, page2 = guest.get("/index.php?page=2")
check("Сторінка пагінації 2 відкривається", status == 200, f"status={status}")
check("Сторінка 2 містить 6 книг", len(book_cards(page2)) == 6, f"cards={len(book_cards(page2))}")
check("Сторінка 2 відрізняється від сторінки 1", first_book_card(page2) != first_book_card(home))

status, _, page3 = guest.get("/index.php?page=3")
check("Остання сторінка містить 3 книги", len(book_cards(page3)) == 3, f"cards={len(book_cards(page3))}")
check("Пагінація має посилання на сторінку 3", "page=3" in home)

# ---------------------------------------------------------------------------
# 2. Фільтри, пошук, сортування
# ---------------------------------------------------------------------------
log()
log("--- 2. Фільтри, пошук, сортування ---")

status, _, genre_page = guest.get("/index.php?genre=1")
check("Фільтр за жанром працює", status == 200 and "Знайдено <strong>3</strong>" in genre_page)
check("Жанр «Поезія» містить «Кобзар»", "Кобзар" in genre_page)
check("Жанр «Поезія» не містить «Захар Беркут»", "Захар Беркут" not in genre_page)

status, _, author_page = guest.get("/index.php?author=5")
check("Фільтр за автором працює", status == 200 and "Знайдено <strong>3</strong>" in author_page)
check("Фільтр за автором показує Ліну Костенко", "Маруся Чурай" in author_page and "Берестечко" in author_page)

status, _, publisher_page = guest.get("/index.php?publisher=5")
check("Фільтр за видавництвом працює", status == 200 and "Знайдено <strong>2</strong>" in publisher_page)
check("Видавництво Старого Лева показує свої книги", "Лис Микита" in publisher_page and "Записки українського самашедшого" in publisher_page)

status, _, year_page = guest.get("/index.php?year_min=2000")
check("Фільтр за роком «від 2000» працює", status == 200 and "Знайдено <strong>1</strong>" in year_page)
check("Фільтр за роком показує сучасну книгу", "Записки українського самашедшого" in year_page)
check("Фільтр за роком виключає «Кобзар»", "Кобзар" not in year_page)

status, _, search_page = guest.get("/index.php?q=" + urllib.parse.quote("Франко"))
check("Пошук за автором працює", status == 200 and "Знайдено <strong>4</strong>" in search_page)
check("Пошук знаходить «Мойсей»", "Мойсей" in search_page)

status, _, price_desc = guest.get("/index.php?sort=price&dir=desc")
check("Сортування за ціною (desc) відкривається", status == 200)
check("Сортування за ціною: перша книга — найдорожча", "Записки українського самашедшого" in first_book_card(price_desc))

status, _, year_asc = guest.get("/index.php?sort=year&dir=asc")
check("Сортування за роком (asc) відкривається", status == 200)
check("Сортування за роком: перша книга — «Кобзар» (1840)", "Кобзар" in first_book_card(year_asc))

status, _, filtered = guest.get("/index.php?year_min=1900&year_max=2000&sort=price&dir=asc")
check("Комбінований фільтр + сортування працює", status == 200 and "year_min=1900" in filtered)
pagination_links = re.findall(r'href="([^"]*page=2[^"]*)"', filtered)
check("Посилання пагінації зберігає фільтри",
      len(pagination_links) > 0 and all("year_min=1900" in link and "sort=price" in link for link in pagination_links),
      f"links={pagination_links[:2]}")
check("Посилання сортування зберігає фільтри", "year_min=1900" in filtered and "sort=price" in filtered)

# ---------------------------------------------------------------------------
# 3. Картка книги та коментарі (гість)
# ---------------------------------------------------------------------------
log()
log("--- 3. Картка книги ---")
status, _, book1 = guest.get("/book.php?id=1")
check("Картка книги відкривається", status == 200, f"status={status}")
check("Картка містить назву, автора й жанр", all(x in book1 for x in ["Кобзар", "Тарас Шевченко", "Поезія"]))
check("Картка містить схвалений коментар", "Кобзар — це книга" in book1)
check("Гостю показано запрошення увійти для коментаря", "Хочете залишити коментар?" in book1 and "login.php?next=" in book1)
check("Схожі книги відображаються", "Схожі книги" in book1)

status, _, book9 = guest.get("/book.php?id=9")
check("Коментар зі статусом pending не показується", "Поема вражає глибиною" not in book9)

status, _, missing = guest.get("/book.php?id=99999")
check("Неіснуюча книга повертає 404", status == 404, f"status={status}")
check("Сторінка 404 містить пояснення", "Книгу не знайдено" in missing)

# ---------------------------------------------------------------------------
# 4. Захист адмінки
# ---------------------------------------------------------------------------
log()
log("--- 4. Захист адміністративних сторінок ---")
status, final, admin_guest = guest.get("/admin/index.php")
check("Гість не потрапляє в адмінку", status == 200 and "login.php" in final and "Вхід" in admin_guest,
      f"final={final}")

# ---------------------------------------------------------------------------
# 5. Реєстрація та валідація
# ---------------------------------------------------------------------------
log()
log("--- 5. Реєстрація та валідація ---")
status, _, register_page = guest.get("/register.php")
check("Сторінка реєстрації відкривається", status == 200 and "Створити акаунт" in register_page)
csrf = csrf_from(register_page)

status, _, bad_login = guest.post("/register.php", {
    "csrf_token": csrf, "login": "ab", "password": TEST_PASSWORD, "password_confirm": TEST_PASSWORD,
})
check("Валідація короткого логіна", status == 200 and "3–30 символів" in bad_login)

status, _, bad_password = guest.post("/register.php", {
    "csrf_token": csrf, "login": TEST_USER, "password": "123", "password_confirm": "123",
})
check("Валідація короткого пароля", status == 200 and "щонайменше 6 символів" in bad_password)

status, _, duplicate = guest.post("/register.php", {
    "csrf_token": csrf, "login": "admin", "password": TEST_PASSWORD, "password_confirm": TEST_PASSWORD,
})
check("Валідація унікальності логіна", status == 200 and "уже існує" in duplicate)

status, _, registered = guest.post("/register.php", {
    "csrf_token": csrf, "login": TEST_USER, "password": TEST_PASSWORD, "password_confirm": TEST_PASSWORD,
})
check("Успішна реєстрація нового користувача", status == 200 and "Реєстрація успішна" in registered,
      f"status={status}")
check("Після реєстрації відкривається форма входу", "Увійдіть" in registered)

# ---------------------------------------------------------------------------
# 6. Вхід користувача, коментар -> pending
# ---------------------------------------------------------------------------
log()
log("--- 6. Вхід користувача та коментар ---")
csrf = csrf_from(registered)
status, final, logged_user = guest.post("/login.php", {
    "csrf_token": csrf, "login": TEST_USER, "password": TEST_PASSWORD, "next": "",
})
check("Користувач успішно входить", status == 200 and "qa_" in logged_user and "Вийти" in logged_user,
      f"final={final}")
check("У навігації показано ім'я користувача", TEST_USER in logged_user)

status, _, book_for_comment = guest.get("/book.php?id=1")
csrf = csrf_from(book_for_comment)
status, final, added_comment = guest.post("/book.php?id=1", {
    "csrf_token": csrf, "text": COMMENT_TEXT,
})
check("Коментар додається авторизованим користувачем", status == 200 and "надіслано на модерацію" in added_comment,
      f"final={final}")
check("Новий коментар не видно до схвалення", COMMENT_TEXT not in added_comment)

status, final, user_admin_attempt = guest.get("/admin/comments.php")
check("Звичайний користувач не має доступу до модерації",
      status == 200 and "лише адміністратору" in user_admin_attempt,
      f"final={final}")

# ---------------------------------------------------------------------------
# 7. Вхід адміністратора та модерація
# ---------------------------------------------------------------------------
log()
log("--- 7. Вхід адміністратора та модерація ---")
admin = Client("admin")
status, _, login_page = admin.get("/login.php")
csrf = csrf_from(login_page)
status, final, admin_home = admin.post("/login.php", {
    "csrf_token": csrf, "login": "admin", "password": "admin123", "next": "",
})
check("Адміністратор входить у систему", status == 200 and "Керування книгами" in admin_home,
      f"final={final}")
check("Адмінка показує роль адміністратора", "адмін" in admin_home)
check("Адмінка містить список книг", "admin-table" in admin_home and "Редагувати" in admin_home)

status, _, moderation = admin.get("/admin/comments.php?status=pending")
check("Сторінка модерації відкривається", status == 200 and "Модерація коментарів" in moderation)
check("Новий коментар є в черзі модерації", COMMENT_TEXT in moderation)

comment_block_match = None
for block in re.findall(r'<article class="comment moderation-card card">.*?</article>', moderation, re.S):
    if COMMENT_TEXT in block:
        comment_block_match = block
        break
comment_id_match = re.search(r'name="id" value="(\d+)"', comment_block_match or "")
comment_id = int(comment_id_match.group(1)) if comment_id_match else 0
check("Ідентифікатор коментаря знайдено", comment_id > 0, f"id={comment_id}")

csrf = csrf_from(moderation)
status, _, approved_page = admin.post("/admin/comments.php", {
    "csrf_token": csrf, "action": "approve", "id": comment_id, "status": "pending",
})
check("Коментар схвалено", status == 200 and "Коментар схвалено" in approved_page)
check("Схвалений коментар зник із черги", COMMENT_TEXT not in approved_page)

status, _, book_after_approve = guest.get("/book.php?id=1")
check("Схвалений коментар видно на сторінці книги", COMMENT_TEXT in book_after_approve)
check("На сторінці книги є позначка «схвалено»", "схвалено" in book_after_approve)

# ---------------------------------------------------------------------------
# 8. Додавання книги: валідація + успіх
# ---------------------------------------------------------------------------
log()
log("--- 8. Додавання книги ---")
status, _, edit_new = admin.get("/admin/edit.php")
check("Форма додавання книги відкривається", status == 200 and "Додавання книги" in edit_new)
csrf = csrf_from(edit_new)

invalid_data = {
    "csrf_token": csrf,
    "title": "QA Невалідна книга",
    "author_id": "1",
    "genre_id": "1",
    "publisher_id": "1",
    "year": "1300",
    "pages": "0",
    "price": "-5",
    "description": "Перевірка серверної валідації.",
    "cover": "",
}
status, _, invalid_form = admin.post("/admin/edit.php", invalid_data)
check("Некоректні дані не зберігаються", status == 200 and "Виправте помилки у формі" in invalid_form)
check("Помилка року показана біля поля", "Рік має бути в діапазоні 1400–2026" in invalid_form)
check("Помилка сторінок показана", "Кількість сторінок має бути від 1 до 10 000" in invalid_form)
check("Помилка ціни показана", "Ціна має бути більшою за 0" in invalid_form)
check("Sticky-стан зберігає введену назву", 'value="QA Невалідна книга"' in invalid_form)

valid_data = {
    "csrf_token": csrf,
    "title": BOOK_TITLE,
    "author_id": "1",
    "genre_id": "1",
    "publisher_id": "1",
    "year": "2024",
    "pages": "123",
    "price": "321,50",
    "description": "Книга, додана автоматичним тестом для перевірки CRUD.",
    "cover": "",
}
status, final, added_book_page = admin.post("/admin/edit.php", valid_data)
check("Книга успішно додається", status == 200 and BOOK_TITLE in added_book_page and "додано до каталогу" in added_book_page,
      f"final={final}")

ids = [int(value) for value in re.findall(r"admin/edit\.php\?id=(\d+)", added_book_page)]
new_id = max(ids) if ids else 0
check("Нова книга має ідентифікатор", new_id > 15, f"id={new_id}")

status, _, new_book_public = guest.get(f"/book.php?id={new_id}")
check("Нова книга доступна на сайті", status == 200 and BOOK_TITLE in new_book_public)
check("Нова книга має правильний рік", "2024" in new_book_public)
check("Нова книга має правильну ціну", "321,50 ₴" in new_book_public)
check("Нова книга має правильний опис", "додана автоматичним тестом" in new_book_public)

# ---------------------------------------------------------------------------
# 9. Редагування книги
# ---------------------------------------------------------------------------
log()
log("--- 9. Редагування книги ---")
status, _, edit_existing = admin.get(f"/admin/edit.php?id={new_id}")
check("Форма редагування відкривається", status == 200 and "Редагування книги" in edit_existing)
check("Форма редагування містить поточну назву", BOOK_TITLE in edit_existing)
csrf = csrf_from(edit_existing)

sticky_invalid = dict(valid_data)
sticky_invalid.update({
    "csrf_token": csrf,
    "title": BOOK_TITLE,
    "year": "1300",
    "pages": "0",
    "price": "0",
})
status, _, edit_invalid = admin.post(f"/admin/edit.php?id={new_id}", sticky_invalid)
check("Редагування з некоректним роком відхиляється", status == 200 and "Рік має бути в діапазоні" in edit_invalid)
check("Sticky-стан зберігає назву при помилці", BOOK_TITLE in edit_invalid)

updated_data = dict(valid_data)
updated_data.update({
    "csrf_token": csrf,
    "title": BOOK_TITLE_UPDATED,
    "year": "2025",
    "pages": "150",
    "price": "299.99",
})
status, _, edit_done = admin.post(f"/admin/edit.php?id={new_id}", updated_data)
check("Книга успішно редагується", status == 200 and BOOK_TITLE_UPDATED in edit_done and "успішно оновлено" in edit_done)

status, _, updated_public = guest.get(f"/book.php?id={new_id}")
check("Оновлена назва видно на сайті", BOOK_TITLE_UPDATED in updated_public)
check("Оновлена ціна видно на сайті", "299,99 ₴" in updated_public)
check("Оновлений рік видно на сайті", "2025" in updated_public and "150" in updated_public)

# ---------------------------------------------------------------------------
# 10. Видалення книги, захист DELETE
# ---------------------------------------------------------------------------
log()
log("--- 10. Видалення книги ---")
status, _, delete_get = admin.get(f"/admin/delete.php?id={new_id}")
check("GET-запит на видалення заборонений (405)", status == 405, f"status={status}")

status, final, delete_post = admin.post("/admin/delete.php", {
    "csrf_token": csrf, "id": str(new_id),
})
check("POST-видалення виконується",
      status == 200 and "видалено" in delete_post and f"admin/edit.php?id={new_id}" not in delete_post,
      f"final={final}")

status, _, deleted_public = guest.get(f"/book.php?id={new_id}")
check("Видалена книга повертає 404", status == 404, f"status={status}")

status, _, csrf_reject = admin.post("/admin/delete.php", {"id": "1"})
check("Видалення без CSRF-токена відхиляється (403)", status == 403, f"status={status}")

status, _, book1_still = guest.get("/book.php?id=1")
check("Книга не видалена без CSRF", status == 200 and "Кобзар" in book1_still)

# ---------------------------------------------------------------------------
# 11. Модерація: видалення коментаря
# ---------------------------------------------------------------------------
log()
log("--- 11. Видалення коментаря модератором ---")
status, _, book2 = guest.get("/book.php?id=2")
csrf_user = csrf_from(book2)
status, _, second_comment = guest.post("/book.php?id=2", {
    "csrf_token": csrf_user, "text": COMMENT_TEXT_2,
})
check("Другий коментар надіслано", status == 200 and "надіслано на модерацію" in second_comment)

status, _, pending2 = admin.get("/admin/comments.php?status=pending")
block2 = None
for block in re.findall(r'<article class="comment moderation-card card">.*?</article>', pending2, re.S):
    if COMMENT_TEXT_2 in block:
        block2 = block
        break
id_match2 = re.search(r'name="id" value="(\d+)"', block2 or "")
comment2_id = int(id_match2.group(1)) if id_match2 else 0
check("Другий коментар є в черзі", comment2_id > 0, f"id={comment2_id}")

csrf = csrf_from(pending2)
status, _, deleted_comment_page = admin.post("/admin/comments.php", {
    "csrf_token": csrf, "action": "delete", "id": comment2_id, "status": "pending",
})
check("Коментар видалено модератором", status == 200 and "Коментар видалено" in deleted_comment_page)
status, _, book2_after = guest.get("/book.php?id=2")
check("Видалений коментар не показується", COMMENT_TEXT_2 not in book2_after)

# ---------------------------------------------------------------------------
# 12. Вихід
# ---------------------------------------------------------------------------
log()
log("--- 12. Вихід із системи ---")
status, _, admin_page = admin.get("/admin/index.php")
csrf = csrf_from(admin_page)
status, final, logout_page = admin.post("/logout.php", {"csrf_token": csrf})
check("Адміністратор виходить із системи", status == 200 and "Ви вийшли з акаунта" in logout_page,
      f"final={final}")
check("Після виходу показано кнопку входу", "Увійти" in logout_page)

status, final, admin_after_logout = admin.get("/admin/index.php")
check("Після виходу адмінка недоступна", status == 200 and "login.php" in final and "Вхід" in admin_after_logout,
      f"final={final}")

status, _, user_page = guest.get("/index.php")
csrf = csrf_from(user_page)
status, final, user_logout = guest.post("/logout.php", {"csrf_token": csrf})
check("Звичайний користувач виходить із системи", status == 200 and "Ви вийшли з акаунта" in user_logout,
      f"final={final}")

# ---------------------------------------------------------------------------
# Підсумок
# ---------------------------------------------------------------------------
finished = time.strftime("%Y-%m-%d %H:%M:%S")
log()
log("=" * 78)
log(f"УСЬОГО ПЕРЕВІРОК: {passed + failed}")
log(f"ПРОЙШЛО (PASS): {passed}")
log(f"НЕ ПРОЙШЛО (FAIL): {failed}")
log(f"Завершено: {finished}")
log("=" * 78)

OUT.write_text("\n".join(results) + "\n", encoding="utf-8")
print("\n".join(results[-8:]))
raise SystemExit(0 if failed == 0 else 1)
