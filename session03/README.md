# Homework 3: Dynamic Websites and Forms (Registration & Survey)

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

**Homework 03 demo:** https://youtu.be/MGangYrSaMk

[![Watch the Homework 03 demo on YouTube](https://img.youtube.com/vi/MGangYrSaMk/hqdefault.jpg)](https://youtu.be/MGangYrSaMk)

A 3-page flow that shares data through `$_SESSION`: `register.php` (full name, email, password + confirm, age, gender) → `survey.php` (favorite language `<select>`, experience radio buttons, `interests[]` checkboxes) → `summary.php` (everything collected, with a "Start Over" button that runs `session_unset()` + `session_destroy()`). Each form POSTs to itself and is validated on the server (required fields, `FILTER_VALIDATE_EMAIL`, password ≥ 6 and matching, age 10–100 via `FILTER_VALIDATE_INT`, only known options, at least one interest); errors appear inline next to each field and the values are kept (never the passwords). On success `header('Location: …')` moves to the next page; later pages redirect back to `register.php` if the earlier step is missing. All output goes through `htmlspecialchars()`. Shared helpers and option lists: `common.php`; styles: `style.css`.

- **Run:** XAMPP → `http://localhost/INS3064/session03/register.php`.
- **Test:** `python3 tests/test-registration-survey.py` (guards, validation, full flow, escaping, Start Over).
