# Homework 7: Advanced SQL (Online Bookstore)

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

**Homework 07 demo:** https://youtu.be/0Kd6Baj0eiI

[![Watch the Homework 07 demo on YouTube](https://img.youtube.com/vi/0Kd6Baj0eiI/hqdefault.jpg)](https://youtu.be/0Kd6Baj0eiI)

`bookstore_queries.sql` holds 10 queries against `bookstore_db` (Homework 6), each with a description and an expected-output block:

| # | Technique | Returns |
|---|---|---|
| 1–3 | JOIN | books ↔ authors; order lines; books + publisher + categories (5 tables, parent genre) |
| 4–5 | GROUP BY | sales by book; customer summary incl. customers without orders (LEFT JOIN) |
| 6–7 | Subquery | books above average price; best-selling author(s), ties kept (no `LIMIT`) |
| 8 | HAVING | customers with more than 2 reviews rated ≥ 3 |
| 9 | View | `v_book_sales_summary` (0 / NULL when no sales or reviews) |
| 10 | Combined | monthly revenue for the current year, all 12 months, running total |

Revenue excludes `cancelled` orders. `submissions/homework07.zip` is the LMS upload. Test: `python3 tests/test-bookstore-queries.py` (checks every query returns its documented output).

**phpMyAdmin:** import `session06/bookstore_db.sql` first, then open the **SQL** tab and paste `bookstore_queries.sql`.
