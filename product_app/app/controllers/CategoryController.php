<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\CategoryModel;

/** Category pages: list, create/store, edit/update, delete (products become uncategorized). */
final class CategoryController extends Controller
{
    private CategoryModel $categories;

    public function __construct()
    {
        $this->categories = new CategoryModel();
    }

    public function index(): void
    {
        $this->view('categories/index', ['pageTitle' => 'Categories', 'categories' => $this->categories->all()]);
    }

    public function create(): void
    {
        $this->view('categories/create', ['pageTitle' => 'Add Category', 'values' => ['name' => '', 'description' => ''], 'errors' => []]);
    }

    public function store(): void
    {
        $this->requireCsrf();
        [$values, $errors] = $this->categories->validate($_POST);
        if (!$errors) {
            $this->categories->create($values);
            flash('success', 'Category created successfully.');
            $this->redirect('/categories');
        }
        $this->view('categories/create', ['pageTitle' => 'Add Category', 'values' => $values, 'errors' => $errors]);
    }

    public function edit(): void
    {
        $category = $this->findFromQuery();
        if ($category !== null) {
            $values = ['name' => $category['name'], 'description' => (string) $category['description']];
            $this->view('categories/edit', ['pageTitle' => 'Edit Category', 'id' => $category['id'], 'values' => $values, 'errors' => []]);
        }
    }

    public function update(): void
    {
        $this->requireCsrf();
        $id = $this->inputId(INPUT_POST);
        if ($id === null || $this->categories->find($id) === null) {
            $this->notFound('Category');
            return;
        }
        [$values, $errors] = $this->categories->validate($_POST, $id);
        if (!$errors) {
            $this->categories->update($id, $values);
            flash('success', 'Category updated successfully.');
            $this->redirect('/categories');
        }
        $this->view('categories/edit', ['pageTitle' => 'Edit Category', 'id' => $id, 'values' => $values, 'errors' => $errors]);
    }

    /** GET confirms (shows how many products will become uncategorized); POST deletes. */
    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf();
            $id = $this->inputId(INPUT_POST);
            $deleted = $id !== null && $this->categories->delete($id);
            flash($deleted ? 'success' : 'error', $deleted ? 'Category deleted successfully.' : 'Category not found — nothing was deleted.');
            $this->redirect('/categories');
        }
        $category = $this->findFromQuery();
        if ($category !== null) {
            $this->view('categories/delete', ['pageTitle' => 'Delete Category', 'category' => $category]);
        }
    }

    private function findFromQuery(): ?array
    {
        $id = $this->inputId(INPUT_GET);
        $category = $id !== null ? $this->categories->find($id) : null;
        if ($category === null) {
            $this->notFound('Category');
        }
        return $category;
    }
}
