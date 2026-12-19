# Homework 11: Programming Techniques (Contact Manager, OOP + MVC)

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

**What this homework adds:** The app is now an MVC app with one entry point: `public/index.php` registers an `spl_autoload_register()` autoloader (`App\Core\*` → `app/core/`, …) and routes `?route=` paths through `App\Core\Router` to `ContactController` (`index`, `create`, `store`, `edit`, `update`, `delete`). `Database` is a singleton (`getInstance()`, `getConnection()`), the abstract `Model` takes its PDO, and `ContactModel` holds every prepared statement plus validation. Views (`app/views/contacts/*`) render inside `layout.php`. `app/` and `config/` are blocked by `.htaccess`; `index.php` forwards to `public/`.

Homework 10's contact manager refactored into classes with a Model–View–Controller structure, one entry point and a Router. Features are unchanged: list with search and sorting, add, edit, delete with confirmation, flash messages, server-side validation, CSRF tokens on every form.

**Homework 11 demo (video):** _add the YouTube/Drive link here_

## Setup (XAMPP)

1. Copy this `session11/` folder to `C:\xampp\htdocs\INS3064\`.
2. phpMyAdmin → **Import** → `setup.sql` (creates the `contact_manager` database and 7 sample contacts).
3. Open `http://localhost/INS3064/session11/` (it forwards to `public/`).
4. Database settings live in `config/database.php` (default `localhost`, `root`, empty password).

## Architecture

```
session11/
├── index.php                  → redirects to public/
├── setup.sql                  → database + sample data
├── public/                    → the only web-facing folder
│   ├── index.php              → front controller: autoloader, routes, dispatch
│   └── css/style.css
├── app/                       → never served directly (.htaccess: Require all denied)
│   ├── core/
│   │   ├── Database.php       → Singleton: getInstance(), getConnection(); one PDO per request
│   │   ├── Router.php         → maps "GET /edit" to [ContactController, 'edit']; 404 / 405 pages
│   │   ├── Controller.php     → base controller: view(), redirect(), requireCsrf(), notFound()
│   │   ├── View.php           → renders a view inside layout.php
│   │   └── helpers.php        → e() (htmlspecialchars), url(), flash, CSRF helpers
│   ├── models/
│   │   ├── Model.php          → abstract; gets PDO from Database::getInstance(), protected $db
│   │   └── ContactModel.php   → all SQL (prepared statements) + validation rules
│   ├── controllers/
│   │   └── ContactController.php → index, create, store, edit, update, delete
│   └── views/
│       ├── layout.php         → header, flash message, footer
│       ├── contacts/          → index, create, edit, delete (confirm), _form (shared form)
│       └── errors/not_found.php
└── config/database.php        → host, dbname, user, pass
```

**Request flow:** browser → `public/index.php` → `Router::currentPath()` reads `?route=` → `dispatch()` finds the controller action → the action asks `ContactModel` for data → `View::render()` puts the view inside `layout.php`.

**Routes** (`?route=` keeps it working without mod_rewrite):

| Method | Route | Action |
|---|---|---|
| GET | `/` (`?q=&sort=&dir=`) | `index` — list, search, sort |
| GET | `/create` | `create` — empty form |
| POST | `/store` | `store` — validate + insert → redirect with flash |
| GET | `/edit?id=` | `edit` — pre-filled form |
| POST | `/update` | `update` — validate + update → redirect with flash |
| GET / POST | `/delete?id=` | `delete` — GET confirms, POST deletes |

Example: `index.php?route=/edit&id=3` → `ContactController::edit()`.

**Autoloading:** `spl_autoload_register()` in `public/index.php` maps `App\Core\*` → `app/core/`, `App\Models\*` → `app/models/`, `App\Controllers\*` → `app/controllers/`. No class file is included by hand.

## Tests

`python3 tests/test-contact-manager.py` (from the repository root) runs the app in MySQL 8.4 + PHP 8.3 containers and checks every route, validation, CSRF, escaping, the 404/405 pages, that `app/` and `config/` return 403, and the OOP/autoloading rules.
