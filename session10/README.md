# Homework 10: PHP with MySQL (Contact Manager)

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

A contact manager: CRUD app on PDO (MySQL), every query a prepared statement:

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

**XAMPP:** copy this `session10/` folder to `htdocs/INS3064/`, import `setup.sql` in phpMyAdmin, open `http://localhost/INS3064/session10/`. Settings in `config.php` default to `localhost` / `root` / empty password.

`submissions/homework10.zip` is the LMS upload. Homework 11 (`session11/`) refactors this app to OOP + MVC.

Test: `python3 tests/test-contact-manager.py` on branch `hw10` (on `main` this test checks the Homework 11 version).
