<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\UserModel;

/** Login (with "remember me"), registration and logout. */
final class AuthController extends Controller
{
    /** Hash of a random password, verified when the login name is unknown so both cases take the same time. */
    private const DUMMY_HASH = '$2y$10$ktf..R3MN.QGaOjmOsjrbOfaRDCu6yTz33NO0pw1rZuOIRbj9lXYu';

    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    /** GET /login */
    public function showLogin(): void
    {
        $this->view('auth/login', ['pageTitle' => 'Log in', 'login' => '', 'remember' => false, 'error' => null]);
    }

    /** POST /login : username or email + password; optional remember me. */
    public function login(): void
    {
        $this->requireCsrf();
        $login    = trim((string) filter_input(INPUT_POST, 'login', FILTER_UNSAFE_RAW));
        $password = (string) filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);
        $remember = filter_input(INPUT_POST, 'remember', FILTER_UNSAFE_RAW) !== null;

        $user = $login !== '' ? $this->users->findByLogin($login) : null;
        $valid = password_verify($password, $user['password'] ?? self::DUMMY_HASH) && $user !== null;
        if (!$valid) {
            $this->view('auth/login', [
                'pageTitle' => 'Log in', 'login' => $login, 'remember' => $remember,
                'error' => 'Invalid username/email or password.',   // never say which part was wrong
            ]);
            return;
        }
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        Auth::login($user);
        if ($remember) {
            Auth::rememberMe((int) $user['id']);
        }
        flash('success', "Welcome back, {$user['username']}!");
        $this->redirect('/products');
    }

    /** GET /register */
    public function showRegister(): void
    {
        $this->view('auth/register', ['pageTitle' => 'Register', 'values' => ['username' => '', 'email' => ''], 'errors' => []]);
    }

    /** POST /register : validate, hash the password, then send the user to the login page. */
    public function register(): void
    {
        $this->requireCsrf();
        [$values, $errors] = $this->users->validateRegistration($_POST);
        if ($errors) {
            $this->view('auth/register', ['pageTitle' => 'Register', 'values' => $values, 'errors' => $errors]);
            return;
        }
        $this->users->create($values['username'], $values['email'], password_hash($_POST['password'], PASSWORD_DEFAULT));
        flash('success', 'Registration successful. Please log in.');
        $this->redirect('/login');
    }

    /** POST /logout (a form with CSRF token, so other sites cannot log the user out). */
    public function logout(): void
    {
        $this->requireCsrf();
        Auth::logout();
        flash('success', 'You have been logged out.');
        $this->redirect('/login');
    }
}
