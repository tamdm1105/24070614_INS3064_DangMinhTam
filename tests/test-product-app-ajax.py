"""Homework 15 acceptance tests: jQuery + AJAX for product_app/.

1. ApiTests drive the JSON API over HTTP (format, status codes, Content-Type, CSRF, auth, search/filter, upload, delete).
2. BrowserTests run the real page in headless Chrome (Playwright) and check what the user sees: list loaded via
   XHR, 300 ms debounced live search, category filter, add-in-a-modal with file upload, delete with confirm +
   fade-out, spinner, and error notifications with Retry. Skipped when Playwright/Chrome or the jQuery CDN is missing.
"""
import json
import os
import pathlib
import re
import struct
import sys
import unittest
import urllib.parse
import urllib.request
import zlib

sys.path.insert(0, os.path.dirname(__file__))
from php_mysql_stack import Stack  # noqa: E402

APP_DIR = pathlib.Path(__file__).resolve().parent.parent / "product_app"
STACK = Stack("hw15", APP_DIR, 18150, "product_app", copy=True)
CSRF = re.compile(r'name="csrf_token" value="([0-9a-f]{64})"')
def _png(width=2, height=2):
    """A real, tiny PNG image."""
    def chunk(kind, data):
        return struct.pack(">I", len(data)) + kind + data + struct.pack(">I", zlib.crc32(kind + data))
    raw = b"".join(b"\x00" + b"\x00\x80\xff" * width for _ in range(height))
    return (b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", width, height, 8, 2, 0, 0, 0))
            + chunk(b"IDAT", zlib.compress(raw)) + chunk(b"IEND", b""))


PNG = _png()


def route(path, **params):
    return "public/index.php?" + urllib.parse.urlencode({"route": path, **params})


def reset_app():
    STACK.import_sql(APP_DIR / "sql/schema.sql")  # 5 categories, 24 products, demo / Demo@12345
    served = pathlib.Path(STACK.served_dir)
    for f in (served / "public/uploads").iterdir():
        if f.name not in (".gitkeep", ".htaccess"):
            f.unlink()
    for f in (served / "storage/ratelimit").glob("*.json"):
        f.unlink()


def setUpModule():
    STACK.start()


def tearDownModule():
    STACK.stop()


