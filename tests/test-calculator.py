"""Homework 9 acceptance tests: run session09/calculator.php in a real PHP 8.3 + Apache container.

The app folder is copied to a temp dir (so the error log never lands in the repo), served at
/INS3064/session09/ with .htaccess enabled, and driven over HTTP with a cookie-aware client.
"""
import http.cookiejar
import os
import re
import shutil
import subprocess
import tempfile
import time
import unittest
import urllib.error
import urllib.parse
import urllib.request

CONTAINER = "ins3064-hw09-php-261115"
PORT = 18090
APP_DIR = os.path.join(os.path.dirname(__file__), "..", "session09")
BASE = f"http://127.0.0.1:{PORT}/INS3064/session09/"
LOG_LINE = re.compile(r'^\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\] (\w+): .+ \| Input: "(.*)" \| IP: \S+$')


def docker(*args):
    return subprocess.run(["docker", *args], text=True, capture_output=True)


class CalculatorTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.tmp = tempfile.mkdtemp()
        cls.app = os.path.join(cls.tmp, "session09")
        shutil.copytree(APP_DIR, cls.app)
        os.chmod(cls.app, 0o777)  # Apache (www-data) must be able to create the log
        docker("rm", "-f", CONTAINER)
        run = docker("run", "-d", "--name", CONTAINER, "-p", f"127.0.0.1:{PORT}:80",
                     "-v", f"{cls.app}:/var/www/html/INS3064/session09", "php:8.3-apache")
        assert run.returncode == 0, run.stderr
        # enable .htaccess (XAMPP default) and send every PHP warning/notice to a file we can inspect
        docker("exec", CONTAINER, "sh", "-c",
               "sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf && "
               "printf 'log_errors=On\\nerror_log=/tmp/php-errors.log\\n' > /usr/local/etc/php/conf.d/zz-test.ini && "
               "apache2ctl graceful")
        for _ in range(50):
            try:
                urllib.request.urlopen(BASE + "calculator.php", timeout=1)
                break
            except (urllib.error.URLError, ConnectionError):
                time.sleep(0.2)

    @classmethod
    def tearDownClass(cls):
        docker("rm", "-f", CONTAINER)
        shutil.rmtree(cls.tmp, ignore_errors=True)

    def setUp(self):
        self.client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def post(self, a="", op="+", b="", action="calculate"):
        data = urllib.parse.urlencode({"a": a, "op": op, "b": b, "action": action}).encode()
        return self.client.open(BASE + "calculator.php", data).read().decode()

    def log_lines(self):
        path = os.path.join(self.app, "calculator_errors.log")
        if not os.path.exists(path):
            return []
        with open(path, encoding="utf-8") as f:
            return f.read().splitlines()

    def assert_error(self, html, box, exception, input_text):
        self.assertIn(f'class="msg {box}"', html)
        self.assertNotIn('class="msg success"', html)
        last = self.log_lines()[-1]
        match = LOG_LINE.match(last)
        self.assertTrue(match, last)
        self.assertEqual(match.groups(), (exception, input_text))

    def test_get_shows_form_and_empty_history(self):
        html = self.client.open(BASE + "calculator.php").read().decode()
        for op in ["+", "-", "*", "/", "%", "**"]:
            self.assertIn(f'<option value="{op}"', html)
        self.assertIn("No calculations yet.", html)

    def test_operations_and_four_decimal_division(self):
        cases = [("7", "+", "5", "12"), ("7", "-", "10", "-3"), ("2.5", "*", "4", "10"),
                 ("10", "/", "4", "2.5000"), ("1", "/", "3", "0.3333"), ("10", "%", "3", "1"), ("2", "**", "10", "1024"),
                 ("-4", "%", "2", "0"), ("0.1", "+", "0.2", "0.3"), ("0.000000000001", "*", "1", "1.0E-12")]
        for a, op, b, expected in cases:
            html = self.post(a, op, b)
            self.assertIn(f"{a} {op} {b} = {expected}", html)
            self.assertIn('class="msg success"', html)

    def test_sticky_values(self):
        html = self.post("12", "*", "abc")
        self.assertIn('value="12"', html)
        self.assertIn('value="abc"', html)
        self.assertIn('<option value="*" selected>', html)

    def test_division_and_modulo_by_zero(self):
        self.assert_error(self.post("10", "/", "0"), "error", "DivisionByZeroException", "10 / 0")
        self.assert_error(self.post("10", "%", "0"), "error", "DivisionByZeroException", "10 % 0")
        self.assert_error(self.post("0", "**", "-1"), "error", "DivisionByZeroException", "0 ** -1")

    def test_invalid_input_and_operator(self):
        self.assert_error(self.post("abc", "+", "1"), "warning", "InvalidInputException", "abc + 1")
        self.assert_error(self.post("", "+", "1"), "warning", "InvalidInputException", " + 1")
        self.assert_error(self.post("4", "^", "2"), "warning", "InvalidOperatorException", "4 ^ 2")

    def test_overflow(self):
        self.assert_error(self.post("10", "**", "400"), "error", "OverflowException", "10 ** 400")
        self.assert_error(self.post("-8", "**", "0.5"), "error", "OverflowException", "-8 ** 0.5")

    def test_log_cannot_be_injected_or_downloaded(self):
        self.post("1\nFAKE LINE", "+", "1")
        self.assertTrue(all(LOG_LINE.match(line) for line in self.log_lines()))
        with self.assertRaises(urllib.error.HTTPError) as ctx:
            urllib.request.urlopen(BASE + "calculator_errors.log")
        self.assertEqual(ctx.exception.code, 403)

    def test_output_is_escaped(self):
        html = self.post("<script>", "+", "1")
        self.assertNotIn("<script>", html)
        self.assertIn("&lt;script&gt;", html)

    def test_history_newest_first_and_clear(self):
        self.post("1", "+", "1")
        self.post("10", "/", "0")  # errors are not added to history
        html = self.post("3", "*", "3")
        rows = re.findall(r"<tr><td>(.*?)</td><td>(.*?)</td>", html)
        self.assertEqual(rows, [("3 * 3", "9"), ("1 + 1", "2")])
        html = self.post(action="clear")
        self.assertIn("History cleared.", html)
        self.assertIn("No calculations yet.", html)

    def test_zz_no_php_warnings_or_raw_errors(self):
        html = self.post("abc", "/", "0")
        self.assertNotRegex(html, r"Stack trace|Fatal error|Warning:|\.php on line")
        php_log = docker("exec", CONTAINER, "sh", "-c", "cat /tmp/php-errors.log 2>/dev/null").stdout
        self.assertEqual(php_log, "", "PHP emitted warnings/notices:\n" + php_log)


if __name__ == "__main__":
    unittest.main(verbosity=2)
