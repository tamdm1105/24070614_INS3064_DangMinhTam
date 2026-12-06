<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\UserModel;

/** The logged-in user's profile: view, change email, change password. */
final class UserController extends Controller
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    /** GET /profile */
    public function profile(): void
    {
        $this->showProfile(Auth::user()['email']);
    }

    /** POST /profile/email */
    public function updateEmail(): void
    {
        $this->requireCsrf();
        $user  = Auth::user();
        $email = trim((string) filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW));
        $error = $this->users->emailError($email, (int) $user['id']);
        if ($error !== null) {
            $this->showProfile($email, $error);
            return;
        }
        $this->users->updateEmail((int) $user['id'], $email);
        flash('success', 'Your email was updated.');
        $this->redirect('/profile');
    }

    /** GET /password */
    public function showChangePassword(): void
    {
        $this->view('user/change-password', ['pageTitle' => 'Change Password', 'errors' => []]);
    }

    /** POST /password : verify the current password, store the new hash, sign out other devices. */
    public function changePassword(): void
    {
        $this->requireCsrf();
        $user    = Auth::user();
        $current = (string) filter_input(INPUT_POST, 'current_password', FILTER_UNSAFE_RAW);
        $new     = (string) filter_input(INPUT_POST, 'new_password', FILTER_UNSAFE_RAW);
        $confirm = (string) filter_input(INPUT_POST, 'confirm_password', FILTER_UNSAFE_RAW);

        $errors = password_verify($current, $user['password']) ? [] : ['current_password' => 'Current password is incorrect.'];
        $errors += $this->users->passwordErrors($new, $confirm, 'new_password');
        if ($errors) {
            $this->view('user/change-password', ['pageTitle' => 'Change Password', 'errors' => $errors]);
            return;
        }
        $this->users->updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
        $this->users->setRememberToken((int) $user['id'], null);   // old remember-me cookies stop working
        Auth::forgetCookie();
        session_regenerate_id(true);
        flash('success', 'Your password was changed.');
        $this->redirect('/profile');
    }

    private function showProfile(string $email, ?string $error = null): void
    {
        $this->view('user/profile', ['pageTitle' => 'My Profile', 'user' => Auth::user(), 'email' => $email, 'error' => $error]);
    }
}
