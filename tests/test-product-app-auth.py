"""Homework 13 acceptance tests: authentication for product_app/ (register, login, sessions,
remember-me cookie, logout, protected routes, profile, change password).

Runs the app on real MySQL 8.4 + PHP 8.3/Apache and drives it over HTTP with cookie-aware clients.
"""
import hashlib
import os
import pathlib
import re
import sys
import unittest
import urllib.parse

sys.path.insert(0, os.path.dirname(__file__))
from php_mysql_stack import Client, Stack  # noqa: E402

APP_DIR = pathlib.Path(__file__).resolve().parent.parent / "product_app"
STACK = Stack("hw13", APP_DIR, 18130, "product_app", copy=True)
CSRF = re.compile(r'name="csrf_token" value="([0-9a-f]{64})"')


def route(path, **params):
    return "public/index.php?" + urllib.parse.urlencode({"route": path, **params})


class AuthTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        STACK.start()

    @classmethod
    def tearDownClass(cls):
        STACK.stop()

    def setUp(self):
        STACK.import_sql(APP_DIR / "sql/schema.sql")  # demo / Demo@12345
        for f in (pathlib.Path(STACK.served_dir) / "storage/ratelimit").glob("*.json"):
            f.unlink()  # login rate-limit counters from earlier tests
        self.client = STACK.client()

    # ---- helpers ----
    def csrf(self, client=None, page="/login"):
        return CSRF.search((client or self.client).get(route(page))[2]).group(1)

    def post(self, path, fields, client=None, token_page="/login"):
        client = client or self.client
        return client.post(route(path), {"csrf_token": self.csrf(client, token_page), **fields})

    def login(self, login="demo", password="Demo@12345", remember=False, client=None):
        fields = {"login": login, "password": password, **({"remember": "1"} if remember else {})}
        return self.post("/login", fields, client)

    def logged_in(self, client=None):
        _, url, body, _ = (client or self.client).get(route("/products"))
        return "route=%2Fproducts" in url and "Log out" in body

    def register(self, **overrides):
        fields = {"username": "minhtam", "email": "tam@vnu.edu.vn", "password": "Secret#2026",
                  "confirm_password": "Secret#2026", **overrides}
        return self.post("/register", fields)

    # ---- protected routes ----
    def test_protected_routes_redirect_to_login(self):
        for page in ["/products", "/categories", "/products/create", "/profile", "/password", "/"]:
            _, url, body, _ = self.client.get(route(page))
            self.assertIn("route=%2Flogin", url, page)
            self.assertIn("Please log in to continue.", body)
        self.assertEqual(self.client.post(route("/products/store"), {"name": "x", "price": "1"})[0], 403)  # no token
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "24")

    def test_logged_in_users_cannot_open_login_or_register(self):
        self.login()
        for page in ["/login", "/register"]:
            _, url, _, _ = self.client.get(route(page))
            self.assertIn("route=%2Fproducts", url, page)

    # ---- registration ----
    def test_register_hashes_password_and_redirects_to_login(self):
        _, url, body, _ = self.register()
        self.assertIn("route=%2Flogin", url)
        self.assertIn("Registration successful. Please log in.", body)
        stored = STACK.sql("SELECT password FROM users WHERE username='minhtam'")
        self.assertRegex(stored, r"^\$2y\$10\$.{53}$")  # bcrypt via password_hash(), never plain text
        self.assertTrue(self.login("tam@vnu.edu.vn", "Secret#2026")[1].endswith("route=%2Fproducts"))

    def test_register_validation(self):
        cases = [({"username": "demo"}, "already taken"), ({"email": "DEMO@example.com"}, "already registered"),
                 ({"email": "bad"}, "valid email"), ({"username": "a b"}, "Username must be"),
                 ({"password": "short", "confirm_password": "short"}, "at least 8 characters"),
                 ({"confirm_password": "Different#1"}, "Passwords do not match.")]
        for fields, message in cases:
            _, _, body, _ = self.register(**fields)
            self.assertIn(message, body, fields)
        self.assertIn('value="minhtam"', body)  # sticky
        self.assertNotIn("Secret#2026", body)    # passwords are never echoed
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM users"), "1")

    # ---- login / session ----
    def test_login_with_username_or_email_and_session_regenerated(self):
        self.client.get(route("/login"))
        before = self.client.cookie("product_app_session").value
        _, url, body, _ = self.login()
        self.assertIn("route=%2Fproducts", url)
        self.assertIn("Welcome back, demo!", body)
        self.assertNotEqual(self.client.cookie("product_app_session").value, before)  # session_regenerate_id(true)
        other = STACK.client()
        self.login("demo@example.com", client=other)
        self.assertTrue(self.logged_in(other))

    def test_wrong_credentials_show_generic_error(self):
        for login, password in [("demo", "wrong-pass"), ("nobody", "Demo@12345")]:
            _, url, body, _ = self.login(login, password)
            self.assertIn("route=%2Flogin", url)
            self.assertIn("Invalid username/email or password.", body)
        self.assertFalse(self.logged_in())

    def test_session_cookie_flags(self):
        raw = Client(STACK.base, follow=False)
        _, _, _, headers = raw.get(route("/login"))
        cookie = headers.get("Set-Cookie")
        self.assertTrue(cookie.startswith("product_app_session="), cookie)
        self.assertIn("HttpOnly", cookie)
        self.assertIn("SameSite=Lax", cookie)

    def test_session_from_another_browser_is_rejected(self):
        self.login()
        _, url, _, _ = self.client.request(route("/products"), headers={"User-Agent": "EvilBrowser/1.0"})
        self.assertIn("route=%2Flogin", url)

    # ---- remember me ----
    def test_remember_me_sets_hashed_token_and_auto_logs_in(self):
        raw = Client(STACK.base, follow=False)
        token = self.csrf(raw)
        _, _, _, headers = raw.post(route("/login"), {"csrf_token": token, "login": "demo", "password": "Demo@12345", "remember": "1"})
        set_cookie = next(h for h in headers.get_all("Set-Cookie") if h.startswith("remember_me="))
        for flag in ["HttpOnly", "SameSite=Lax", "Max-Age=2592000", "path=/"]:
            self.assertIn(flag, set_cookie)
        value = urllib.parse.unquote(re.match(r"remember_me=([^;]+)", set_cookie).group(1))
        user_id, secret = value.split(":")
        self.assertEqual(STACK.sql("SELECT remember_token FROM users WHERE username='demo'"),
                         hashlib.sha256(secret.encode()).hexdigest())  # only the hash is stored

        browser = STACK.client()  # new browser: no session, only the cookie
        _, _, _, headers = browser.request(route("/products"), headers={"Cookie": f"remember_me={value}"})
        self.assertTrue(self.logged_in(browser))
        tabs = [STACK.client() for _ in range(3)]  # several tabs restoring at once all stay logged in (no rotation race)
        for tab in tabs:
            tab.request(route("/products"), headers={"Cookie": f"remember_me={value}"})
        self.assertTrue(all(self.logged_in(tab) for tab in tabs))

        self.post("/logout", {}, client=browser, token_page="/products")
        thief = STACK.client()  # after logout the copied cookie no longer works
        _, url, _, _ = thief.request(route("/products"), headers={"Cookie": f"remember_me={value}"})
        self.assertIn("route=%2Flogin", url)

    def test_logout_clears_session_cookie_and_db_token(self):
        self.login(remember=True)
        self.assertIsNotNone(self.client.cookie("remember_me"))
        _, url, body, _ = self.post("/logout", {}, token_page="/products")
        self.assertIn("route=%2Flogin", url)
        self.assertIn("You have been logged out.", body)
        self.assertIsNone(self.client.cookie("remember_me"))
        self.assertEqual(STACK.sql("SELECT remember_token IS NULL FROM users WHERE username='demo'"), "1")
        self.assertFalse(self.logged_in())

    def test_logout_requires_post_with_csrf(self):
        self.login()
        self.assertEqual(self.client.post(route("/logout"), {})[0], 403)
        self.assertTrue(self.logged_in())
        self.assertEqual(self.client.get(route("/logout"))[0], 405)

    # ---- profile / password ----
    def test_profile_shows_user_and_updates_email(self):
        self.login()
        body = self.client.get(route("/profile"))[2]
        for text in ["demo", "demo@example.com", "2026-12-01 08:00"]:
            self.assertIn(text, body)
        STACK.sql("INSERT INTO users (username, email, password) VALUES ('other', 'tam@vnu.edu.vn', 'x')")  # clash target
        _, _, body, _ = self.post("/profile/email", {"email": "tam@vnu.edu.vn"}, token_page="/profile")
        self.assertIn("already registered", body)
        _, _, body, _ = self.post("/profile/email", {"email": "demo.new@example.com"}, token_page="/profile")
        self.assertIn("Your email was updated.", body)
        self.assertEqual(STACK.sql("SELECT email FROM users WHERE username='demo'"), "demo.new@example.com")

    def test_change_password(self):
        self.login(remember=True)
        _, _, body, _ = self.post("/password", {"current_password": "nope", "new_password": "NewPass#2026",
                                                "confirm_password": "NewPass#2026"}, token_page="/password")
        self.assertIn("Current password is incorrect.", body)
        _, _, body, _ = self.post("/password", {"current_password": "Demo@12345", "new_password": "NewPass#2026",
                                                "confirm_password": "NewPass#2026"}, token_page="/password")
        self.assertIn("Your password was changed.", body)
        self.assertEqual(STACK.sql("SELECT remember_token IS NULL FROM users WHERE username='demo'"), "1")
        fresh = STACK.client()
        self.assertIn("Invalid", self.login(password="Demo@12345", client=fresh)[2])
        self.assertIn("route=%2Fproducts", self.login(password="NewPass#2026", client=fresh)[1])

    def test_zz_no_php_warnings(self):
        self.assertEqual(STACK.php_errors(), "")


if __name__ == "__main__":
    unittest.main(verbosity=2)
