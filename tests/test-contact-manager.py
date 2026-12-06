"""Homework 11 acceptance tests: contact_manager/ (OOP + MVC refactor of Homework 10).

Runs the app on real MySQL 8.4 + PHP 8.3/Apache, drives every route through public/index.php over HTTP
(the same CRUD behaviour Homework 10 had), and checks the required MVC/OOP/autoloading structure.
"""
import os
import pathlib
import re
import sys
import unittest
import urllib.parse

sys.path.insert(0, os.path.dirname(__file__))
from php_mysql_stack import Stack  # noqa: E402

APP_DIR = pathlib.Path(__file__).resolve().parent.parent / "contact_manager"
STACK = Stack("hw11", APP_DIR, 18110, "contact_manager")
CSRF = re.compile(r'name="csrf" value="([0-9a-f]{64})"')


def route(path, **params):
    return "public/index.php?" + urllib.parse.urlencode({"route": path, **params})


class ContactManagerMvcTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        STACK.start()

    @classmethod
    def tearDownClass(cls):
        STACK.stop()

    def setUp(self):
        STACK.import_sql(APP_DIR / "setup.sql")  # every test starts from the 7 sample contacts
        self.client = STACK.client()

    # ---- helpers ----
    def get(self, page):
        status, _, body, _ = self.client.get(page)
        return status, body

    def post(self, path, fields, csrf=True):
        if csrf:
            fields = {"csrf": CSRF.search(self.get(route("/create"))[1]).group(1), **fields}
        _, url, body, _ = self.client.post(route(path), fields)
        return url, body

    @staticmethod
    def names(html):
        return re.findall(r"<tr>\s*<td>(.*?)</td>", html)

    @staticmethod
    def contact_form(**overrides):
        return {"name": "Ngô Bảo Châu", "email": "chau.ngo@vnu.edu.vn", "phone": "0901 234 567",
                "group_name": "Work", "notes": "Gặp ở hội thảo.", **overrides}

    # ---- structure (OOP, MVC, autoloading) ----
    def test_required_files_exist(self):
        for rel in ["public/index.php", "public/css/style.css", "app/core/Database.php", "app/core/Router.php",
                    "app/models/Model.php", "app/models/ContactModel.php", "app/controllers/ContactController.php",
                    "app/views/layout.php", "app/views/contacts/index.php", "app/views/contacts/create.php",
                    "app/views/contacts/edit.php", "config/database.php", "README.md"]:
            self.assertTrue((APP_DIR / rel).is_file(), rel)

    def test_oop_contracts(self):
        db = (APP_DIR / "app/core/Database.php").read_text()
        self.assertRegex(db, r"private function __construct")
        self.assertRegex(db, r"public static function getInstance\(\)")
        self.assertRegex(db, r"public function getConnection\(\)")
        model = (APP_DIR / "app/models/Model.php").read_text()
        self.assertRegex(model, r"abstract class Model")
        self.assertRegex(model, r"protected PDO \$db")
        self.assertIn("Database::getInstance()", model)
        self.assertRegex((APP_DIR / "app/models/ContactModel.php").read_text(), r"class ContactModel extends Model")
        ctrl = (APP_DIR / "app/controllers/ContactController.php").read_text()
        for action in ["index", "create", "store", "edit", "update", "delete"]:
            self.assertRegex(ctrl, rf"public function {action}\(\)")

    def test_classes_are_autoloaded_not_required(self):
        self.assertIn("spl_autoload_register", (APP_DIR / "public/index.php").read_text())
        for path in APP_DIR.rglob("*.php"):
            code = path.read_text()
            for target in re.findall(r"(?:require|include)(?:_once)?\s+(.+?);", code):
                self.assertNotRegex(target, r"(core|models|controllers)/[A-Z]\w*\.php", f"{path}: {target}")
            if path.name != "Database.php":
                self.assertNotIn("new PDO", code, path)

    def test_sql_only_in_models_and_prepared(self):
        for path in APP_DIR.rglob("*.php"):
            code = path.read_text()
            if "/models/" not in str(path):
                self.assertNotRegex(code, r"\b(SELECT|INSERT|UPDATE|DELETE)\b\s+\w", path)
            self.assertNotRegex(code, r"->query\(|->exec\(|mysqli", path)

    # ---- routing ----
    def test_root_redirects_to_public_and_source_is_not_served(self):
        status, url, _, _ = self.client.get("")
        self.assertEqual(status, 200)
        self.assertTrue(url.endswith("/contact_manager/public/"), url)
        for page in ["app/core/Database.php", "config/database.php", "app/views/layout.php"]:
            self.assertEqual(self.get(page)[0], 403, page)

    def test_unknown_route_404_and_wrong_method_405(self):
        status, html = self.get(route("/nope"))
        self.assertEqual(status, 404)
        self.assertIn("Page not found", html)
        self.assertEqual(self.get(route("/store"))[0], 405)

    # ---- behaviour preserved from Homework 10 ----
    def test_index_lists_all_with_total_and_actions(self):
        status, html = self.get("public/")
        self.assertEqual(status, 200)
        self.assertIn("Total: <strong>7</strong> contacts.", html)
        self.assertEqual(len(self.names(html)), 7)
        self.assertRegex(html, r'href="index\.php\?route=%2Fedit&amp;id=\d+">Edit</a> \|')
        self.assertIn('href="index.php?route=%2Fcreate"', html)

    def test_search_and_sort(self):
        html = self.get("public/index.php?q=gmail")[1]
        self.assertEqual(sorted(self.names(html)), ["Nguyễn Văn An", "Đặng Thị Lan"])
        for attack in ["%", "_", "' OR 1=1 -- "]:
            self.assertEqual(self.names(self.get("public/index.php?q=" + urllib.parse.quote(attack))[1]), [], attack)
        desc = self.names(self.get("public/index.php?sort=created_at&dir=desc")[1])
        self.assertEqual((desc[0], desc[-1]), ("Đặng Thị Lan", "Nguyễn Văn An"))
        status, html = self.get("public/index.php?sort=" + urllib.parse.quote("name; DROP TABLE contacts"))
        self.assertEqual((status, len(self.names(html))), (200, 7))

    def test_store_valid_contact_redirects_with_one_time_flash(self):
        url, html = self.post("/store", self.contact_form())
        self.assertTrue(url.endswith("/public/index.php"), url)
        self.assertIn('flash-success">Contact &quot;Ngô Bảo Châu&quot; was added.', html)
        self.assertIn("Total: <strong>8</strong>", html)
        self.assertEqual(STACK.sql("SELECT phone, group_name FROM contacts WHERE email='chau.ngo@vnu.edu.vn'"),
                         "0901 234 567\tWork")
        self.assertNotIn("was added", self.get("public/")[1])

    def test_store_invalid_shows_errors_and_keeps_values(self):
        _, html = self.post("/store", self.contact_form(name=" ", email="bad", phone="+" + "1" * 20, group_name="VIP"))
        for msg in ["Name is required.", "valid email address", "Phone may contain", "choose a group"]:
            self.assertIn(msg, html)
        self.assertIn('value="bad"', html)
        self.assertIn("Gặp ở hội thảo.</textarea>", html)
        self.assertIn("duplicate", self.post("/store", self.contact_form(email="AN.NGUYEN@gmail.com"))[1].replace(
            "already belongs to another contact", "duplicate"))
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM contacts"), "7")

    def test_post_without_csrf_is_rejected(self):
        _, html = self.post("/store", self.contact_form(), csrf=False)
        self.assertIn("Your form expired", html)
        self.post("/delete", {"id": "1"}, csrf=False)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM contacts"), "7")

    def test_output_is_escaped(self):
        self.post("/store", self.contact_form(name="<script>alert(1)</script>", email=""))
        html = self.get("public/")[1]
        self.assertNotIn("<script>alert(1)</script>", html)
        self.assertIn("&lt;script&gt;alert(1)&lt;/script&gt;", html)

    def test_edit_prefills_and_update_saves(self):
        cid = STACK.sql("SELECT id FROM contacts WHERE email='bich.tran@vnu.edu.vn'")
        html = self.get(route("/edit", id=cid))[1]
        self.assertIn('value="Trần Thị Bích"', html)
        self.assertIn('<option value="Work" selected>', html)
        url, html = self.post("/update", self.contact_form(id=cid, name="Trần Thị Bích Ngọc", email="bich.tran@vnu.edu.vn"))
        self.assertIn("was updated.", html)
        self.assertEqual(STACK.sql(f"SELECT name FROM contacts WHERE id={cid}"), "Trần Thị Bích Ngọc")
        html = self.post("/update", self.contact_form(id=cid, email="an.nguyen@gmail.com"))[1]
        self.assertIn("already belongs to another contact", html)

    def test_unknown_ids_show_not_found(self):
        for page in [route("/edit", id=9999), route("/edit", id="abc"), route("/edit"), route("/delete", id=9999)]:
            status, html = self.get(page)
            self.assertEqual(status, 404, page)
            self.assertIn("Contact not found", html)

    def test_delete_confirms_on_get_and_deletes_on_post(self):
        cid = STACK.sql("SELECT id FROM contacts WHERE name='Vũ Quang Huy'")
        html = self.get(route("/delete", id=cid))[1]
        self.assertIn("Delete this contact?", html)
        self.assertEqual(STACK.sql("SELECT COUNT(*) FROM contacts"), "7")  # GET never deletes
        _, html = self.post("/delete", {"id": cid})
        self.assertIn('flash-success">The contact was deleted.', html)
        self.assertEqual(STACK.sql(f"SELECT COUNT(*) FROM contacts WHERE id={cid}"), "0")

    def test_zz_no_php_warnings(self):
        self.assertEqual(STACK.php_errors(), "")


if __name__ == "__main__":
    unittest.main(verbosity=2)
