# Homework 1: Introduction to PHP (Personal Portfolio)

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

**Homework 01 demo:** https://youtu.be/W3O7eFfkScY

[![Watch the Homework 01 demo on YouTube](https://img.youtube.com/vi/W3O7eFfkScY/hqdefault.jpg)](https://youtu.be/W3O7eFfkScY)

`portfolio.php` is a single self-contained page: name, student ID, bio and a profile-photo placeholder, education (2 entries), 6 skills with a self-assessed level and progress bar, hobbies, and a footer `Last updated: <?= date('d M Y, H:i') ?>` generated on every request. All data sits in PHP variables at the top of the file and is printed with `echo` / `<?= ?>`; string interpolation (`"$name · Portfolio"`, `"Hi, I'm {$name}"`) and concatenation are both used. Embedded CSS only (no frameworks), responsive.

- **Run:** XAMPP → `http://localhost/INS3064/session01/portfolio.php`, or `php -S localhost:8000` inside `session01/`.
- **Test:** `python3 tests/test-portfolio.py` (PHP 8.3 + Apache container).
