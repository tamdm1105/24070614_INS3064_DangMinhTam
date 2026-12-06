# Security Checklist — Product Management System (Homework 14, kept up to date in Homework 15)

Dang Minh Tam · 24070614 · INS3064

Every item below points to the code that implements it. Each one is also checked by an automated test in `tests/test-product-app-security.py`, `tests/test-product-app-auth.py` or `tests/test-product-app.py`, which run against a real Apache + PHP 8.3 + MySQL 8.4 stack.

## 1. CSRF Protection

- [x] One random token per session: `bin2hex(random_bytes(32))` in `$_SESSION['csrf_token']`. See `app/core/Csrf.php` (`Csrf::token()`).
- [x] The token is embedded in **all** forms as the hidden field `csrf_token` (`csrf_field()` calls `Csrf::field()`). That covers login, register, logout, create/edit/delete product, create/edit/delete category, profile email update and change password.
- [x] It is validated on **every POST and DELETE** (the AJAX API too) in one place, before any controller runs. `Router::dispatch()` compares the tokens with `hash_equals()` and answers a missing or wrong token with **403 Forbidden**.
- [x] JavaScript sends the same token in the `X-CSRF-Token` header (`Csrf::fromRequest()`): `public/js/app.js` reads it from `<meta name="csrf-token">` and sets it for every request with `$.ajaxSetup`.
- [x] Logout is POST-only with the token, so another site cannot log a user out.

## 2. XSS Prevention

- [x] All user and database output goes through `e()`, which calls `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` (`app/core/helpers.php`). Numbers are cast with `(int)`.
- [x] Audited files:
  - `app/views/layout.php`: page title, flash message, username.
  - `app/views/products/index.php`, `show.php`, `_form.php`, `delete.php`: names, descriptions (`nl2br(e(...))`), image `src`/`alt`, prices, filter values, pagination links.
  - `app/views/categories/index.php`, `_form.php`, `delete.php`.
  - `app/views/auth/login.php`, `register.php`; `app/views/user/profile.php`, `change-password.php`.
  - `app/views/errors/error.php`.
- [x] Validation error messages and sticky form values are escaped. Passwords are never echoed back.
- [x] CSP `script-src` (no `'unsafe-inline'`) blocks inline and injected scripts as a second line of defence (section 4).
- [x] AJAX rendering in `public/js/app.js` only uses jQuery `.text()` / attributes for data, never HTML strings; the JSON API encodes `< > & ' "` as `\u` escapes (`json_response()` in `app/core/helpers.php`).

## 3. SQL Injection Prevention

- [x] Every query is a prepared statement with bound parameters. No user input is ever concatenated or interpolated into SQL (the only string joins are between fixed constants):
  - `app/models/UserModel.php`: fixed SQL strings, including lookups via the `FIND` constant map.
  - `app/models/ProductModel.php`: the list and its count share one fixed `WHERE` clause (constants joined, no input). An empty search or NULL category disables its condition through bound parameters (`(? = '' OR p.name LIKE ?) AND (? IS NULL OR p.category_id = ?)`). `LIMIT ? OFFSET ?` are bound as integers.
  - `app/models/CategoryModel.php`.
- [x] `PDO::ATTR_EMULATE_PREPARES => false`, so the server does real prepares (`app/core/Database.php`). Errors use `PDO::ERRMODE_EXCEPTION`.
- [x] `LIKE` wildcards typed by the user (`%`, `_`) are escaped, so they match literally.
- [x] Integer inputs (`id`, `page`, `category_id`) go through `filter_input(..., FILTER_VALIDATE_INT)`.

## 4. Security Headers

Every PHP response gets them from `Security::sendHeaders()` (`app/core/Security.php`, called from `public/index.php`). Static files that Apache serves directly (CSS, uploaded images) get the same headers from `public/.htaccess` (`mod_headers`). You can check them in DevTools → Network → Response Headers.

- [x] `X-Content-Type-Options: nosniff`
- [x] `X-Frame-Options: DENY`
- [x] `X-XSS-Protection: 1; mode=block`
- [x] `Referrer-Policy: strict-origin-when-cross-origin`
- [x] `Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; script-src 'self' https://cdn.jsdelivr.net https://code.jquery.com` (Homework 15 added `code.jquery.com` for jQuery, loaded with an SRI `integrity` hash)
- [x] `X-Powered-By` is removed, so the PHP version is not advertised.

