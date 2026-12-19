# Homework 12: Web Application Development (Product Management)

Dang Minh Tam · 24070614 · INS3064 · [all homework](../README.md)

**What this homework adds:** The app reuses the Homework 11 MVC core (front controller, autoloader, Router, Database singleton, base Controller/Model/View) for categories and products: full CRUD, category dropdown, `ON DELETE SET NULL` when a category is removed, image upload (JPEG/PNG/GIF ≤ 2 MB, extension + `finfo` MIME check, random file names, old images cleaned up), 10-per-page pagination, name search + category filter (combinable, preserved across pages), flash messages with POST-Redirect-GET, responsive card grid. `sql/schema.sql` seeds 5 categories and 24 products.

MVC web app (same structure as Homework 11) for managing products and categories: full CRUD, image upload, pagination, search and category filter.

## Demo video

- **Homework 12 demo:** _add the YouTube/Drive link here_

## Setup (XAMPP)

1. Copy this `session12/` folder to `C:\xampp\htdocs\INS3064\`.
2. phpMyAdmin → **Import** → `sql/schema.sql` (creates `product_app` with 5 categories and 24 products).
3. Open `http://localhost/INS3064/session12/` (it forwards to `public/`).
4. Database settings: `config/database.php` (default `localhost`, `root`, empty password).
5. Make sure Apache can write to `public/uploads/` (it can by default on XAMPP for Windows).

## Features (Homework 12)

| Requirement | Where |
|---|---|
| Categories CRUD (`id`, `name`, `description`, `created_at`) | `CategoryController`, `CategoryModel`, `views/categories/*` |
| Products CRUD with category dropdown, detail page | `ProductController`, `ProductModel`, `views/products/*` |
| Deleting a category keeps its products (`ON DELETE SET NULL` → "Uncategorized"); the confirm page says how many products are affected | `sql/schema.sql`, `views/categories/delete.php` |
| Image upload: JPEG/PNG/GIF, ≤ 2 MB, checked by extension **and** real MIME type (`finfo`), stored under a random name in `public/uploads/`; replacing an image deletes the old file, deleting a product deletes its image | `app/core/ImageUploader.php` |
| Pagination: 10 per page, Previous / numbers / Next, current page highlighted, out-of-range pages clamped | `ProductModel::paginate()`, `views/products/index.php` |
| Search by name (`LIKE`, user's `%`/`_` taken literally) + category filter, combinable, kept in the form and in every page link | same |
| Flash messages after create/update/delete, POST-Redirect-GET, validation errors next to each field with values kept | controllers, `helpers.php`, `_form.php` |
| Security: prepared statements everywhere (`ATTR_EMULATE_PREPARES = false`), `htmlspecialchars()` on all output, CSRF token on every form, source folders (`app/`, `config/`, `sql/`) denied by `.htaccess` | models, `helpers.php`, `.htaccess` |
| Responsive layout: product cards in a grid, 2 columns on phones | `public/css/style.css` |

## Architecture

```
session12/
├── index.php                 → redirects to public/
├── public/                   → web root: index.php (front controller + routes), css/, uploads/
├── app/core/                 → Database (singleton), Router, Controller (base), View, ImageUploader, helpers.php
├── app/models/               → Model (abstract), CategoryModel, ProductModel
├── app/controllers/          → CategoryController, ProductController
├── app/views/                → layout.php, categories/*, products/*, errors/not_found.php
├── config/database.php
└── sql/schema.sql            → tables + sample data
```

Routes go through `public/index.php?route=…` (works without mod_rewrite), e.g. `?route=/products&q=dell&category_id=1&page=2`, `?route=/products/edit&id=5`, `?route=/categories`.

## Tests

Run these on branch `hw12`: the tests on `main` check the final version of the app in `session15/`.

`python3 tests/test-product-app.py` (from the repository root) runs the app on MySQL 8.4 + PHP 8.3/Apache and checks pagination, search/filter, uploads (valid, fake, wrong extension, MIME mismatch, > 2 MB), image replacement and cleanup, category delete → `NULL`, CSRF, escaping, 404s and the 403 on source folders.