class ApiTests(unittest.TestCase):
    def setUp(self):
        reset_app()
        self.client = STACK.client()
        token = CSRF.search(self.client.get(route("/login"))[2]).group(1)
        self.client.post(route("/login"), {"csrf_token": token, "login": "demo", "password": "Demo@12345"})
        self.token = CSRF.search(self.client.get(route("/products"))[2]).group(1)

    def api(self, path, method="GET", token=True, **params):
        headers = {"X-Requested-With": "XMLHttpRequest", **({"X-CSRF-Token": self.token} if token else {})}
        status, _, body, resp_headers = self.client.request(route(path, **params), None, headers, method)
        self.assertEqual(resp_headers.get("Content-Type"), "application/json; charset=utf-8", path)
        return status, json.loads(body)

    def test_list_search_filter_and_format(self):
        status, res = self.api("/api/products")
        self.assertEqual(status, 200)
        self.assertEqual(set(res), {"success", "data", "meta", "message"})
        self.assertTrue(res["success"])
        self.assertEqual(len(res["data"]), 10)
        self.assertEqual(res["meta"], {"total": 24, "page": 1, "pages": 3, "per_page": 10})
        first = res["data"][0]
        self.assertEqual(first["name"], "Sổ tay lập trình")  # newest first, UTF-8 kept
        for key in ["id", "name", "price", "price_formatted", "category_id", "category_name", "image_url", "urls"]:
            self.assertIn(key, first)
        self.assertEqual([p["name"] for p in self.api("/api/products", search="galaxy")[1]["data"]], ["Samsung Galaxy S24"])
        self.assertEqual(self.api("/api/products", category_id=4)[1]["meta"]["total"], 5)
        both = self.api("/api/products", search="Head", category_id=4)[1]["data"]
        self.assertEqual([p["name"] for p in both], ["Head First Design Patterns"])
        self.assertEqual(self.api("/api/products", search="%")[1]["data"], [])  # wildcard is literal
        self.assertEqual(self.api("/api/products", page=3)[1]["meta"]["page"], 3)
        self.assertEqual(len(self.api("/api/products", page=3)[1]["data"]), 4)

    def test_categories(self):
        status, res = self.api("/api/categories")
        self.assertEqual(status, 200)
        self.assertEqual(len(res["data"]), 5)
        self.assertEqual(set(res["data"][0]), {"id", "name", "product_count"})

    def test_create_with_image_returns_201(self):
        status, _, body, headers = self.client.post(
            route("/api/products"), {"csrf_token": self.token, "name": "Chuột Logitech", "price": "450000", "category_id": "3"},
            {"image": ("mouse.png", PNG, "image/png")})
        res = json.loads(body)
        self.assertEqual(status, 201)
        self.assertTrue(res["success"])
        self.assertEqual(res["message"], "Product created successfully.")
        self.assertEqual(res["data"]["name"], "Chuột Logitech")
        self.assertEqual(res["data"]["price_formatted"], "450.000 ₫")
        self.assertRegex(res["data"]["image_url"], r"^uploads/[0-9a-f]{32}\.png$")
        self.assertEqual(self.client.get("public/" + res["data"]["image_url"])[0], 200)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "25")

    def test_validation_errors_return_400(self):
        status, _, body, _ = self.client.post(route("/api/products"), {"csrf_token": self.token, "name": " ", "price": "abc"})
        res = json.loads(body)
        self.assertEqual(status, 400)
        self.assertEqual((res["success"], res["message"]), (False, "Validation failed"))
        self.assertEqual(set(res["errors"]), {"name", "price"})
        status, _, body, _ = self.client.post(route("/api/products"), {"csrf_token": self.token, "name": "X", "price": "1"},
                                              {"image": ("evil.png", b"<?php echo 1;", "image/png")})
        self.assertEqual((status, set(json.loads(body)["errors"])), (400, {"image"}))
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "24")

    def test_delete_and_not_found(self):
        status, res = self.api("/api/products/5", "DELETE")
        self.assertEqual((status, res["success"], res["message"]), (200, True, "Product deleted successfully."))
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products WHERE id=5"), "0")
        status, res = self.api("/api/products/5", "DELETE")
        self.assertEqual((status, res["success"]), (404, False))
        self.assertEqual(self.api("/api/products/abc", "DELETE")[0], 404)
        self.assertEqual(self.api("/api/products/1", "DELETE", token=False)[0], 403)

    def test_status_codes_for_auth_unknown_routes_and_methods(self):
        self.assertEqual(self.api("/api/nope")[0], 404)
        self.assertEqual(self.api("/api/products/1")[0], 405)  # only DELETE exists for /api/products/{id}
        guest = STACK.client()
        status, _, body, headers = guest.request(route("/api/products"), headers={"X-Requested-With": "XMLHttpRequest"})
        self.assertEqual((status, json.loads(body)["success"]), (401, False))
        self.assertIn("application/json", headers.get("Content-Type"))

    def test_json_is_escaped_and_security_headers_kept(self):
        self.client.post(route("/api/products"), {"csrf_token": self.token, "name": "<script>alert(1)</script>", "price": "1"})
        status, _, body, headers = self.client.request(route("/api/products"))
        self.assertNotIn("<script>", body)  # JSON_HEX_TAG
        self.assertEqual(json.loads(body)["data"][0]["name"], "<script>alert(1)</script>")
        self.assertEqual(headers.get("X-Content-Type-Options"), "nosniff")

    def test_page_is_wired_for_ajax(self):
        html = self.client.get(route("/products"))[2]
        self.assertIn(f'<meta name="csrf-token" content="{self.token}">', html)
        self.assertIn('src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-', html)
        self.assertIn('<script src="js/app.js"></script>', html)
        for marker in ['id="product-table"', 'id="search-input"', 'id="category-filter"', 'id="spinner"',
                       'id="notifications"', '<dialog id="product-modal"']:
            self.assertIn(marker, html)
        self.assertEqual(html.count('<td class="product-name">'), 10)  # server-rendered rows: works without JS
        js = (APP_DIR / "public/js/app.js").read_text()
        for needle in ["$.ajax(", "$.get(", "300)", "new FormData(", "'X-Requested-With': 'XMLHttpRequest'", "fadeOut("]:
            self.assertIn(needle, js)
        self.assertNotIn("fetch(", js)

    def test_zz_no_php_warnings(self):
        self.assertEqual(STACK.php_errors(), "")


def browser_available():
    try:
        from playwright.sync_api import sync_playwright  # noqa: F401
        urllib.request.urlopen("https://code.jquery.com/jquery-3.7.1.min.js", timeout=10).close()
        return True
    except Exception:
        return False


