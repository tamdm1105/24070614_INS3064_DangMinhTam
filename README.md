# INS3064 — Homework (PHP & MySQL)

Student: Dang Minh Tam · ID: 24070614

## Homework list

One folder per homework. Open a folder to see its code and a short description.

| HW | Topic | Folder | Main file | Branch | Demo video |
|---:|---|---|---|---|---|
| 1 | Personal portfolio (PHP basics) | [`session01/`](session01) | [`portfolio.php`](session01/portfolio.php) | `hw1` | [Homework 01 demo](https://youtu.be/W3O7eFfkScY) |
| 2 | Student grade calculator | [`session02/`](session02) | [`grade_calculator.php`](session02/grade_calculator.php) | `hw2` | [Homework 02 demo](https://youtu.be/hU98rmwoDXM) |
| 3 | Registration & survey (forms, sessions) | [`session03/`](session03) | [`register.php`](session03/register.php) | `hw3` | [Homework 03 demo](https://youtu.be/MGangYrSaMk) |
| 4 | University database | [`session04/`](session04) | [`university_db.sql`](session04/university_db.sql) | `hw4` | [Homework 04 demo](https://youtu.be/Df1El28h17M) |
| 5 | SQL queries on the university database | [`session05/`](session05) | [`university_queries.sql`](session05/university_queries.sql) | `hw5` | [Homework 05 demo](https://youtu.be/AQjmHI6T2pE) |
| 6 | Online bookstore database design | [`session06/`](session06) | [`bookstore_db.sql`](session06/bookstore_db.sql) | `hw6` | [Homework 06 demo](https://youtu.be/yZLneDGxf7A) |
| 7 | Advanced SQL on the bookstore database | [`session07/`](session07) | [`bookstore_queries.sql`](session07/bookstore_queries.sql) | `hw7` | [Homework 07 demo](https://youtu.be/0Kd6Baj0eiI) |
| 9 | Robust calculator (error handling) | [`session09/`](session09) | [`calculator.php`](session09/calculator.php) | `hw9` | – |
| 10 | Contact manager (PHP + MySQL CRUD) | [`session10/`](session10) | [`index.php`](session10/index.php) | `hw10` | – |
| 11 | Contact manager rebuilt with OOP + MVC | [`session11/`](session11) | [`public/index.php`](session11/public/index.php) | `hw11` | – |
| 12 | Product management (MVC, upload, search) | [`session12/`](session12) | [`public/index.php`](session12/public/index.php) | `hw12` | – |
| 13 | Product management + login, sessions, cookies | [`session13/`](session13) | [`app/core/Auth.php`](session13/app/core/Auth.php) | `hw13` | – |
| 14 | Product management + security | [`session14/`](session14) | [`SECURITY_CHECKLIST.md`](session14/SECURITY_CHECKLIST.md) | `hw14` | – |
| 15 | Product management + jQuery / AJAX | [`session15/`](session15) | [`public/js/app.js`](session15/public/js/app.js) | `hw15` | – |

There is no Homework 8. Homework 10–11 are two versions of one app (contact manager), and so are Homework 12–15 (product management): each folder holds the complete app as it was after that homework.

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
| 10 | `session10/setup.sql` | `http://localhost/INS3064/session10/` |
| 11 | `session11/setup.sql` | `http://localhost/INS3064/session11/` |
| 12 | `session12/sql/schema.sql` | `http://localhost/INS3064/session12/` |
| 13 | `session13/sql/schema.sql` | `http://localhost/INS3064/session13/` (login `demo` / `Demo@12345`) |
| 14 | `session14/sql/schema.sql` | `http://localhost/INS3064/session14/` (login `demo` / `Demo@12345`) |
| 15 | `session15/sql/schema.sql` | `http://localhost/INS3064/session15/` (login `demo` / `Demo@12345`) |

> The SQL files drop and recreate their data. Import them only on a practice server. Homework 4–7 need MySQL 8.0.16+.

## Run the tests

The tests need Python 3 and Docker. Run them from the repository root, for example `python3 tests/test-portfolio.py`; each folder's README names its test file. For the two apps, the tests on `main` check the final versions (`session11/`, `session15/`); the tests of the earlier versions are on their `hwN` branches. The SQL tests (Homework 4, 6, 7) also need this throw-away MySQL container:

```bash
docker run -d --name ins3064-homework04-mysql-261005 --network none \
  --tmpfs /var/lib/mysql -e MYSQL_ALLOW_EMPTY_PASSWORD=yes mysql:8.4
```
