"""Homework 10 acceptance tests: contact_manager/ on real MySQL 8.4 + PHP 8.3/Apache (pdo_mysql).

Starts two disposable containers on a private network, imports setup.sql, then drives every page
over HTTP with a cookie-aware client and checks the database after each action.
"""
import glob
import http.cookiejar
import os
import pathlib
import re
import subprocess
import time
import unittest
import urllib.error
import urllib.parse
import urllib.request

ROOT = os.path.join(os.path.dirname(__file__), "..")
APP_DIR = os.path.abspath(os.path.join(ROOT, "contact_manager"))
NET, DB, WEB = "ins3064-hw10-net", "ins3064-hw10-mysql-261115", "ins3064-hw10-php-261115"
IMAGE, PORT = "ins3064-php-pdo:8.3", 18100
BASE = f"http://127.0.0.1:{PORT}/INS3064/contact_manager/"
CSRF = re.compile(r'name="csrf" value="([0-9a-f]{64})"')


def docker(*args, input=None):
    return subprocess.run(["docker", *args], text=True, capture_output=True, input=input)


def sql(query):
    r = docker("exec", "-i", DB, "mysql", "-uroot", "-N", "--default-character-set=utf8mb4", "contact_manager", input=query)
    if r.returncode:
        raise AssertionError(r.stderr)
    return r.stdout.strip()


def import_setup():
    with open(os.path.join(APP_DIR, "setup.sql"), encoding="utf-8") as f:
        r = docker("exec", "-i", DB, "mysql", "-uroot", "--default-character-set=utf8mb4", input=f.read())
    if r.returncode:
        raise AssertionError(r.stderr)


class ContactManagerTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        if docker("image", "inspect", IMAGE).returncode:
            build = docker("build", "-t", IMAGE, "-", input="FROM php:8.3-apache\nRUN docker-php-ext-install pdo_mysql\n")
            assert build.returncode == 0, build.stderr
        docker("rm", "-f", DB, WEB)
        docker("network", "create", NET)
        docker("run", "-d", "--name", DB, "--network", NET, "--tmpfs", "/var/lib/mysql",
               "-e", "MYSQL_ALLOW_EMPTY_PASSWORD=yes", "-e", "MYSQL_ROOT_HOST=%", "mysql:8.4")
        run = docker("run", "-d", "--name", WEB, "--network", NET, "-p", f"127.0.0.1:{PORT}:80", "-e", f"DB_HOST={DB}",
                     "-v", f"{APP_DIR}:/var/www/html/INS3064/contact_manager:ro", IMAGE)
        assert run.returncode == 0, run.stderr
        docker("exec", WEB, "sh", "-c", "printf 'log_errors=On\\nerror_log=/tmp/php-errors.log\\n' "
                                        "> /usr/local/etc/php/conf.d/zz-test.ini && apache2ctl graceful")
        for _ in range(120):  # wait for the real server (the init phase runs a temporary one on port 0)
            logs = docker("logs", DB)
            if re.search(r"ready for connections.*port: 3306", logs.stdout + logs.stderr):
                break
            time.sleep(1)
        import_setup()

    @classmethod
    def tearDownClass(cls):
        docker("rm", "-f", DB, WEB)
        docker("network", "rm", NET)

    def setUp(self):
        import_setup()  # every test starts from the 7 sample contacts
        self.client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    # ---- helpers ----
    def get(self, page):
        try:
            resp = self.client.open(BASE + page)
            return resp.status, resp.read().decode()
        except urllib.error.HTTPError as err:
            return err.code, err.read().decode()

    def post(self, page, fields, csrf=True):
        if csrf:
            fields = {"csrf": CSRF.search(self.get("add.php")[1]).group(1), **fields}
        resp = self.client.open(BASE + page, urllib.parse.urlencode(fields).encode())
        return resp.geturl(), resp.read().decode()

    @staticmethod
    def names(html):
        return re.findall(r"<tr>\s*<td>(.*?)</td>", html)

    def contact_form(self, **overrides):
        return {"name": "Ngô Bảo Châu", "email": "chau.ngo@vnu.edu.vn", "phone": "0901 234 567",
                "group_name": "Work", "notes": "Gặp ở hội thảo.", **overrides}

    # ---- database ----
    def test_setup_sql_schema_defaults_and_rerun(self):
        import_setup()
        cols = sql("SELECT GROUP_CONCAT(column_name ORDER BY ordinal_position) FROM information_schema.columns "
                   "WHERE table_schema='contact_manager' AND table_name='contacts'")
        self.assertEqual(cols, "id,name,email,phone,group_name,notes,created_at,updated_at")
        self.assertGreaterEqual(int(sql("SELECT COUNT(*) FROM contacts")), 5)
        sql("INSERT INTO contacts (name) VALUES ('Only Name')")
        self.assertEqual(sql("SELECT group_name, created_at IS NOT NULL FROM contacts WHERE name='Only Name'"), "General\t1")
        r = docker("exec", "-i", DB, "mysql", "-uroot", "contact_manager",
                   input="INSERT INTO contacts (name, email) VALUES ('Dup', 'an.nguyen@gmail.com');")
        self.assertIn("Duplicate entry", r.stderr)

    # ---- list, search, sort ----
    def test_index_lists_all_with_total_and_actions(self):
        status, html = self.get("index.php")
        self.assertEqual(status, 200)
        self.assertIn("Total: <strong>7</strong> contacts.", html)
        self.assertEqual(len(self.names(html)), 7)
        self.assertIn("Nguyễn Văn An", html)
        self.assertRegex(html, r'href="edit\.php\?id=\d+">Edit</a> \|')
        self.assertIn('href="add.php"', html)

    def test_search_by_email_and_name_with_literal_wildcards(self):
        html = self.get("index.php?q=gmail")[1]
        self.assertEqual(sorted(self.names(html)), ["Nguyễn Văn An", "Đặng Thị Lan"])
        self.assertIn("Found <strong>2</strong> of 7", html)
        self.assertEqual(self.names(self.get("index.php?q=" + urllib.parse.quote("Cường"))[1]), ["Lê Hoàng Cường"])
        for attack in ["%", "_", "' OR 1=1 -- "]:
            self.assertEqual(self.names(self.get("index.php?q=" + urllib.parse.quote(attack))[1]), [], attack)

    def test_sort_by_created_at_both_directions_and_bad_column(self):
        desc = self.names(self.get("index.php?sort=created_at&dir=desc")[1])
        self.assertEqual((desc[0], desc[-1]), ("Đặng Thị Lan", "Nguyễn Văn An"))
        asc = self.names(self.get("index.php?sort=created_at&dir=asc")[1])
        self.assertEqual(asc, desc[::-1])
        status, html = self.get("index.php?sort=" + urllib.parse.quote("name; DROP TABLE contacts"))
        self.assertEqual((status, len(self.names(html))), (200, 7))

    # ---- create ----
    def test_add_valid_contact_redirects_with_one_time_flash(self):
        url, html = self.post("add.php", self.contact_form())
        self.assertTrue(url.endswith("/index.php"), url)
        self.assertIn('flash-success">Contact &quot;Ngô Bảo Châu&quot; was added.', html)
        self.assertIn("Total: <strong>8</strong>", html)
        self.assertEqual(sql("SELECT phone, group_name, notes FROM contacts WHERE email='chau.ngo@vnu.edu.vn'"),
                         "0901 234 567\tWork\tGặp ở hội thảo.")
        self.assertNotIn("was added", self.get("index.php")[1])  # flash shown once only

    def test_add_invalid_shows_errors_and_keeps_values(self):
        url, html = self.post("add.php", self.contact_form(name="  ", email="not-an-email", phone="abc", group_name="VIP"))
        self.assertTrue(url.endswith("/add.php"))
        for msg in ["Name is required.", "valid email address", "Phone may contain", "choose a group"]:
            self.assertIn(msg, html)
        self.assertIn('value="not-an-email"', html)
        self.assertIn("Gặp ở hội thảo.</textarea>", html)
        self.assertEqual(sql("SELECT COUNT(*) FROM contacts"), "7")

    def test_length_limits_match_columns(self):
        html = self.post("add.php", self.contact_form(phone="+" + "1" * 20, notes="x" * 2001))[1]
        self.assertIn("Phone may contain", html)
        self.assertIn("Notes must be at most 2000 characters.", html)
        self.post("add.php", self.contact_form(phone="+" + "1" * 19))
        self.assertEqual(sql("SELECT phone FROM contacts WHERE email='chau.ngo@vnu.edu.vn'"), "+" + "1" * 19)

    def test_partials_cannot_be_opened_directly(self):
        for page in ["header.php", "footer.php", "form.php", "functions.php"]:
            status, html = self.get(page)
            self.assertEqual((status, html), (403, ""), page)

    def test_add_duplicate_email_and_optional_email(self):
        html = self.post("add.php", self.contact_form(email="AN.NGUYEN@gmail.com"))[1]
        self.assertIn("already belongs to another contact", html)
        self.post("add.php", self.contact_form(name="No Email 1", email=""))
        self.post("add.php", self.contact_form(name="No Email 2", email=""))
        self.assertEqual(sql("SELECT COUNT(*) FROM contacts WHERE email IS NULL"), "3")

    def test_post_without_csrf_token_is_rejected(self):
        url, html = self.post("add.php", self.contact_form(), csrf=False)
        self.assertIn("Your form expired", html)
        url, html = self.post("delete.php", {"id": "1"}, csrf=False)
        self.assertEqual(sql("SELECT COUNT(*) FROM contacts"), "7")

    def test_output_is_escaped(self):
        self.post("add.php", self.contact_form(name="<script>alert(1)</script>", email=""))
        html = self.get("index.php")[1]
        self.assertNotIn("<script>alert(1)</script>", html)
        self.assertIn("&lt;script&gt;alert(1)&lt;/script&gt;", html)

    # ---- update ----
    def test_edit_prefills_and_updates(self):
        cid = sql("SELECT id FROM contacts WHERE email='bich.tran@vnu.edu.vn'")
        html = self.get(f"edit.php?id={cid}")[1]
        self.assertIn('value="Trần Thị Bích"', html)
        self.assertIn('<option value="Work" selected>', html)
        sql(f"UPDATE contacts SET updated_at='2000-01-01' WHERE id={cid}")
        url, html = self.post(f"edit.php?id={cid}", self.contact_form(name="Trần Thị Bích Ngọc", email="bich.tran@vnu.edu.vn"))
        self.assertTrue(url.endswith("/index.php"))
        self.assertIn("was updated.", html)  # keeping its own email is allowed
        self.assertEqual(sql(f"SELECT name, updated_at > '2026-01-01' FROM contacts WHERE id={cid}"), "Trần Thị Bích Ngọc\t1")
        html = self.post(f"edit.php?id={cid}", self.contact_form(email="an.nguyen@gmail.com"))[1]
        self.assertIn("already belongs to another contact", html)

    def test_edit_and_delete_unknown_id_show_not_found(self):
        for page in ["edit.php?id=9999", "edit.php?id=abc", "edit.php", "delete.php?id=9999"]:
            status, html = self.get(page)
            self.assertEqual(status, 404, page)
            self.assertIn("Contact not found", html)
            self.assertIn('href="index.php"', html)

    # ---- delete ----
    def test_delete_confirms_on_get_and_deletes_on_post(self):
        cid = sql("SELECT id FROM contacts WHERE name='Vũ Quang Huy'")
        status, html = self.get(f"delete.php?id={cid}")
        self.assertIn("Delete this contact?", html)
        self.assertIn("0399 123 456", html)
        self.assertEqual(sql("SELECT COUNT(*) FROM contacts"), "7")  # GET never deletes
        url, html = self.post("delete.php", {"id": cid})
        self.assertTrue(url.endswith("/index.php"))
        self.assertIn("flash-success\">The contact was deleted.", html)
        self.assertEqual(sql(f"SELECT COUNT(*) FROM contacts WHERE id={cid}"), "0")
        self.assertIn("flash-error\">Contact not found", self.post("delete.php", {"id": cid})[1])

    # ---- code rules ----
    def test_code_uses_pdo_prepared_statements_only(self):
        sources = {p: pathlib.Path(p).read_text(encoding="utf-8") for p in glob.glob(os.path.join(APP_DIR, "*.php"))}
        joined = "\n".join(sources.values())
        self.assertNotRegex(joined, r"mysqli|->query\(|->exec\(")
        self.assertIn("PDO::ERRMODE_EXCEPTION", joined)
        self.assertIn("PDO::FETCH_ASSOC", joined)
        for path, code in sources.items():
            self.assertNotRegex(code, r"prepare\([^)]*\$_(GET|POST|REQUEST)", path)

    def test_zz_no_php_warnings(self):
        php_log = docker("exec", WEB, "sh", "-c", "cat /tmp/php-errors.log 2>/dev/null").stdout
        self.assertEqual(php_log, "", "PHP emitted warnings/notices:\n" + php_log)


if __name__ == "__main__":
    unittest.main(verbosity=2)
