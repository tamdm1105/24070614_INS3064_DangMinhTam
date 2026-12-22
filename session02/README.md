# Homework 2: Programming with PHP (Student Grade Calculator)

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

**Homework 02 demo:** https://youtu.be/hU98rmwoDXM

[![Watch the Homework 02 demo on YouTube](https://img.youtube.com/vi/hU98rmwoDXM/hqdefault.jpg)](https://youtu.be/hU98rmwoDXM)

`grade_calculator.php` holds 7 students (associative arrays with an indexed `scores` array) and computes, per student, the average (rounded to 1 decimal), highest, lowest and letter grade (A 90–100 · B 80–89 · C 70–79 · D 60–69 · F). Functions: `calculateAverage()`, `findHighest()` / `findLowest()` (for loops), `assignGrade()` (if/elseif/else chain), `gradeClass()` (`match`). Results are sorted with `usort()` by average (highest first) and shown in a colour-coded table (Rank, Name, Scores, Average, Highest, Lowest, Grade) plus class statistics. Edge cases in the data: all 100s, all 0s, a single 0, identical scores, and an average of exactly 90.0 → A.

- **Run:** XAMPP → `http://localhost/INS3064/session02/grade_calculator.php`.
- **Test:** `python3 tests/test-grade-calculator.py` (recomputes every row in Python, checks order and edge cases).
