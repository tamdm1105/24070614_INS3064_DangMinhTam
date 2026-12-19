<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\UserModel;

/** Login (with "remember me"), registration and logout. CSRF is checked by the Router; login/register are rate-limited. */
final class AuthController extends Controller
{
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
        $login    = trim((string) filter_input(INPUT_POST, 'login', FILTER_UNSAFE_RAW));
        $password = (string) filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);
        $remember = filter_input(INPUT_POST, 'remember', FILTER_UNSAFE_RAW) !== null;

        [$user, $error] = Auth::attempt($login, $password);   // rate-limited: 5 failures / 15 min per IP
        if ($user === null) {
            $this->view('auth/login', ['pageTitle' => 'Log in', 'login' => $login, 'remember' => $remember, 'error' => $error]);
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
        $limiter = Auth::limiter(10);   // at most 10 registration attempts per IP per 15 minutes
        $key = 'register|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!$limiter->attempt($key)) {
            flash('error', 'Too many registration attempts. Please try again in ' . $limiter->minutesLeft($key) . ' minutes.');
            $this->redirect('/register');
        }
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
        Auth::logout();
        flash('success', 'You have been logged out.');
        $this->redirect('/login');
    }
}
