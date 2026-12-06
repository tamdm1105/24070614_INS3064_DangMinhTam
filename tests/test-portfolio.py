"""Homework 1 acceptance tests: session01/portfolio.php served by PHP 8.3 + Apache."""
import datetime
import os
import re
import sys
import unittest

sys.path.insert(0, os.path.dirname(__file__))
from php_apache_server import PhpServer  # noqa: E402

APP_DIR = os.path.join(os.path.dirname(__file__), "..", "session01")
SERVER = PhpServer("hw01", APP_DIR, 18010)
SOURCE = open(os.path.join(APP_DIR, "portfolio.php"), encoding="utf-8").read()


class PortfolioTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        SERVER.start("portfolio.php")
        cls.status, _, cls.html, cls.headers = SERVER.client().get("portfolio.php")

    @classmethod
    def tearDownClass(cls):
        SERVER.stop()

    def section(self, title):
        match = re.search(rf"<h2>{title}.*?</h2>(.*?)</section>", self.html, re.S)
        self.assertIsNotNone(match, title)
        return match.group(1)

    def test_page_renders_as_html5(self):
        self.assertEqual(self.status, 200)
        self.assertTrue(self.html.startswith("<!DOCTYPE html>"))
        for tag in ["<header>", "<main>", "<section", "<footer>", "<style>"]:
            self.assertIn(tag, self.html)
        self.assertNotRegex(self.html, r"<link[^>]+stylesheet")  # own CSS only, no frameworks

    def test_personal_information(self):
        for text in ["Dang Minh Tam", "24070614", "About Me", 'class="avatar"']:
            self.assertIn(text, self.html)
        bio = re.search(r"<h2>About Me</h2>\s*<p>(.*?)</p>", self.html, re.S).group(1)
        self.assertGreaterEqual(len(re.findall(r"[.!?](\s|$)", bio)), 2)  # 2-3 sentences

    def test_education_skills_hobbies_counts(self):
        self.assertGreaterEqual(self.section("Education").count("<li>"), 2)
        skills = re.findall(r'<span class="level">(Beginner|Intermediate|Advanced)</span>', self.section("Skills"))
        self.assertGreaterEqual(len(skills), 4)
        self.assertGreaterEqual(self.section("Hobbies").count("<li>"), 3)

    def test_last_updated_is_dynamic_date(self):
        stamp = re.search(r"Last updated: (\d{2} [A-Z][a-z]{2} \d{4}, \d{2}:\d{2})", self.html).group(1)
        shown = datetime.datetime.strptime(stamp, "%d %b %Y, %H:%M")
        now = datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=7))).replace(tzinfo=None)
        self.assertLess(abs((now - shown).total_seconds()), 120)
        self.assertIn("date('d M Y, H:i')", SOURCE)

    def test_data_comes_from_variables(self):
        for var in ["$name", "$studentId", "$bio", "$education", "$skills", "$hobbies"]:
            self.assertRegex(SOURCE, re.escape(var) + r"\s*=", var)
        self.assertGreaterEqual(len(re.findall(r'"[^"\n]*\$\w+[^"\n]*"', SOURCE)), 2)  # interpolation
        self.assertIn("<?= $name ?>", SOURCE)

    def test_zz_no_php_warnings(self):
        self.assertEqual(SERVER.php_errors(), "")


if __name__ == "__main__":
    unittest.main(verbosity=2)
