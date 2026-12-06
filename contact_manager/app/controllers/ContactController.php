<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ContactModel;
use PDOException;

/** Handles every contact page: list, create/store, edit/update, delete (confirm + perform). */
final class ContactController extends Controller
{
    private ContactModel $contacts;

    public function __construct()
    {
        $this->contacts = new ContactModel();
    }

    /** GET / : list with search (?q=) and sorting (?sort=&dir=). */
    public function index(): void
    {
        $q    = trim((string) filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW));
        $sort = (string) filter_input(INPUT_GET, 'sort', FILTER_UNSAFE_RAW);
        $sort = array_key_exists($sort, ContactModel::SORTABLE) ? $sort : 'name';
        $dir  = filter_input(INPUT_GET, 'dir', FILTER_UNSAFE_RAW) === 'desc' ? 'desc' : 'asc';

        $this->view('contacts/index', [
            'pageTitle' => 'Contacts',
            'contacts'  => $this->contacts->all($q, $sort, $dir),
            'total'     => $this->contacts->count(),
            'q' => $q, 'sort' => $sort, 'dir' => $dir,
        ]);
    }

    /** GET /create : empty form. */
    public function create(): void
    {
        $this->view('contacts/create', [
            'pageTitle' => 'Add Contact',
            'values'    => ['group_name' => 'General'] + array_fill_keys(ContactModel::FIELDS, ''),
            'errors'    => [],
        ]);
    }

    /** POST /store : validate and insert, or redisplay the form with errors. */
    public function store(): void
    {
        $this->requireCsrf();
        [$values, $errors] = $this->contacts->validate($_POST);
        if (!$errors && $this->save(fn() => $this->contacts->create($values), $errors)) {
            flash('success', "Contact \"{$values['name']}\" was added.");
            $this->redirect();
        }
        $this->view('contacts/create', ['pageTitle' => 'Add Contact', 'values' => $values, 'errors' => $errors]);
    }

    /** GET /edit?id= : form pre-filled from the database. */
    public function edit(): void
    {
        $id = $this->inputId(INPUT_GET);
        $contact = $id !== null ? $this->contacts->find($id) : null;
        if ($contact === null) {
            $this->notFound();
            return;
        }
        $values = array_map(static fn($v) => (string) $v, array_intersect_key($contact, array_flip(ContactModel::FIELDS)));
        $this->view('contacts/edit', ['pageTitle' => 'Edit Contact', 'id' => $id, 'values' => $values, 'errors' => []]);
    }

    /** POST /update : validate and update the contact whose id is in the form. */
    public function update(): void
    {
        $this->requireCsrf();
        $id = $this->inputId(INPUT_POST);
        if ($id === null || $this->contacts->find($id) === null) {
            $this->notFound();
            return;
        }
        [$values, $errors] = $this->contacts->validate($_POST, $id);
        if (!$errors && $this->save(fn() => $this->contacts->update($id, $values), $errors)) {
            flash('success', "Contact \"{$values['name']}\" was updated.");
            $this->redirect();
        }
        $this->view('contacts/edit', ['pageTitle' => 'Edit Contact', 'id' => $id, 'values' => $values, 'errors' => $errors]);
    }

    /** GET /delete?id= shows a confirmation page; POST /delete actually deletes. */
    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf();
            $id = $this->inputId(INPUT_POST);
            $deleted = $id !== null && $this->contacts->delete($id);
            flash($deleted ? 'success' : 'error', $deleted ? 'The contact was deleted.' : 'Contact not found — nothing was deleted.');
            $this->redirect();
        }
        $id = $this->inputId(INPUT_GET);
        $contact = $id !== null ? $this->contacts->find($id) : null;
        if ($contact === null) {
            $this->notFound();
            return;
        }
        $this->view('contacts/delete', ['pageTitle' => 'Delete Contact', 'contact' => $contact]);
    }

    /** Runs a write; maps DB errors to form errors. Returns true on success. */
    private function save(callable $write, array &$errors): bool
    {
        try {
            $write();
            return true;
        } catch (PDOException $ex) {
            error_log('Saving contact failed: ' . $ex->getMessage());
            // 23000 = integrity violation, e.g. the same email saved by a parallel request
            $errors[$ex->getCode() === '23000' ? 'email' : '_form'] = $ex->getCode() === '23000'
                ? 'This email already belongs to another contact.'
                : 'Could not save the contact. Please try again.';
            return false;
        }
    }
}
