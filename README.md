# INS3064 — Homework (PHP & MySQL)

Student: Dang Minh Tam · ID: 24070614

## Where is each homework?

| HW | Topic | Folder | Start here | Branch |
|---:|---|---|---|---|
| [1](#homework-1) | Personal portfolio (PHP basics) | [`session01/`](session01) | `portfolio.php` | `hw1` |
| [2](#homework-2) | Student grade calculator | [`session02/`](session02) | `grade_calculator.php` | `hw2` |
| [3](#homework-3) | Registration & survey (forms, sessions) | [`session03/`](session03) | `register.php` | `hw3` |
| [4](#homework-4) | University database | [`session04/`](session04) | `university_db.sql` | `hw4` |
| [5](#homework-5) | SQL queries on the university database | [`session05/`](session05) | `university_queries.sql` | `hw5` |
| [6](#homework-6) | Online bookstore database design | [`session06/`](session06) | `bookstore_erd.md`, `bookstore_db.sql` | `hw6` |
| [7](#homework-7) | Advanced SQL on the bookstore database | [`session07/`](session07) | `bookstore_queries.sql` | `hw7` |
| [9](#homework-9) | Robust calculator (error handling) | [`session09/`](session09) | `calculator.php` | `hw9` |
| [10](#homework-10), [11](#homework-11) | Contact manager (PDO CRUD, then OOP + MVC) | [`contact_manager/`](contact_manager) | [`README.md`](contact_manager/README.md) | `hw10`, `hw11` |
| [12](#homework-12), [13](#homework-13), [14](#homework-14), [15](#homework-15) | Product management (MVC, login, security, AJAX) | [`product_app/`](product_app) | [`README.md`](product_app/README.md) | `hw12` … `hw15` |

There is no Homework 8. Homework 10–11 and 12–15 each extend one app, so they share a folder; the `hwN` branch shows the app as it was after Homework N.

Other folders: [`submissions/`](submissions) holds the ZIP files for the LMS, [`tests/`](tests) the automated tests.

## Run it (XAMPP)

1. Put the contents of this repository in `htdocs/INS3064/` and start Apache and MySQL.
2. For a homework with a database, import its SQL file in phpMyAdmin (**Import** tab, no database selected):

| HW | Import | Then open |
|---:|---|---|
| 1 | – | `http://localhost/INS3064/session01/portfolio.php` |
| 2 | – | `http://localhost/INS3064/session02/grade_calculator.php` |
| 3 | – | `http://localhost/INS3064/session03/register.php` |
| 4 | `session04/university_db.sql` | phpMyAdmin → `university_db` |
| 5 | `session04/university_db.sql` | phpMyAdmin → **SQL** tab, paste `session05/university_queries.sql` |
| 6 | `session06/bookstore_db.sql` | phpMyAdmin → `bookstore_db` |
| 7 | `session06/bookstore_db.sql` | phpMyAdmin → **SQL** tab, paste `session07/bookstore_queries.sql` |
| 9 | – | `http://localhost/INS3064/session09/calculator.php` |
| 10–11 | `contact_manager/setup.sql` | `http://localhost/INS3064/contact_manager/` |
| 12–15 | `product_app/sql/schema.sql` | `http://localhost/INS3064/product_app/` (login `demo` / `Demo@12345`) |

> The SQL files drop and recreate their data. Import them only on a practice server. Homework 4–7 need MySQL 8.0.16+.

## Run the tests

The tests need Python 3 and Docker. Run them from the repository root, for example `python3 tests/test-portfolio.py`; each homework below names its test file. The SQL tests (Homework 4, 6, 7) also need this throw-away MySQL container:

```bash
docker run -d --name ins3064-homework04-mysql-261005 --network none \
  --tmpfs /var/lib/mysql -e MYSQL_ALLOW_EMPTY_PASSWORD=yes mysql:8.4
```

<a id="homework-1"></a>

## Homework 1: Introduction to PHP (Personal Portfolio)

`session01/portfolio.php` is a single self-contained page: name, student ID, bio and a profile-photo placeholder, education (2 entries), 6 skills with a self-assessed level and progress bar, hobbies, and a footer `Last updated: <?= date('d M Y, H:i') ?>` generated on every request. All data sits in PHP variables at the top of the file and is printed with `echo` / `<?= ?>`; string interpolation (`"$name · Portfolio"`, `"Hi, I'm {$name}"`) and concatenation are both used. Embedded CSS only (no frameworks), responsive.

- **Homework 1 demo:** _add the YouTube/Drive link here_
- **Run:** XAMPP → `http://localhost/INS3064/session01/portfolio.php`, or `php -S localhost:8000` inside `session01/`.
- **Test:** `python3 tests/test-portfolio.py` (PHP 8.3 + Apache container).

<a id="homework-2"></a>

## Homework 2: Programming with PHP (Student Grade Calculator)

`session02/grade_calculator.php` holds 7 students (associative arrays with an indexed `scores` array) and computes, per student, the average (rounded to 1 decimal), highest, lowest and letter grade (A 90–100 · B 80–89 · C 70–79 · D 60–69 · F). Functions: `calculateAverage()`, `findHighest()` / `findLowest()` (for loops), `assignGrade()` (if/elseif/else chain), `gradeClass()` (`match`). Results are sorted with `usort()` by average (highest first) and shown in a colour-coded table (Rank, Name, Scores, Average, Highest, Lowest, Grade) plus class statistics. Edge cases in the data: all 100s, all 0s, a single 0, identical scores, and an average of exactly 90.0 → A.

- **Homework 2 demo:** _add the YouTube/Drive link here_
- **Run:** XAMPP → `http://localhost/INS3064/session02/grade_calculator.php`.
- **Test:** `python3 tests/test-grade-calculator.py` (recomputes every row in Python, checks order and edge cases).

<a id="homework-3"></a>

## Homework 3: Dynamic Websites and Forms (Registration & Survey)

`session03/` is a 3-page flow that shares data through `$_SESSION`: `register.php` (full name, email, password + confirm, age, gender) → `survey.php` (favorite language `<select>`, experience radio buttons, `interests[]` checkboxes) → `summary.php` (everything collected, with a "Start Over" button that runs `session_unset()` + `session_destroy()`). Each form POSTs to itself and is validated on the server (required fields, `FILTER_VALIDATE_EMAIL`, password ≥ 6 and matching, age 10–100 via `FILTER_VALIDATE_INT`, only known options, at least one interest); errors appear inline next to each field and the values are kept (never the passwords). On success `header('Location: …')` moves to the next page; later pages redirect back to `register.php` if the earlier step is missing. All output goes through `htmlspecialchars()`. Shared helpers and option lists: `common.php`; styles: `style.css`.

- **Homework 3 demo:** _add the YouTube/Drive link here_
- **Run:** XAMPP → `http://localhost/INS3064/session03/register.php`.
- **Test:** `python3 tests/test-registration-survey.py` (guards, validation, full flow, escaping, Start Over).

<a id="homework-4"></a>

## Homework 4: University database

A MySQL database for a university course registration system: 6 tables, constraints and realistic sample data (Vietnamese names).

| File | Purpose |
|---|---|
| `session04/university_db.sql` | The submission: creates `university_db`, 6 tables and sample data. Safe to re-run. |
| `submissions/homework04.zip` | ZIP containing only `university_db.sql`, for the LMS upload. |
| `tests/test-university-db.py` | Acceptance tests that run against a real MySQL server. |

### Schema

```
departments 1──* instructors
departments 1──* students   (major)
departments 1──* courses
instructors 1──* courses    (instructor_id may be NULL)
students    1──* enrollments *──1 courses
                             *──1 semesters
```

| Table | Rows | Notes |
|---|---:|---|
| `departments` | 5 | unique `department_code` and `department_name` |
| `instructors` | 5 | unique `email` |
| `students` | 6 | unique `student_code`, `email`; `gender` is an `ENUM`; `gpa` is `DECIMAL(3,2)` checked 0.00–4.00 |
| `courses` | 6 | unique `course_code`; `credits > 0` |
| `semesters` | 5 | unique name; `end_date > start_date` |
| `enrollments` | 12 | unique `(student_id, course_id, semester_id)`; `status` is an `ENUM`; nullable `grade` checked 0.00–4.00 |

Foreign key actions (all `ON UPDATE CASCADE`):

| Foreign key | `ON DELETE` | Reason |
|---|---|---|
| instructors/students/courses → departments | `RESTRICT` | a department in use must not vanish |
| courses → instructors | `SET NULL` | a course survives when its instructor leaves |
| enrollments → students | `CASCADE` | removing a student removes their registrations |
| enrollments → courses / semesters | `RESTRICT` | registered courses and semesters must be kept |

### Import and test

**phpMyAdmin:** open the **SQL** tab (no database selected) → paste or import `session04/university_db.sql` → **Go**. **CLI:** `mysql -u root -p < session04/university_db.sql`.

Test: `python3 tests/test-university-db.py` (9 tests). It imports the script twice and checks tables, row counts, keys, referential actions, `CHECK` rules, rejected invalid rows and Vietnamese text round-trip.

<a id="homework-5"></a>

## Homework 5: SQL queries

`session05/university_queries.sql` holds 10 queries (SELECT, WHERE, AND/OR, ORDER BY, LIMIT, LIKE, aggregates, GROUP BY + HAVING, 2-table JOIN, 4-table JOIN) against `university_db`, each with a description and expected output. `submissions/homework05.zip` is the LMS upload.

**phpMyAdmin:** first import `session04/university_db.sql`, select `university_db`, open the **SQL** tab and paste `session05/university_queries.sql`.

<a id="homework-6"></a>

## Homework 6: Online Bookstore database design

| File | Purpose |
|---|---|
| `session06/bookstore_erd.md` | Text ERD: entities, PK/FK, cardinality, 3NF notes. |
| `session06/bookstore_db.sql` | Creates `bookstore_db`: 10 InnoDB/utf8mb4 tables, PK/FK (explicit `ON DELETE`/`ON UPDATE`), `NOT NULL`, `UNIQUE`, `CHECK`, `DEFAULT`, sample data and a 3NF comment block. Safe to re-run. |
| `submissions/homework06.zip` | `bookstore_erd.md` + `bookstore_db.sql`, for the LMS upload. |
| `tests/test-bookstore-db.py` | 9 acceptance tests against a real MySQL server. |

Sample data: 9 books, 8 authors, 6 publishers, 7 categories (2 sub-genres), 6 customers (one without orders), 9 orders (one cancelled), 16 order items, 10 reviews.

**phpMyAdmin:** SQL tab (no database selected) → import `session06/bookstore_db.sql` → **Go**. **CLI:** `mysql -u root -p < session06/bookstore_db.sql`. Test: `python3 tests/test-bookstore-db.py` (container: see [Run the tests](#run-the-tests)).

<a id="homework-7"></a>

## Homework 7: Advanced SQL (Online Bookstore)

`session07/bookstore_queries.sql` holds 10 queries against `bookstore_db` (Homework 6), each with a description and an expected-output block:

| # | Technique | Returns |
|---|---|---|
| 1–3 | JOIN | books ↔ authors; order lines; books + publisher + categories (5 tables, parent genre) |
| 4–5 | GROUP BY | sales by book; customer summary incl. customers without orders (LEFT JOIN) |
| 6–7 | Subquery | books above average price; best-selling author(s), ties kept (no `LIMIT`) |
| 8 | HAVING | customers with more than 2 reviews rated ≥ 3 |
| 9 | View | `v_book_sales_summary` (0 / NULL when no sales or reviews) |
| 10 | Combined | monthly revenue for the current year, all 12 months, running total |

Revenue excludes `cancelled` orders. `submissions/homework07.zip` is the LMS upload. Test: `python3 tests/test-bookstore-queries.py` (checks every query returns its documented output).

**phpMyAdmin:** import `session06/bookstore_db.sql` first, then open the **SQL** tab and paste `session07/bookstore_queries.sql`.

<a id="homework-9"></a>

## Homework 9: Error Handling and Debugging (Robust Calculator)

`session09/calculator.php` is a single-file PHP calculator (`+ - * / % **`, sticky form, division shown to 4 decimals):

| Error | Handled by | Box |
|---|---|---|
| Non-numeric / empty input | `InvalidInputException` (custom) | yellow |
| Unsupported operator | `InvalidOperatorException` (custom) | yellow |
| `/ 0`, `% 0`, `0 ** negative` | `DivisionByZeroException` (custom) | red |
| Result is `INF` / `NAN` | `OverflowException` (SPL) | red |
| Anything else | generic `catch (Throwable)` | red |

Every caught error is appended to `calculator_errors.log` (same folder) as `[YYYY-MM-DD HH:MM:SS] Type: message | Input: "a op b" | IP: ip`; newlines in input are stripped so a line can't be forged. `session09/.htaccess` denies web access to `*.log`. Successful calculations go to `$_SESSION['history']` (newest first, **Clear History** resets). Raw PHP errors are never displayed.

**XAMPP:** copy the `session09` folder to `htdocs/INS3064/` → open `http://localhost/INS3064/session09/calculator.php`. To demo the invalid-operator error, change an `<option value>` in DevTools; non-numeric input can be typed directly (the fields are plain text).

`submissions/homework09.zip` (LMS upload) = `calculator.php` + `.htaccess`. Test: `python3 tests/test-calculator.py` — starts a `php:8.3-apache` container, drives the page over HTTP and checks results, every exception + log line, 403 on the log, escaping, history and zero PHP warnings.

<a id="homework-10"></a>

## Homework 10: PHP with MySQL (Contact Manager)

`contact_manager/` is a CRUD app on PDO (MySQL), every query a prepared statement:

| File | Purpose |
|---|---|
| `setup.sql` | Creates `contact_manager.contacts` (UNIQUE email, `group_name` default `General`, auto `created_at`/`updated_at`) + 7 sample contacts. Re-runnable (resets the table). |
| `config.php` | DB constants, shared PDO via `db()` (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, real prepares), `session_start()`, friendly page if the DB is down. |
| `functions.php` | `e()` (htmlspecialchars), flash messages, CSRF token, `findContact()`, shared add/edit validation. |
| `header.php` / `footer.php` / `form.php` | Shared layout, one-time flash box, the add/edit form (sticky values, per-field errors). |
| `index.php` | List with search (name or email; `%`/`_` matched literally), sortable columns (whitelisted `ORDER BY`), total count, zebra rows, Edit \| Delete. |
| `add.php` / `edit.php` | Server-side validation (name required, `FILTER_VALIDATE_EMAIL` + unique email, phone format, group whitelist) → redirect with flash. Unknown id → 404 "Contact not found". |
| `delete.php` | GET = confirmation page with the contact's details; only POST deletes. |
| `style.css` | Responsive layout (table scrolls sideways on phones). |

**XAMPP:** copy `contact_manager/` to `htdocs/INS3064/`, import `setup.sql` in phpMyAdmin, open `http://localhost/INS3064/contact_manager/`. Settings in `config.php` default to `localhost` / `root` / empty password.

`submissions/homework10.zip` (LMS upload) contains the Homework 10 `contact_manager/` folder. Homework 11 refactored that folder in place, so the original page-per-file code now lives on the `hw10` branch and in this zip; its 16 tests were rewritten for the MVC version.

<a id="homework-11"></a>

## Homework 11: Programming Techniques (Contact Manager, OOP + MVC)

`contact_manager/` is now an MVC app with one entry point: `public/index.php` registers an `spl_autoload_register()` autoloader (`App\Core\*` → `app/core/`, …) and routes `?route=` paths through `App\Core\Router` to `ContactController` (`index`, `create`, `store`, `edit`, `update`, `delete`). `Database` is a singleton (`getInstance()`, `getConnection()`), the abstract `Model` takes its PDO, and `ContactModel` holds every prepared statement plus validation. Views (`app/views/contacts/*`) render inside `layout.php`. `app/` and `config/` are blocked by `.htaccess`; `contact_manager/index.php` forwards to `public/`. Details and the architecture diagram: `contact_manager/README.md` (also where the demo video link goes).

Submission: GitHub (branch `hw11`) + class Google Sheet, video link in `contact_manager/README.md`. Test: `python3 tests/test-contact-manager.py` — 16 tests (all Homework 10 behaviour through the new routes, 404/405, 403 on source folders, OOP/autoload/prepared-statement rules). Shared Docker harness: `tests/php_mysql_stack.py`.

<a id="homework-12"></a>

## Homework 12: Web Application Development (Product Management)

`product_app/` reuses the Homework 11 MVC core (front controller, autoloader, Router, Database singleton, base Controller/Model/View) for categories and products: full CRUD, category dropdown, `ON DELETE SET NULL` when a category is removed, image upload (JPEG/PNG/GIF ≤ 2 MB, extension + `finfo` MIME check, random file names, old images cleaned up), 10-per-page pagination, name search + category filter (combinable, preserved across pages), flash messages with POST-Redirect-GET, responsive card grid. `sql/schema.sql` seeds 5 categories and 24 products. Details: `product_app/README.md` (also where the demo video link goes).

Submission: GitHub (branch `hw12`) + class Google Sheet. Test: `python3 tests/test-product-app.py` — 14 tests.

<a id="homework-13"></a>

## Homework 13: Cookies and Sessions (Product Management + auth)

`product_app/` gains accounts: `users` table (exact sheet schema), register / login (username or email) / logout, `password_hash()` + `password_verify()`, `session_regenerate_id(true)` on login, remember-me cookie (`httponly`, `samesite=Lax`, `secure` on HTTPS; SHA-256 of the token in `users.remember_token`, rotated on use), protected routes (Router access flags), profile with email update, change password, flash messages. Demo account: `demo` / `Demo@12345`. Classes: `Auth` (`login`, `logout`, `check`, `user`, `rememberMe`, `validateRememberMe`), `AuthController`, `UserController`, `UserModel`.

Submission: GitHub (branch `hw13`) + class Google Sheet, video link in `product_app/README.md`. Tests: `python3 tests/test-product-app-auth.py` (14) + `python3 tests/test-product-app.py` (14, now logged in).

<a id="homework-14"></a>

## Homework 14: Security Methods (Product Management hardening)

`product_app/` security audit: `App\Core\Csrf` (per-session token, hidden `csrf_token` in every form, validated centrally by the Router on every POST → 403), `App\Core\Security` (the five required headers on every response), `App\Core\RateLimiter` (5 failed logins per IP per 15 min, file storage in `storage/ratelimit/`, reset on success; used by `Auth::attempt()`), fully static prepared SQL, upload hardening (`getimagesize()` + `public/uploads/.htaccess`), and [`product_app/SECURITY_CHECKLIST.md`](product_app/SECURITY_CHECKLIST.md) documenting every measure with file references.

Submission: GitHub (branch `hw14`) + class Google Sheet, video link in `product_app/README.md`. Tests: `python3 tests/test-product-app-security.py` (12) + the auth (14) and product (14) suites.

<a id="homework-15"></a>

## Homework 15: jQuery and AJAX (Product Management)

`product_app/` gets a JSON API (`app/controllers/ApiController.php`: `GET/POST /api/products`, `DELETE /api/products/{id}`, `GET /api/categories`, consistent `{success, data, message}` / `{success: false, errors, message}` with proper status codes) and `public/js/app.js` (jQuery): list loaded via AJAX, live search with 300 ms debounce combined with the category filter, add product in a modal with `FormData` upload, delete with confirm + fade-out, loading spinner, notifications and error handling with Retry. CSRF token sent as `X-CSRF-Token` on every AJAX request; the PHP pages keep working without JavaScript.

Submission: GitHub (branch `hw15`) + class Google Sheet, video link ("Homework 15 demo") in `product_app/README.md`. Tests: `python3 tests/test-product-app-ajax.py` (API + headless-Chrome UI tests).
