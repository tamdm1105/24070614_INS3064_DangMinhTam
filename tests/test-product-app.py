"""Homework 12 acceptance tests: product_app/ (categories, products, image upload, pagination, search/filter).

Runs a writable copy of the app on real MySQL 8.4 + PHP 8.3/Apache and drives it over HTTP,
logged in as the demo account (product/category pages require login since Homework 13).
"""
import os
import pathlib
import re
import struct
import sys
import unittest
import urllib.parse
import zlib

sys.path.insert(0, os.path.dirname(__file__))
from php_mysql_stack import Stack  # noqa: E402

APP_DIR = pathlib.Path(__file__).resolve().parent.parent / "product_app"
STACK = Stack("hw12", APP_DIR, 18120, "product_app", copy=True)
CSRF = re.compile(r'name="csrf_token" value="([0-9a-f]{64})"')


def png(width=2, height=2):
    """A real, tiny PNG image."""
    def chunk(kind, data):
        return struct.pack(">I", len(data)) + kind + data + struct.pack(">I", zlib.crc32(kind + data))
    raw = b"".join(b"\x00" + b"\xff\x00\x00" * width for _ in range(height))
    return (b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", width, height, 8, 2, 0, 0, 0))
            + chunk(b"IDAT", zlib.compress(raw)) + chunk(b"IEND", b""))


GIF = b"GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;"


def route(path, **params):
    return "public/index.php?" + urllib.parse.urlencode({"route": path, **params})


class ProductAppTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        STACK.start()

    @classmethod
    def tearDownClass(cls):
        STACK.stop()

    def setUp(self):
        STACK.import_sql(APP_DIR / "sql/schema.sql")  # 5 categories, 24 products
        for name in self.uploads():  # files from earlier tests
            (pathlib.Path(STACK.served_dir) / "public/uploads" / name).unlink()
        for f in (pathlib.Path(STACK.served_dir) / "storage/ratelimit").glob("*.json"):
            f.unlink()
        self.client = STACK.client()
        login_form = self.get(route("/login"))[1]
        self.client.post(route("/login"), {"csrf_token": CSRF.search(login_form).group(1), "login": "demo", "password": "Demo@12345"})

    # ---- helpers ----
    def get(self, page):
        status, _, body, _ = self.client.get(page)
        return status, body

    def token(self):
        return CSRF.search(self.get(route("/products/create"))[1]).group(1)

    def post(self, path, fields, files=None, csrf=True):
        fields = {"csrf_token": self.token(), **fields} if csrf else fields
        _, url, body, _ = self.client.post(route(path), fields, files)
        return url, body

    @staticmethod
    def names(html):
        return re.findall(r'<td class="product-name"><a [^>]+>(.*?)</a>', html)

    @staticmethod
    def product(**overrides):
        return {"name": "Bàn phím Akko", "price": "1290000", "category_id": "3", "description": "Switch Jelly Pink.", **overrides}

    def uploads(self):
        return sorted(p.name for p in (pathlib.Path(STACK.served_dir) / "public/uploads").iterdir()
                      if p.name not in (".gitkeep", ".htaccess"))

    # ---- structure ----
    def test_required_files_exist(self):
        for rel in ["public/index.php", "public/css/style.css", "public/uploads/.gitkeep", "app/views/layout.php",
                    "app/controllers/CategoryController.php", "app/controllers/ProductController.php",
                    "app/models/CategoryModel.php", "app/models/ProductModel.php", "config/database.php",
                    "sql/schema.sql", "README.md"] + [f"app/views/{d}/{v}.php" for d in ("categories", "products")
                                                    for v in ("index", "create", "edit")]:
            self.assertTrue((APP_DIR / rel).is_file(), rel)

    def test_schema_foreign_key_sets_null(self):
        self.assertEqual(STACK.sql("SELECT DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS "
                                   "WHERE CONSTRAINT_SCHEMA='product_app' AND TABLE_NAME='products'"), "SET NULL")
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "24")

    # ---- list, pagination, search, filter ----
    def test_pagination_ten_per_page_and_clamping(self):
        html = self.get("public/")[1]
        self.assertEqual(len(self.names(html)), 10)
        self.assertIn("<strong>24</strong> product(s) · page 1 of 3", html)
        self.assertIn('<span class="current" aria-current="page">1</span>', html)
        self.assertIn("Next &raquo;", html)
        self.assertNotIn("&laquo; Previous", html)
        last = self.get(route("/products", page=3))[1]
        self.assertEqual(len(self.names(last)), 4)
        self.assertIn("&laquo; Previous", last)
        self.assertIn("page 3 of 3", self.get(route("/products", page=99))[1])
        self.assertEqual(self.names(html)[0], "Sổ tay lập trình")  # newest first

    def test_search_filter_combined_and_kept_in_page_links(self):
        self.assertEqual(self.names(self.get(route("/products", q="galaxy"))[1]), ["Samsung Galaxy S24"])
        self.assertEqual(len(self.names(self.get(route("/products", category_id=4))[1])), 5)
        self.assertEqual(self.names(self.get(route("/products", q="Head", category_id=4))[1]), ["Head First Design Patterns"])
        html = self.get(route("/products", q="o"))[1]  # many matches -> several pages
        self.assertIn('value="o"', html)
        self.assertRegex(html, r'href="index\.php\?route=%2Fproducts&amp;q=o&amp;page=2"')
        for attack in ["%", "' OR 1=1 -- "]:
            self.assertIn("No products found.", self.get(route("/products", q=attack))[1])

    # ---- create / validation / upload ----
    def test_create_with_image_redirects_and_shows_it(self):
        url, html = self.post("/products/store", self.product(), {"image": ("akko.png", png(), "image/png")})
        self.assertIn("route=%2Fproducts", url)
        self.assertIn('flash-success">Product created successfully.', html)
        image = STACK.sql("SELECT image FROM products WHERE name='Bàn phím Akko'")
        self.assertRegex(image, r"^[0-9a-f]{32}\.png$")
        self.assertEqual(self.uploads(), [image])
        self.assertIn(f'src="uploads/{image}"', html)
        self.assertEqual(self.get(f"public/uploads/{image}")[0], 200)
        self.assertNotIn("created successfully", self.get("public/")[1])  # flash shown once

    def test_create_without_image_and_uncategorized(self):
        self.post("/products/store", self.product(category_id="", price="0.5"))
        self.assertEqual(STACK.sql("SELECT price, category_id IS NULL, image IS NULL FROM products WHERE name='Bàn phím Akko'"),
                         "0.50\t1\t1")

    def test_invalid_fields_show_errors_and_keep_values(self):
        _, html = self.post("/products/store", self.product(name=" ", price="-5", category_id="999"))
        for msg in ["Name is required.", "Price must be a number", "choose a category"]:
            self.assertIn(msg, html)
        self.assertIn("Switch Jelly Pink.</textarea>", html)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "24")

    def test_rejected_uploads(self):
        cases = [("fake.png", b"<?php echo 'hi'; ?>", "image/png"),          # wrong content
                 ("shell.php", png(), "image/png"),                           # wrong extension
                 ("photo.jpg", GIF, "image/jpeg"),                            # extension/MIME mismatch
                 ("big.png", png() + b"\0" * (2 * 1024 * 1024), "image/png")]  # over 2 MB
        for name, content, ctype in cases:
            _, html = self.post("/products/store", self.product(), {"image": (name, content, ctype)})
            self.assertIn('class="field-error"', html, name)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "24")
        self.assertEqual(self.uploads(), [])

    def test_csrf_and_escaping(self):
        status, _, _, _ = self.client.post(route("/products/store"), self.product())
        self.assertEqual(status, 403)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "24")
        self.post("/products/store", self.product(name="<img src=x onerror=alert(1)>"))
        html = self.get("public/")[1]
        self.assertNotIn("<img src=x", html)
        self.assertIn("&lt;img src=x onerror=alert(1)&gt;", html)

    # ---- edit / delete ----
    def test_edit_replaces_image_and_delete_removes_it(self):
        self.post("/products/store", self.product(), {"image": ("a.png", png(), "image/png")})
        pid = STACK.sql("SELECT id FROM products WHERE name='Bàn phím Akko'")
        old = self.uploads()[0]
        html = self.get(route("/products/edit", id=pid))[1]
        self.assertIn('value="Bàn phím Akko"', html)
        self.assertIn('<option value="3" selected>', html)
        self.post("/products/update", self.product(id=pid, price="999000"))  # no new image -> keep old
        self.assertEqual(STACK.sql(f"SELECT price, image FROM products WHERE id={pid}"), f"999000.00\t{old}")
        _, html = self.post("/products/update", self.product(id=pid), {"image": ("b.gif", GIF, "image/gif")})
        self.assertIn("Product updated successfully.", html)
        new = STACK.sql(f"SELECT image FROM products WHERE id={pid}")
        self.assertTrue(new.endswith(".gif"))
        self.assertEqual(self.uploads(), [new])  # old file deleted
        self.assertIn("Delete this product?", self.get(route("/products/delete", id=pid))[1])
        _, html = self.post("/products/delete", {"id": pid})
        self.assertIn("Product deleted successfully.", html)
        self.assertEqual((STACK.sql(f"SELECT COUNT(*) FROM products WHERE id={pid}"), self.uploads()), ("0", []))

    def test_show_page_and_unknown_ids(self):
        html = self.get(route("/products/show", id=1))[1]
        self.assertIn("Dell Inspiron 14", html)
        self.assertIn("15.990.000 ₫", html)
        for page in [route("/products/show", id=999), route("/products/edit", id="x"), route("/categories/edit", id=999)]:
            self.assertEqual(self.get(page)[0], 404, page)

    # ---- categories ----
    def test_category_crud_and_delete_sets_products_null(self):
        _, html = self.post("/categories/store", {"name": "Tablets", "description": "Máy tính bảng"})
        self.assertIn("Category created successfully.", html)
        self.assertIn("Tablets", html)
        self.assertIn("already exists", self.post("/categories/store", {"name": "laptops", "description": ""})[1])
        cid = STACK.sql("SELECT id FROM categories WHERE name='Tablets'")
        self.post("/categories/update", {"id": cid, "name": "Tablets & iPads", "description": ""})
        self.assertEqual(STACK.sql(f"SELECT name FROM categories WHERE id={cid}"), "Tablets & iPads")
        self.assertIn("5 product(s) in this category", self.get(route("/categories/delete", id=1))[1])
        _, html = self.post("/categories/delete", {"id": "1"})
        self.assertIn("Category deleted successfully.", html)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products WHERE category_id IS NULL"), "6")
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM products"), "24")

    # ---- security of the folder layout ----
    def test_source_folders_not_served_and_root_redirects(self):
        for page in ["app/core/Database.php", "config/database.php", "sql/schema.sql"]:
            self.assertEqual(self.get(page)[0], 403, page)
        _, url, _, _ = self.client.get("")
        self.assertTrue(url.endswith("/product_app/public/"), url)

    def test_zz_no_php_warnings(self):
        self.assertEqual(STACK.php_errors(), "")


if __name__ == "__main__":
    unittest.main(verbosity=2)
