# Homework 15: jQuery and AJAX (Product Management)

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

**What this homework adds:** The app gets a JSON API (`app/controllers/ApiController.php`: `GET/POST /api/products`, `DELETE /api/products/{id}`, `GET /api/categories`, consistent `{success, data, message}` / `{success: false, errors, message}` with proper status codes) and `public/js/app.js` (jQuery): list loaded via AJAX, live search with 300 ms debounce combined with the category filter, add product in a modal with `FormData` upload, delete with confirm + fade-out, loading spinner, notifications and error handling with Retry. CSRF token sent as `X-CSRF-Token` on every AJAX request; the PHP pages keep working without JavaScript.

MVC web app (same structure as Homework 11) for managing products and categories: full CRUD, image upload, pagination, search and category filter (Homework 12), behind a login system with sessions and a remember-me cookie (Homework 13), hardened against CSRF, XSS, SQL injection, brute force and malicious uploads (Homework 14 — see [`SECURITY_CHECKLIST.md`](SECURITY_CHECKLIST.md)), and made dynamic with jQuery + AJAX on a JSON API (Homework 15).

## Demo video

- **Homework 15 demo:** _add the YouTube/Drive link here_

## Setup (XAMPP)

1. Copy this `session15/` folder to `C:\xampp\htdocs\INS3064\`.
2. phpMyAdmin → **Import** → `sql/schema.sql` (creates `product_app` with a demo user, 5 categories and 24 products).
3. Open `http://localhost/INS3064/session15/` (it forwards to `public/`) and log in as **`demo` / `Demo@12345`**, or register a new account.
4. Database settings: `config/database.php` (default `localhost`, `root`, empty password).
5. Make sure Apache can write to `public/uploads/` and `storage/ratelimit/` (it can by default on XAMPP for Windows).
6. The browser needs internet access for jQuery (`code.jquery.com`, Homework 15). Offline, the pages still work as plain PHP forms.

## Features (Homework 12)

