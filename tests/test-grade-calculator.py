"""Homework 2 acceptance tests: session02/grade_calculator.php served by PHP 8.3 + Apache.

Every row of the HTML table is recomputed independently in Python (average rounded half-up to 1 decimal,
highest, lowest, letter grade) and the ranking order is checked.
"""
import decimal
import html
import os
import re
import sys
import unittest

sys.path.insert(0, os.path.dirname(__file__))
from php_apache_server import PhpServer  # noqa: E402

APP_DIR = os.path.join(os.path.dirname(__file__), "..", "session02")
SERVER = PhpServer("hw02", APP_DIR, 18020)
SOURCE = open(os.path.join(APP_DIR, "grade_calculator.php"), encoding="utf-8").read()
ROW = re.compile(r'<tr>\s*<td class="num">(\d+)</td>\s*<td>(.*?)</td>\s*<td class="scores">(.*?)</td>\s*'
                 r'<td class="num">([\d.]+)</td>\s*<td class="num">(\d+)</td>\s*<td class="num">(\d+)</td>\s*'
                 r'<td class="num"><span class="grade (grade-\w)">([A-F])</span></td>', re.S)


def expected_grade(average):
    return "A" if average >= 90 else "B" if average >= 80 else "C" if average >= 70 else "D" if average >= 60 else "F"


class GradeCalculatorTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        SERVER.start("grade_calculator.php")
        cls.status, _, cls.html, _ = SERVER.client().get("grade_calculator.php")
        cls.rows = ROW.findall(cls.html)

    @classmethod
    def tearDownClass(cls):
        SERVER.stop()

    def test_table_has_all_columns_and_students(self):
        self.assertEqual(self.status, 200)
        self.assertTrue(self.html.startswith("<!DOCTYPE html>"))
        headers = re.findall(r"<th[^>]*>(.*?)</th>", self.html)
        self.assertEqual(headers, ["Rank", "Name", "Scores", "Average", "Highest", "Lowest", "Grade"])
        self.assertGreaterEqual(len(self.rows), 5)

    def test_every_row_is_computed_correctly(self):
        for rank, name, scores, average, highest, lowest, css, grade in self.rows:
            values = [int(s) for s in scores.split(", ")]
            self.assertGreaterEqual(len(values), 4, name)
            exact = decimal.Decimal(sum(values)) / len(values)
            avg = float(exact.quantize(decimal.Decimal("0.1"), rounding=decimal.ROUND_HALF_UP))
            self.assertEqual(float(average), avg, name)
            self.assertEqual((int(highest), int(lowest)), (max(values), min(values)), name)
            self.assertEqual(grade, expected_grade(avg), name)
            self.assertEqual(css, f"grade-{grade.lower()}", name)

    def test_sorted_by_average_descending_with_ranks(self):
        averages = [float(r[3]) for r in self.rows]
        self.assertEqual(averages, sorted(averages, reverse=True))
        self.assertEqual([int(r[0]) for r in self.rows], list(range(1, len(self.rows) + 1)))

    def test_edge_cases(self):
        by_name = {html.unescape(r[1]): r for r in self.rows}
        perfect = next(r for r in self.rows if set(r[2].split(", ")) == {"100"})
        self.assertEqual((perfect[3], perfect[4], perfect[5], perfect[7]), ("100.0", "100", "100", "A"))
        zeros = next(r for r in self.rows if set(r[2].split(", ")) == {"0"})
        self.assertEqual((zeros[3], zeros[4], zeros[5], zeros[7]), ("0.0", "0", "0", "F"))
        same = next(r for r in self.rows if len(set(r[2].split(", "))) == 1 and r[2].split(", ")[0] not in ("0", "100"))
        self.assertEqual(same[4], same[5])
        self.assertTrue(any(r[3] == "90.0" and r[7] == "A" for r in self.rows))  # boundary
        self.assertTrue(any("0" in r[2].split(", ") and r[5] == "0" for r in self.rows if r not in (zeros,)))
        self.assertEqual(self.rows[0], perfect)
        self.assertEqual(self.rows[-1], zeros)
        self.assertTrue(by_name)

    def test_code_uses_required_constructs(self):
        self.assertGreaterEqual(len(re.findall(r"\bfunction \w+\(", SOURCE)), 2)
        for construct in ["foreach (", "for (", "if (", "elseif (", "else {", "usort(", "'name' =>", "'scores' =>"]:
            self.assertIn(construct, SOURCE)

    def test_zz_no_php_warnings(self):
        self.assertEqual(SERVER.php_errors(), "")


if __name__ == "__main__":
    unittest.main(verbosity=2)