@unittest.skipUnless(browser_available(), "needs Playwright + Chrome and access to code.jquery.com")
class BrowserTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        from playwright.sync_api import sync_playwright
        cls.pw = sync_playwright().start()
        cls.browser = cls.pw.chromium.launch(channel="chrome")

    @classmethod
    def tearDownClass(cls):
        cls.browser.close()
        cls.pw.stop()

    def setUp(self):
        reset_app()
        self.context = self.browser.new_context()
        self.page = self.context.new_page()
        self.api_requests = []
        self.page.on("request", lambda r: "api%2Fproducts" in r.url and self.api_requests.append(r))
        self.page.goto(STACK.base + route("/login"))
        self.page.fill("input[name=login]", "demo")
        self.page.fill("input[name=password]", "Demo@12345")
        with self.page.expect_response(lambda r: "api%2Fproducts" in r.url):  # first load goes through the API
            self.page.click("button[type=submit]")
        self.wait_idle()
        self.page.evaluate("window.__noReload = true")  # disappears if the page ever reloads

    def tearDown(self):
        self.context.close()

    def wait_until(self, js, timeout=5.0):
        """Polls a JS expression with evaluate() (wait_for_function needs eval, which the app's CSP blocks)."""
        for _ in range(int(timeout / 0.05)):
            if self.page.evaluate(js):
                return
            self.page.wait_for_timeout(50)
        self.fail("timed out waiting for " + js)

    def wait_idle(self):
        self.wait_until("$.active === 0 && $(':animated').length === 0")

    def names(self):
        return self.page.locator("#product-table tbody td.product-name").all_inner_texts()

    def assert_no_reload(self):
        self.assertTrue(self.page.evaluate("window.__noReload === true"))

    def test_list_live_search_debounce_and_category_filter(self):
        self.assertEqual(len(self.names()), 10)
        self.assertEqual(self.api_requests[0].headers.get("x-requested-with"), "XMLHttpRequest")
        self.assertFalse(self.page.is_visible("#reset-filters"))  # nothing to reset yet
        before = len(self.api_requests)
        self.page.locator("#search-input").press_sequentially("galaxy", delay=60)  # faster than 300 ms
        self.page.wait_for_timeout(700)
        self.wait_idle()
        searches = self.api_requests[before:]
        self.assertEqual(len(searches), 1, [r.url for r in searches])  # one request per pause, not per key
        self.assertIn("search=galaxy", searches[0].url)
        self.assertEqual(self.names(), ["Samsung Galaxy S24"])
        self.assertTrue(self.page.is_visible("#reset-filters"))
        self.page.fill("#search-input", "Head")
        self.page.select_option("#category-filter", "4")  # combined with the search term
        self.page.wait_for_timeout(500)
        self.wait_idle()
        self.assertEqual(self.names(), ["Head First Design Patterns"])
        self.page.fill("#search-input", "")  # empty search -> whole category again
        self.page.wait_for_timeout(500)
        self.wait_idle()
        self.assertEqual(len(self.names()), 5)
        self.assertIn("5 product(s)", self.page.inner_text("#product-count"))
        self.assert_no_reload()

    def test_pagination_via_ajax(self):
        self.page.click("#pagination a:has-text('3')")
        self.wait_idle()
        self.assertEqual(len(self.names()), 4)
        self.assertIn("page 3 of 3", self.page.inner_text("#product-count"))
        self.assert_no_reload()

    def test_add_product_in_modal_with_validation_and_upload(self):
        self.page.click("#add-product-btn")
        self.assertTrue(self.page.is_visible("#product-modal"))
        self.page.click("#product-modal button[type=submit]")  # empty form -> errors inside the modal
        self.page.wait_for_selector("#product-modal .field-error")
        self.assertIn("Name is required.", self.page.inner_text("#product-modal"))
        self.assertTrue(self.page.is_visible("#product-modal"))
        self.page.fill("#product-modal input[name=name]", "Tai nghe Sony")
        self.page.fill("#product-modal input[name=price]", "2490000")
        self.page.select_option("#product-modal select[name=category_id]", "1")
        self.page.set_input_files("#product-modal input[name=image]",
                                  {"name": "sony.png", "mimeType": "image/png", "buffer": PNG})
        self.page.click("#product-modal button[type=submit]")
        self.page.wait_for_selector(".notification-success")
        self.assertIn("Product created successfully.", self.page.inner_text("#notifications"))
        self.assertFalse(self.page.is_visible("#product-modal"))
        self.assertEqual(self.names()[0], "Tai nghe Sony")
        self.assertRegex(self.page.get_attribute("#product-table tbody tr:first-child img", "src"), r"^uploads/[0-9a-f]{32}\.png$")
        self.assertEqual(len(self.names()), 10)
        self.assertIn("25", self.page.inner_text("#product-count"))
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products WHERE name='Tai nghe Sony' AND image IS NOT NULL"), "1")
        self.page.wait_for_selector(".notification-success", state="detached", timeout=6000)  # auto-dismissed
        self.assert_no_reload()

    def test_modal_shows_spinner_and_errors_on_top_and_respects_filters(self):
        self.page.fill("#search-input", "galaxy")
        self.page.wait_for_timeout(500)
        self.wait_idle()
        held = []
        create = re.compile(r"api%2Fproducts$")  # the POST (list GETs carry ?search=...)
        self.page.route(create, lambda r: held.append(r))
        self.page.click("#add-product-btn")
        self.page.fill("#product-modal input[name=name]", "Banana Unrelated")
        self.page.fill("#product-modal input[name=price]", "1")
        self.page.click("#product-modal button[type=submit]")
        while not held:
            self.page.wait_for_timeout(20)
        on_top = "document.elementFromPoint(innerWidth / 2, innerHeight / 2).closest('#spinner') !== null"
        self.assertTrue(self.page.evaluate(on_top))  # spinner above the open modal, not hidden behind it
        held.pop().fulfill(status=500, body="Fatal error")
        self.page.wait_for_selector(".notification-error")
        box = self.page.locator(".notification-error .notification-close").bounding_box()
        hit = f"document.elementFromPoint({box['x'] + box['width'] / 2}, {box['y'] + box['height'] / 2}).closest('.notification') !== null"
        self.assertTrue(self.page.evaluate(hit))  # the error can be read and dismissed while the modal is open
        self.page.unroute(create)
        self.page.click("#product-modal button[type=submit]")
        self.page.wait_for_selector(".notification-success")
        self.wait_idle()
        self.assertEqual(self.names(), ["Samsung Galaxy S24"])  # new product does not match "galaxy"
        self.assertIn("1 product(s)", self.page.inner_text("#product-count"))
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products WHERE name='Banana Unrelated'"), "1")
        self.assert_no_reload()

    def test_delete_with_confirm_and_fade_out(self):
        first = self.names()[0]
        self.page.once("dialog", lambda d: d.dismiss())  # "Cancel" -> nothing happens
        self.page.click("#product-table tbody tr:first-child .js-delete")
        self.page.wait_for_timeout(300)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "24")
        self.page.once("dialog", lambda d: d.accept())
        with self.page.expect_request(lambda r: r.method == "DELETE") as deleted:
            self.page.click("#product-table tbody tr:first-child .js-delete")
        self.assertEqual(deleted.value.headers.get("x-csrf-token"), self.page.get_attribute("meta[name=csrf-token]", "content"))
        self.page.wait_for_selector(".notification-success")
        self.wait_until("$('#product-table tbody tr').length === 10")
        self.wait_idle()
        self.assertNotIn(first, self.names())
        self.assertEqual(len(self.names()), 10)  # page refilled from the API
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "23")
        self.assert_no_reload()

    def test_spinner_and_error_handling_with_retry(self):
        held = []
        self.page.route(re.compile(r"api%2Fproducts"), lambda r: held.append(r))  # hold the next API call
        self.page.fill("#search-input", "dell")
        self.page.wait_for_selector("#spinner", state="visible")  # spinner while the request is pending
        while not held:
            self.page.wait_for_timeout(20)
        held.pop().abort("internetdisconnected")  # network failure
        self.page.wait_for_selector(".notification-error")
        self.assertIn("Network error", self.page.inner_text("#notifications"))
        self.page.wait_for_selector("#spinner", state="hidden")  # hidden on error too
        self.page.unroute(re.compile(r"api%2Fproducts"))
        self.page.route(re.compile(r"api%2Fproducts"), lambda r: r.fulfill(status=500, body="Fatal error"))
        self.page.click(".notification-error button:has-text('Retry')")
        self.wait_until("$('.notification-error').text().includes('Something went wrong. Please try again.')")
        self.page.unroute(re.compile(r"api%2Fproducts"))
        self.page.locator(".notification-error button:has-text('Retry')").last.click()
        self.wait_idle()
        self.assertEqual(sorted(self.names()), ["Dell Inspiron 14", "Dell UltraSharp U2424H"])
        self.assert_no_reload()


if __name__ == "__main__":
    unittest.main(verbosity=2)
