# Homework 13: Cookies and Sessions (Product Management + auth)

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

**What this homework adds:** The app gains accounts: `users` table (exact sheet schema), register / login (username or email) / logout, `password_hash()` + `password_verify()`, `session_regenerate_id(true)` on login, remember-me cookie (`httponly`, `samesite=Lax`, `secure` on HTTPS; SHA-256 of the token in `users.remember_token`, rotated on use), protected routes (Router access flags), profile with email update, change password, flash messages. Demo account: `demo` / `Demo@12345`. Classes: `Auth` (`login`, `logout`, `check`, `user`, `rememberMe`, `validateRememberMe`), `AuthController`, `UserController`, `UserModel`.

MVC web app (same structure as Homework 11) for managing products and categories: full CRUD, image upload, pagination, search and category filter (Homework 12), behind a login system with sessions and a remember-me cookie (Homework 13).

## Demo video

- **Homework 13 demo:** _add the YouTube/Drive link here_

## Setup (XAMPP)

1. Copy this `session13/` folder to `C:\xampp\htdocs\INS3064\`.
2. phpMyAdmin → **Import** → `sql/schema.sql` (creates `product_app` with a demo user, 5 categories and 24 products).
3. Open `http://localhost/INS3064/session13/` (it forwards to `public/`) and log in as **`demo` / `Demo@12345`**, or register a new account.
4. Database settings: `config/database.php` (default `localhost`, `root`, empty password).
5. Make sure Apache can write to `public/uploads/` (it can by default on XAMPP for Windows).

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
| Remember me (30 days): cookie `remember_me` = `<user id>:<random 64-hex token>` with `httponly`, `samesite=Lax`, `secure` on HTTPS; only `hash('sha256', token)` is stored in `users.remember_token`; auto-login when there is no session; token rotated on every use | `Auth::rememberMe()`, `Auth::validateRememberMe()` |
| Logout (POST + CSRF): clears the DB token, deletes the cookie, `session_destroy()`, redirect to login | `Auth::logout()` |
| Protected routes: all product/category/profile routes need login → redirect to `/login`; logged-in users are sent away from login/register | `Router` access flags (`Router::AUTH`, `Router::GUEST`), `public/index.php` |
| Profile (username, email, registration date) + email update; change password (verify current, hash new, old remember-me cookies invalidated) | `UserController`, `views/user/*` |
| Flash messages in `$_SESSION`, shown once | `helpers.php`, `layout.php` |
| Session hardening: `HttpOnly` + `SameSite=Lax` session cookie, `session.use_strict_mode`, 30-minute idle timeout, session bound to the browser's User-Agent (a stolen session id used from another browser is dropped) | `public/index.php`, `Auth::boot()` |

## Architecture

```
session13/
├── index.php                 → redirects to public/
├── public/                   → web root: index.php (front controller + routes), css/, uploads/
├── app/core/                 → Database (singleton), Router (+ access control), Auth, Controller (base), View, ImageUploader, helpers.php
├── app/models/               → Model (abstract), UserModel, CategoryModel, ProductModel
├── app/controllers/          → AuthController, UserController, CategoryController, ProductController
├── app/views/                → layout.php, auth/*, user/*, categories/*, products/*, errors/not_found.php
├── config/database.php
└── sql/schema.sql            → tables + sample data
```

Routes go through `public/index.php?route=…` (works without mod_rewrite), e.g. `?route=/login`, `?route=/products&q=dell&category_id=1&page=2`, `?route=/products/edit&id=5`, `?route=/categories`.

## Tests

Run these on branch `hw13`: the tests on `main` check the final version of the app in `session15/`.

`python3 tests/test-product-app-auth.py` checks registration, login (username/email), session id regeneration, cookie flags, remember-me (hashed token, auto-login, rotation, stolen-cookie reuse), logout, protected/guest routes, profile and password change.

`python3 tests/test-product-app.py` (from the repository root) runs the app on MySQL 8.4 + PHP 8.3/Apache and checks pagination, search/filter, uploads (valid, fake, wrong extension, MIME mismatch, > 2 MB), image replacement and cleanup, category delete → `NULL`, CSRF, escaping, 404s and the 403 on source folders.