## 5. Rate Limiting

- [x] At most **5 login attempts per IP within 15 minutes** (`app/core/RateLimiter.php`, used by `Auth::attempt()`). Each attempt is counted *before* the password is checked, inside an exclusive file lock (`flock`), so parallel requests cannot get extra guesses.
- [x] After the 5th failure the IP is locked for 15 minutes and sees "Too many login attempts. Please try again in X minutes." Even a correct password is refused while the lock lasts.
- [x] The counter resets after a successful login (`RateLimiter::clear()`).
- [x] State is stored in `storage/ratelimit/<sha256(key)>.json` (`attempts` timestamps + `locked_until`). Old attempts are dropped on every read. `storage/` is denied by `.htaccess`.
- [x] Registration is limited too: 10 attempts per IP per 15 minutes.

## 6. File Upload Security

All of these are in `app/core/ImageUploader.php`:

- [x] Extension allowlist: `.jpg`, `.jpeg`, `.png`, `.gif`.
- [x] The real MIME type is read with `finfo` (`FILEINFO_MIME_TYPE`), never `$_FILES['type']`, and must match the extension.
- [x] Maximum size is 2 MB (`UPLOAD_ERR_INI_SIZE` / `FORM_SIZE` are handled too).
- [x] `getimagesize()` must decode the file as an image of the same type, with width and height of at least 1.
- [x] Files are renamed to `bin2hex(random_bytes(16)).<ext>`; the client's file name is never used.
- [x] The upload directory is protected by `public/uploads/.htaccess`: scripts are denied (`.php`, `.phtml`, `.phar`, …), `php_flag engine off`, and `Options -Indexes -ExecCGI`.
- [x] Old images are deleted when replaced or when their product is deleted. `delete()` only accepts names that `store()` itself generated.

## 7. Authentication Security

- [x] Passwords are hashed with `password_hash($password, PASSWORD_DEFAULT)` and checked with `password_verify()`. There is no MD5 or SHA1, and old hashes are upgraded via `password_needs_rehash()`.
- [x] `session_regenerate_id(true)` runs on login and after a password change (`Auth::login()`, `UserController::changePassword()`).
- [x] Sessions expire after **30 minutes idle** (`Auth::IDLE_SECONDS`). A session is also bound to the browser's User-Agent, so a stolen session id replayed from a different browser is dropped (an extra hurdle, not a guarantee: a User-Agent can be faked).
- [x] The session cookie is `HttpOnly`, `SameSite=Lax` and `Secure` on HTTPS, with `session.use_strict_mode=1`.
- [x] Remember-me: only `hash('sha256', token)` is stored in `users.remember_token`. The cookie is `httponly`, `samesite=Lax` and `secure` on HTTPS. A new token is issued on every login with "Remember me", and it is cleared on logout and on password change.
- [x] Login failures show one generic message, and unknown users are verified against a dummy hash so response timing gives nothing away.

## 8. Additional Measures

- [x] Errors never leak details: `display_errors = 0` (set in `public/index.php`), errors go to `error_log()`, and a global exception handler shows a friendly 500 page.
- [x] Database credentials live only in `config/database.php`. `config/`, `app/`, `sql/` and `storage/` all return 403 (`Require all denied`).
- [x] Unknown routes return 404 and wrong HTTP methods return 405. A GET never changes data, and deletions need a POST confirmation.
- [x] `public/.htaccess` also turns off `display_errors` / `display_startup_errors`, so even PHP startup warnings (e.g. a POST over `post_max_size`, answered with 413) stay hidden on XAMPP.
- [x] The session cookie has its own name (`product_app_session`), so other apps on the same `localhost` cannot share or wipe this app's session.

Recommended for a real deployment (server configuration, not part of this repo): `php.ini` with `display_errors = Off`, `log_errors = On`, `session.cookie_secure = 1` behind HTTPS.

## Before → after (examples for the demo)

| Vulnerability | Before (vulnerable pattern) | After (this app) |
|---|---|---|
| SQL injection | `"SELECT * FROM users WHERE $column = '$value'"` | `UserModel::FIND[...]` fixed SQL + `execute([$value])` |
| XSS | `<td><?= $product['name'] ?></td>` | `<td><?= e($product['name']) ?></td>` |
| CSRF | form without a token; a POST from any site is accepted | hidden `csrf_token` + `Router` returns 403 when it is missing or wrong |
