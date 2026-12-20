# Homework 4: University database

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

**Homework 04 demo:** https://youtu.be/Df1El28h17M

[![Watch the Homework 04 demo on YouTube](https://img.youtube.com/vi/Df1El28h17M/hqdefault.jpg)](https://youtu.be/Df1El28h17M)

A MySQL database for a university course registration system: 6 tables, constraints and realistic sample data (Vietnamese names).

| File | Purpose |
|---|---|
| `university_db.sql` | The submission: creates `university_db`, 6 tables and sample data. Safe to re-run. |
| `submissions/homework04.zip` | ZIP containing only `university_db.sql`, for the LMS upload. |
| `tests/test-university-db.py` | Acceptance tests that run against a real MySQL server. |

## Schema

```
departments 1──* instructors
departments 1──* students   (major)
departments 1──* courses
instructors 1──* courses    (instructor_id may be NULL)
students    1──* enrollments *──1 courses
                             *──1 semesters
```

| Table | Rows | Notes |
|---|---:|---|
| `departments` | 5 | unique `department_code` and `department_name` |
| `instructors` | 5 | unique `email` |
| `students` | 6 | unique `student_code`, `email`; `gender` is an `ENUM`; `gpa` is `DECIMAL(3,2)` checked 0.00–4.00 |
| `courses` | 6 | unique `course_code`; `credits > 0` |
| `semesters` | 5 | unique name; `end_date > start_date` |
| `enrollments` | 12 | unique `(student_id, course_id, semester_id)`; `status` is an `ENUM`; nullable `grade` checked 0.00–4.00 |

Foreign key actions (all `ON UPDATE CASCADE`):

| Foreign key | `ON DELETE` | Reason |
|---|---|---|
| instructors/students/courses → departments | `RESTRICT` | a department in use must not vanish |
| courses → instructors | `SET NULL` | a course survives when its instructor leaves |
| enrollments → students | `CASCADE` | removing a student removes their registrations |
| enrollments → courses / semesters | `RESTRICT` | registered courses and semesters must be kept |

## Import and test

**phpMyAdmin:** open the **SQL** tab (no database selected) → paste or import `university_db.sql` → **Go**. **CLI:** `mysql -u root -p < university_db.sql`.

Test: `python3 tests/test-university-db.py` (9 tests). It imports the script twice and checks tables, row counts, keys, referential actions, `CHECK` rules, rejected invalid rows and Vietnamese text round-trip.
