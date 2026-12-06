"""Homework 14 acceptance tests: security hardening of product_app/ (CSRF 403 on every POST, output escaping,
SQL-injection rules, security headers, login rate limiting, upload hardening, SECURITY_CHECKLIST.md).

Runs a writable copy of the app on real MySQL 8.4 + PHP 8.3/Apache and attacks it over HTTP.
"""
import json
from concurrent.futures import ThreadPoolExecutor
import os
import pathlib
import re
import sys
import unittest
import urllib.parse

sys.path.insert(0, os.path.dirname(__file__))
from php_mysql_stack import Client, Stack  # noqa: E402

APP_DIR = pathlib.Path(__file__).resolve().parent.parent / "product_app"
STACK = Stack("hw14", APP_DIR, 18140, "product_app", copy=True)
CSRF = re.compile(r'name="csrf_token" value="([0-9a-f]{64})"')
HEADERS = {
    "X-Content-Type-Options": "nosniff",
    "X-Frame-Options": "DENY",
    "X-XSS-Protection": "1; mode=block",
    "Referrer-Policy": "strict-origin-when-cross-origin",
    "Content-Security-Policy": "default-src 'self'; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
                               "script-src 'self' https://cdn.jsdelivr.net https://code.jquery.com",
}
POST_ROUTES = ["/login", "/register", "/logout", "/profile/email", "/password", "/products/store", "/products/update",
               "/products/delete", "/categories/store", "/categories/update", "/categories/delete", "/api/products"]
XSS = '"><script>alert(1)</script>'


def route(path, **params):
    return "public/index.php?" + urllib.parse.urlencode({"route": path, **params})


class SecurityTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        STACK.start()

    @classmethod
    def tearDownClass(cls):
        STACK.stop()

    def setUp(self):
        STACK.import_sql(APP_DIR / "sql/schema.sql")
        self.ratelimit = pathlib.Path(STACK.served_dir) / "storage/ratelimit"
        for f in self.ratelimit.glob("*.json"):
            f.unlink()
        self.client = STACK.client()

    # ---- helpers ----
    def token(self, client=None, page="/login"):
        return CSRF.search((client or self.client).get(route(page))[2]).group(1)

    def login(self, password="Demo@12345", client=None):
        client = client or self.client
        return client.post(route("/login"), {"csrf_token": self.token(client), "login": "demo", "password": password})

    def logged_in_client(self):
        client = STACK.client()
        self.login(client=client)
        return client

    # ---- 1. CSRF ----
    def test_every_post_route_rejects_missing_or_wrong_token_with_403(self):
        client = self.logged_in_client()
        for path in POST_ROUTES:
            for fields in ({"id": "1", "name": "x", "price": "1"}, {"csrf_token": "0" * 64, "id": "1", "name": "x", "price": "1"}):
                status, _, body, _ = client.post(route(path), fields)
                self.assertEqual(status, 403, (path, fields.get("csrf_token")))
                self.assertIn("security token (CSRF) is missing or invalid", body)  # HTML page or JSON (/api/)
        self.assertEqual(STACK.sql("SELECT (SELECT COUNT(*) FROM products), (SELECT COUNT(*) FROM categories)"), "24\t5")
        self.assertIn("Log out", client.get(route("/products"))[2])  # logout without token did nothing
        for token in (None, "0" * 64):  # AJAX DELETE is protected the same way
            headers = {"X-CSRF-Token": token} if token else {}
            status, _, body, _ = client.request(route("/api/products/1"), None, headers, "DELETE")
            self.assertEqual(status, 403)
            self.assertEqual(json.loads(body)["success"], False)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products WHERE id=1"), "1")

    def test_all_forms_carry_the_token_and_header_token_is_accepted(self):
        client = self.logged_in_client()
        for page in ["/products/create", route("/products/edit", id=1)[len("public/index.php?route="):],
                     "/categories/create", "/profile", "/password"]:
            body = client.get(route(page) if page.startswith("/") else "public/index.php?route=" + page)[2]
            forms = re.findall(r'<form method="post".*?</form>', body, re.S)
            self.assertTrue(forms, page)
            for form in forms:
                self.assertRegex(form, CSRF, page)
        token = self.token(client, "/products")
        status, url, _, _ = client.request(route("/products/store"), urllib.parse.urlencode(
            {"name": "Via header", "price": "1"}).encode(), {"X-CSRF-Token": token})
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products WHERE name='Via header'"), "1")

    # ---- 2. XSS ----
    def test_stored_xss_is_escaped_everywhere(self):
        client = self.logged_in_client()
        token = self.token(client, "/products")
        client.post(route("/categories/store"), {"csrf_token": token, "name": XSS, "description": XSS})
        cid = STACK.sql("SELECT id FROM categories WHERE name LIKE '%script%'")
        client.post(route("/products/store"), {"csrf_token": token, "name": XSS, "price": "1", "category_id": cid, "description": XSS})
        pid = STACK.sql("SELECT id FROM products WHERE name LIKE '%script%'")
        for page in [route("/products"), route("/products/show", id=pid), route("/products/edit", id=pid),
                     route("/products/delete", id=pid), route("/categories"), route("/categories/edit", id=cid),
                     route("/categories/delete", id=cid), route("/products", q=XSS)]:
            body = client.get(page)[2]
            self.assertNotIn("<script>alert(1)</script>", body, page)
            self.assertIn("&lt;script&gt;alert(1)&lt;/script&gt;", body, page)
        body = self.client.post(route("/login"), {"csrf_token": self.token(), "login": XSS, "password": "x"})[2]
        self.assertNotIn("<script>alert(1)</script>", body)

    def test_views_never_echo_unescaped_values(self):
        allowed = re.compile(r"^(e\(|nl2br\(e\(|\(int\) |csrf_field\(\)|\$content$|\$fieldError\(|\$invalid\(|\$i$|\$result\['(page|pages|total)'\]$"
                             r"|count\(|\$errors \?|\$product && |\$remember \?|\$error \?|\$o === |\$categoryId ===|\$values\[|\(string\) \$values|\$flash\['type'\]"
                             r"|\$current === |\$navClass\(|\$q !== |\$i === |\$filters \? )")
        for view in (APP_DIR / "app/views").rglob("*.php"):
            for expr in re.findall(r"<\?=\s*(.*?)\s*\?>", view.read_text(), re.S):
                self.assertRegex(expr, allowed, f"{view.relative_to(APP_DIR)}: <?= {expr} ?>")

    # ---- 3. SQL injection ----
    def test_models_use_static_prepared_sql_only(self):
        db = (APP_DIR / "app/core/Database.php").read_text()
        self.assertIn("PDO::ATTR_EMULATE_PREPARES   => false", db)
        for model in (APP_DIR / "app/models").glob("*.php"):
            code = model.read_text()
            self.assertNotRegex(code, r"->query\(|->exec\(", model.name)
            for sql in re.findall(r'prepare\(\s*"([^"]*)"', code):
                self.assertNotIn("$", sql, f"{model.name}: interpolated SQL {sql}")
        client = self.logged_in_client()
        for attack in ["' OR '1'='1", "1; DROP TABLE products; --", "%' UNION SELECT password FROM users -- "]:
            body = client.get(route("/products", q=attack, category_id="1 OR 1=1"))[2]
            self.assertIn("No products found.", body, attack)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "24")

    # ---- 4. headers ----
    def test_security_headers_on_every_response(self):
        raw = Client(STACK.base, follow=False)
        for page, expected in [(route("/login"), 200), (route("/products"), 302), (route("/nope"), 404)]:
            status, _, _, headers = raw.get(page)
            self.assertEqual(status, expected, page)
            for name, value in HEADERS.items():
                self.assertEqual(headers.get(name), value, (page, name))
            self.assertIsNone(headers.get("X-Powered-By"), page)
        status, _, _, headers = raw.get("public/css/style.css")  # static file served by Apache itself
        self.assertEqual(status, 200)
        for name, value in HEADERS.items():
            self.assertEqual(headers.get(name), value, ("style.css", name))

    # ---- 5. rate limiting ----
    def test_five_failed_logins_lock_the_ip_for_15_minutes(self):
        for _ in range(4):
            self.assertIn("Invalid username/email or password.", self.login("wrong-password")[2])
        body = self.login("wrong-password")[2]
        self.assertIn("Too many login attempts. Please try again in 15 minutes.", body)
        body = self.login()[2]  # even the right password is refused while locked
        self.assertIn("Too many login attempts", body)
        self.assertNotIn("Log out", self.client.get(route("/products"))[2])
        [state_file] = list(self.ratelimit.glob("*.json"))
        state = json.loads(state_file.read_text())
        self.assertEqual(len(state["attempts"]), 5)
        self.assertGreater(state["locked_until"], max(state["attempts"]) + 890)
        self.assertEqual(self.client.get(f"storage/ratelimit/{state_file.name}")[0], 403)

    def test_parallel_guesses_cannot_exceed_the_limit(self):
        clients = [STACK.client() for _ in range(20)]
        tokens = [self.token(c) for c in clients]
        def guess(i):
            return clients[i].post(route("/login"), {"csrf_token": tokens[i], "login": "demo", "password": "wrong"})[2]
        with ThreadPoolExecutor(20) as pool:
            bodies = list(pool.map(guess, range(20)))
        for body in bodies:
            self.assertRegex(body, "Invalid username/email or password|Too many login attempts")
        [state_file] = list(self.ratelimit.glob("*.json"))  # only 5 of the 20 guesses were counted and checked
        self.assertEqual(len(json.loads(state_file.read_text())["attempts"]), 5)
        self.assertIn("Too many login attempts", self.login()[2])

    def test_successful_login_resets_the_counter(self):
        for _ in range(4):
            self.login("wrong-password")
        self.assertIn("route=%2Fproducts", self.login()[1])
        other = STACK.client()
        for _ in range(4):
            self.assertIn("Invalid username/email", self.login("wrong-password", client=other)[2])

    # ---- 6. uploads ----
    def test_upload_hardening(self):
        client = self.logged_in_client()
        token = self.token(client, "/products")
        # Passes the extension + finfo checks (real PNG signature and IHDR chunk) but is a 0x0 "image" with a PHP payload.
        fake_png = b"\x89PNG\r\n\x1a\n\x00\x00\x00\x0dIHDR" + b"\x00" * 17 + b"<?php system($_GET['c']); ?>" * 10
        _, _, body, _ = client.post(route("/products/store"), {"csrf_token": token, "name": "Polyglot", "price": "1"},
                                    {"image": ("evil.png", fake_png, "image/png")})
        self.assertIn("not a valid image", body)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products WHERE name='Polyglot'"), "0")
        uploads = pathlib.Path(STACK.served_dir) / "public/uploads"
        self.assertTrue((uploads / ".htaccess").is_file())
        (uploads / "shell.php").write_text("<?php echo 'PWNED';")  # even if a script got there, it can't run
        status, _, body, _ = self.client.get("public/uploads/shell.php")
        self.assertEqual(status, 403)
        self.assertNotIn("PWNED", body)
        (uploads / "shell.php").unlink()

    # ---- 7/8. misc ----
    def test_source_and_storage_folders_are_not_served(self):
        for page in ["app/core/Csrf.php", "config/database.php", "sql/schema.sql", "storage/ratelimit/.gitkeep"]:
            self.assertEqual(self.client.get(page)[0], 403, page)

    def test_security_checklist_documents_all_sections(self):
        text = (APP_DIR / "SECURITY_CHECKLIST.md").read_text()
        for section in ["CSRF Protection", "XSS Prevention", "SQL Injection Prevention", "Security Headers",
                        "Rate Limiting", "File Upload Security", "Authentication Security", "Additional Measures"]:
            self.assertRegex(text, rf"## \d\. {section}")
        for ref in re.findall(r"`(app/[\w/.-]+\.php|public/[\w/.-]+|config/[\w/.-]+)`", text):
            self.assertTrue((APP_DIR / ref).exists(), ref)
        self.assertNotIn("- [ ]", text)

    def test_zz_no_php_warnings(self):
        self.assertEqual(STACK.php_errors(), "")


if __name__ == "__main__":
    unittest.main(verbosity=2)