| Requirement | Where |
|---|---|
| Categories CRUD (`id`, `name`, `description`, `created_at`) | `CategoryController`, `CategoryModel`, `views/categories/*` |
| Products CRUD with category dropdown, detail page | `ProductController`, `ProductModel`, `views/products/*` |
| Deleting a category keeps its products (`ON DELETE SET NULL` → "Uncategorized"); the confirm page says how many products are affected | `sql/schema.sql`, `views/categories/delete.php` |
| Image upload: JPEG/PNG/GIF, ≤ 2 MB, checked by extension **and** real MIME type (`finfo`), stored under a random name in `public/uploads/`; replacing an image deletes the old file, deleting a product deletes its image | `app/core/ImageUploader.php` |
| Pagination: 10 per page, Previous / numbers / Next, current page highlighted, out-of-range pages clamped | `ProductModel::paginate()`, `views/products/index.php` |
| Search by name (`LIKE`, user's `%`/`_` taken literally) + category filter, combinable, kept in the form and in every page link | same |
| Flash messages after create/update/delete, POST-Redirect-GET, validation errors next to each field with values kept | controllers, `helpers.php`, `_form.php` |
| Security: prepared statements everywhere (`ATTR_EMULATE_PREPARES = false`), `htmlspecialchars()` on all output, CSRF token on every form, source folders (`app/`, `config/`, `sql/`) denied by `.htaccess` | models, `helpers.php`, `.htaccess` |
| Responsive layout: product cards in a grid, 2 columns on phones | `public/css/style.css` |

## Features (Homework 13: cookies and sessions)

| Requirement | Where |
|---|---|
| Register (username, email, password ≥ 8, confirm): unique username/email, `password_hash(PASSWORD_DEFAULT)`, then redirect to login with a success message | `AuthController::register()`, `UserModel::validateRegistration()` |
| Login with username **or** email, `password_verify()`, generic error on failure, `session_regenerate_id(true)`, `user_id` + `username` in `$_SESSION` | `AuthController::login()`, `Auth::login()` |
| Remember me (30 days): cookie `remember_me` = `<user id>:<random 64-hex token>` with `httponly`, `samesite=Lax`, `secure` on HTTPS; only `hash('sha256', token)` is stored in `users.remember_token`; auto-login when there is no session; new token on every login, cleared on logout / password change | `Auth::rememberMe()`, `Auth::validateRememberMe()` |
| Logout (POST + CSRF): clears the DB token, deletes the cookie, `session_destroy()`, redirect to login | `Auth::logout()` |
| Protected routes: all product/category/profile routes need login → redirect to `/login`; logged-in users are sent away from login/register | `Router` access flags (`Router::AUTH`, `Router::GUEST`), `public/index.php` |
| Profile (username, email, registration date) + email update; change password (verify current, hash new, old remember-me cookies invalidated) | `UserController`, `views/user/*` |
| Flash messages in `$_SESSION`, shown once | `helpers.php`, `layout.php` |
| Session hardening: `HttpOnly` + `SameSite=Lax` session cookie, `session.use_strict_mode`, 30-minute idle timeout, session bound to the browser's User-Agent (a stolen session id replayed from another browser is dropped) | `public/index.php`, `Auth::boot()` |

## Features (Homework 14: security)

Full audit with file references: [`SECURITY_CHECKLIST.md`](SECURITY_CHECKLIST.md).

| Requirement | Where |
|---|---|
| CSRF on all forms: per-session token `$_SESSION['csrf_token']`, hidden field `csrf_token`, checked with `hash_equals()` on **every POST** before any controller → `403 Forbidden` | `app/core/Csrf.php`, `Router::dispatch()` |
| Output escaping: `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')` via `e()` in every view (tables, form values, titles, errors, image `alt`) | `helpers.php`, `app/views/**` |
| SQL injection: only static prepared statements (no interpolation, even for column names / optional filters), `ATTR_EMULATE_PREPARES = false` | `app/models/*`, `Database.php` |
| Security headers on every response (the five from the sheet) + `X-Powered-By` removed; static files get them from `public/.htaccess` | `app/core/Security.php`, `public/index.php`, `public/.htaccess` |
| Login rate limit: 5 failures per IP in 15 min → "Too many login attempts. Please try again in X minutes.", reset on success; stored in `storage/ratelimit/*.json` | `app/core/RateLimiter.php`, `Auth::attempt()` |
| Upload: extension allowlist, `finfo` MIME, ≤ 2 MB, `getimagesize()`, random name, `public/uploads/.htaccess` blocks script execution | `ImageUploader.php` |

**Demo tips:** DevTools → Network → any request → Response Headers shows the five headers. To show the CSRF 403, delete the hidden `csrf_token` input in DevTools (Elements) and submit the form.

## Features (Homework 15: jQuery and AJAX)

All front-end code is in [`public/js/app.js`](public/js/app.js) (jQuery 3.7.1 from `code.jquery.com`, pinned with SRI); the JSON API is `app/controllers/ApiController.php`. It is a progressive enhancement: with JavaScript off, the same page still works through the normal PHP forms and links.

| Requirement | How |
|---|---|
| List without page reload | On page load `loadProducts()` calls `GET /api/products` and `renderRow()` builds each `<tr>` from the JSON with jQuery (`.text()` ⇒ no XSS). Pagination links also load via AJAX |
| Add product via AJAX | "+ Add Product" opens a `<dialog>` modal with the product form; submit sends `FormData` (image included, `processData: false`) to `POST /api/products`. Success → row prepended with fade-in, modal closed, notification; `400` → errors shown under each field |
| Delete via AJAX | `confirm()` → `DELETE /api/products/{id}` → row fades out, list refilled, notification; errors → error notification |
| Live search | `input` event + **300 ms debounce** (`clearTimeout` / `setTimeout`); an older in-flight request is aborted; empty search → all products |
| Category filter | `change` on the dropdown → reload, combined with the search term (`?search=&category_id=`) |
| Loading spinner | CSS-animated overlay shown on `ajaxStart`, hidden on `ajaxStop` (after success **and** error) |
| Error handling | Network error / timeout / 401 (session expired → login) / 403 (token) / 500 / invalid JSON → friendly notification; list errors get a **Retry** button |
| CSRF | `<meta name="csrf-token">` in `layout.php`; `$.ajaxSetup` sends `X-CSRF-Token` + `X-Requested-With: XMLHttpRequest` on every request; the Router checks it on every POST/DELETE |

JSON API (login required; responses are `application/json` with `{success, data, message}` or `{success: false, errors, message}`):

| Endpoint | Method | Response |
|---|---|---|
| `index.php?route=/api/products&search=&category_id=&page=` | GET | `200` products (10 per page) + `meta` {total, page, pages, per_page} |
| `index.php?route=/api/products` | POST | `201` the new product · `400` validation errors |
| `index.php?route=/api/products/{id}` | DELETE | `200` · `404` unknown id |
| `index.php?route=/api/categories` | GET | `200` categories with product counts |

Errors: `401` not logged in, `403` missing/invalid CSRF token, `404` unknown route, `405` wrong method, `413` request too large, `500` server error — always JSON under `/api/`.

**Demo tips:** open DevTools → Network → filter **Fetch/XHR**, type in the search box (one request per pause), click a request → **Response** to show the JSON, then point at `loadProducts()` / `renderRow()` in `public/js/app.js`.

## Architecture

```
session15/
├── index.php                 → redirects to public/
├── public/                   → web root: index.php (front controller + routes), css/, js/app.js (jQuery/AJAX), uploads/
├── app/core/                 → Database (singleton), Router (access control + CSRF check), Auth, Csrf, Security, RateLimiter,
│                               Controller (base), View, ImageUploader, helpers.php
├── app/models/               → Model (abstract), UserModel, CategoryModel, ProductModel
├── app/controllers/          → AuthController, UserController, CategoryController, ProductController, ApiController (JSON)
├── app/views/                → layout.php, auth/*, user/*, categories/*, products/*, errors/error.php
├── config/database.php
├── sql/schema.sql            → tables + sample data
├── storage/ratelimit/        → login attempt counters (not web-accessible)
└── SECURITY_CHECKLIST.md
```

Routes go through `public/index.php?route=…` (works without mod_rewrite), e.g. `?route=/login`, `?route=/products&q=dell&category_id=1&page=2`, `?route=/products/edit&id=5`, `?route=/categories`.

## Tests

`python3 tests/test-product-app-ajax.py` checks the JSON API over HTTP (format, status codes, Content-Type, CSRF, 401, search/filter, upload, delete) and then drives the real page in headless Chrome (Playwright): list loaded via XHR, one debounced request per pause, combined filter, pagination, modal add with validation errors and image upload, delete with confirm + fade-out, spinner, network/500 errors with Retry — and that the page never reloads.

`python3 tests/test-product-app-security.py` attacks the app: 403 on every POST route without/with a wrong token, header token accepted, stored XSS escaped on every page, static-SQL rule, injection attempts, headers on 200/302/404, rate-limit lockout and reset, polyglot upload, script in `uploads/` not executable, checklist references.

`python3 tests/test-product-app-auth.py` checks registration, login (username/email), session id regeneration, cookie flags, remember-me (hashed token, auto-login, cookie useless after logout), logout, protected/guest routes, profile and password change.

`python3 tests/test-product-app.py` (from the repository root) runs the app on MySQL 8.4 + PHP 8.3/Apache and checks pagination, search/filter, uploads (valid, fake, wrong extension, MIME mismatch, > 2 MB), image replacement and cleanup, category delete → `NULL`, CSRF, escaping, 404s and the 403 on source folders.
