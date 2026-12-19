# Homework 9: Error Handling and Debugging (Robust Calculator)

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

`calculator.php` is a single-file PHP calculator (`+ - * / % **`, sticky form, division shown to 4 decimals):

| Error | Handled by | Box |
|---|---|---|
| Non-numeric / empty input | `InvalidInputException` (custom) | yellow |
| Unsupported operator | `InvalidOperatorException` (custom) | yellow |
| `/ 0`, `% 0`, `0 ** negative` | `DivisionByZeroException` (custom) | red |
| Result is `INF` / `NAN` | `OverflowException` (SPL) | red |
| Anything else | generic `catch (Throwable)` | red |

Every caught error is appended to `calculator_errors.log` (same folder) as `[YYYY-MM-DD HH:MM:SS] Type: message | Input: "a op b" | IP: ip`; newlines in input are stripped so a line can't be forged. `.htaccess` denies web access to `*.log`. Successful calculations go to `$_SESSION['history']` (newest first, **Clear History** resets). Raw PHP errors are never displayed.

**XAMPP:** copy the `session09` folder to `htdocs/INS3064/` → open `http://localhost/INS3064/session09/calculator.php`. To demo the invalid-operator error, change an `<option value>` in DevTools; non-numeric input can be typed directly (the fields are plain text).

`submissions/homework09.zip` (LMS upload) = `calculator.php` + `.htaccess`. Test: `python3 tests/test-calculator.py` — starts a `php:8.3-apache` container, drives the page over HTTP and checks results, every exception + log line, 403 on the log, escaping, history and zero PHP warnings.
