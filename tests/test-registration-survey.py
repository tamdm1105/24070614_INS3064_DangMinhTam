"""Homework 3 acceptance tests: session03/ register.php -> survey.php -> summary.php on PHP 8.3 + Apache.

Drives the whole flow over HTTP with a cookie-aware client: guards/redirects, server-side validation with
inline errors and sticky values, session hand-over between pages, output escaping, and "Start Over".
"""
import os
import sys
import unittest

sys.path.insert(0, os.path.dirname(__file__))
from php_apache_server import PhpServer  # noqa: E402

APP_DIR = os.path.join(os.path.dirname(__file__), "..", "session03")
SERVER = PhpServer("hw03", APP_DIR, 18030)
VALID = {"name": "Dang Minh Tam", "email": "tam@vnu.edu.vn", "password": "secret1", "confirm_password": "secret1",
         "age": "20", "gender": "Male"}
SURVEY = [("language", "PHP"), ("experience", "Intermediate"), ("interests[]", "Web Development"), ("interests[]", "AI/ML")]


class RegistrationSurveyTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        SERVER.start("register.php")

    @classmethod
    def tearDownClass(cls):
        SERVER.stop()

    def setUp(self):
        self.client = SERVER.client()

    def register(self, **overrides):
        return self.client.post("register.php", {**VALID, **overrides})

    def test_pages_are_guarded(self):
        raw = SERVER.client(follow=False)
        for page in ["survey.php", "summary.php"]:
            status, _, _, headers = raw.get(page)
            self.assertEqual((status, headers.get("Location")), (302, "register.php"), page)
        self.register()
        self.assertTrue(self.client.get("summary.php")[1].endswith("register.php"))  # survey not done yet

    def test_validation_errors_are_inline_and_values_kept(self):
        status, url, body, _ = self.register(name="  ", email="tam@", password="123", confirm_password="abc",
                                             age="5", gender="Alien")
        self.assertEqual(status, 200)
        self.assertTrue(url.endswith("register.php"))
        for message in ["Full name is required.", "Please enter a valid email address",
                        "Password must be at least 6 characters.", "Passwords do not match.",
                        "Age must be a whole number between 10 and 100.", "Please select a gender."]:
            self.assertIn(f'<span class="error">{message}', body.replace("&#039;", "'"))
        self.assertIn("Please fix the 6 highlighted field(s)", body)
        self.assertIn('value="tam@"', body)
        self.assertIn('value="5"', body)
        self.assertNotIn("abc", body)  # passwords are never echoed back
        self.assertIn("Please confirm your password.", self.register(confirm_password="")[2])
        self.assertIn("Passwords do not match.", self.register(confirm_password="secret2")[2])
        self.assertIn("Age must be", self.register(age="101")[2])

    def test_get_does_not_register(self):
        self.client.get("register.php?name=X&email=x%40y.z&password=secret1&confirm_password=secret1&age=20&gender=Male")
        self.assertTrue(self.client.get("survey.php")[1].endswith("register.php"))

    def test_full_flow_to_summary(self):
        _, url, body, _ = self.register()
        self.assertTrue(url.endswith("survey.php"))
        self.assertIn("A few questions, Dang Minh Tam", body)
        _, url, body, _ = self.client.post("survey.php", [("language", "PHP"), ("experience", "Beginner")])
        self.assertTrue(url.endswith("survey.php"))
        self.assertIn("Please select at least one interest.", body)
        self.assertIn('<option value="PHP" selected>', body)  # sticky
        _, _, body, _ = self.client.post("survey.php", [("language", "Ruby"), ("experience", "Guru"), ("interests[]", "Hacking")])
        self.assertIn("Please choose your favorite programming language.", body)
        self.assertIn("Please choose your experience level.", body)
        _, url, body, _ = self.client.post("survey.php", SURVEY)
        self.assertTrue(url.endswith("summary.php"))
        self.assertIn("Thank you, <strong>Dang Minh Tam</strong>!", body)
        for text in ["tam@vnu.edu.vn", "<dd>20</dd>", "<dd>Male</dd>", "<dd>PHP</dd>", "<dd>Intermediate</dd>",
                     '<span class="tag">Web Development</span>', '<span class="tag">AI/ML</span>']:
            self.assertIn(text, body)
        self.assertNotIn("secret1", body)

    def test_summary_escapes_user_input(self):
        self.register(name='<script>alert("x")</script>')
        body = self.client.post("survey.php", SURVEY)[2]
        self.assertNotIn("<script>", body)
        self.assertIn("&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;", body)

    def test_start_over_destroys_the_session(self):
        self.register()
        self.client.post("survey.php", SURVEY)
        _, url, body, _ = self.client.post("summary.php", {"action": "start_over"})
        self.assertTrue(url.endswith("register.php"))
        self.assertIn('id="name" name="name" maxlength="100" required value=""', body)  # empty form again
        self.assertTrue(self.client.get("summary.php")[1].endswith("register.php"))
        self.assertTrue(self.client.get("survey.php")[1].endswith("register.php"))

    def test_zz_no_php_warnings(self):
        self.assertEqual(SERVER.php_errors(), "")


if __name__ == "__main__":
    unittest.main(verbosity=2)
