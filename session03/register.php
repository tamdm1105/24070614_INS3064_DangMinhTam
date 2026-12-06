<?php
/*
 * Page 1 — Registration form (Homework 3, Dang Minh Tam, 24070614).
 * POSTs to itself. Every field is validated on the server; on errors the form is shown again with an inline
 * message next to each invalid field and the values kept (except the passwords). On success the data is stored
 * in the session and header('Location') sends the user to survey.php.
 */
session_start();
require __DIR__ . '/common.php';

// Coming back from a later page? Start from the saved data, otherwise from an empty form.
$values = $_SESSION['registration'] ?? ['name' => '', 'email' => '', 'age' => '', 'gender' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'name'   => trim((string) ($_POST['name'] ?? '')),
        'email'  => trim((string) ($_POST['email'] ?? '')),
        'age'    => trim((string) ($_POST['age'] ?? '')),
        'gender' => (string) ($_POST['gender'] ?? ''),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    // ---- server-side validation (HTML5 attributes in the form are only a convenience) ----
    if ($values['name'] === '') {
        $errors['name'] = 'Full name is required.';
    } elseif (mb_strlen($values['name']) > 100) {
        $errors['name'] = 'Full name must be at most 100 characters.';
    }

    if ($values['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Please enter a valid email address (e.g. name@example.com).';
    }

    if (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }
    if ($confirm === '') {
        $errors['confirm_password'] = 'Please confirm your password.';
    } elseif ($confirm !== $password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    $age = filter_var($values['age'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 10, 'max_range' => 100]]);
    if ($age === false) {
        $errors['age'] = 'Age must be a whole number between 10 and 100.';
    }

    if (!in_array($values['gender'], GENDERS, true)) {
        $errors['gender'] = 'Please select a gender.';
    }

    if ($errors === []) {
        // The password is checked but never stored: later pages do not need it and must not display it.
        $_SESSION['registration'] = [
            'name'   => $values['name'],
            'email'  => $values['email'],
            'age'    => $age,
            'gender' => $values['gender'],
        ];
        redirect('survey.php');
    }
}

// Adds class="invalid" to a field wrapper that has an error.
$invalid = static fn(string $field): string => isset($errors[$field]) ? ' invalid' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register · Homework 3</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <?= steps(1) ?>
    <main class="card">
        <h1>Create your account</h1>
        <p class="lead">Step 1 of 3 — fields marked <span class="req">*</span> are required.</p>

        <?php if ($errors): ?>
            <div class="alert">Please fix the <?= count($errors) ?> highlighted field(s) below.</div>
        <?php endif; ?>

        <form method="post" action="register.php">
            <div class="field<?= $invalid('name') ?>">
                <label for="name">Full Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" maxlength="100" required value="<?= e($values['name']) ?>">
                <?= fieldError($errors, 'name') ?>
            </div>

            <div class="field<?= $invalid('email') ?>">
                <label for="email">Email <span class="req">*</span></label>
                <input type="email" id="email" name="email" required value="<?= e($values['email']) ?>">
                <?= fieldError($errors, 'email') ?>
            </div>

            <div class="field<?= $invalid('password') ?>">
                <label for="password">Password <span class="req">*</span></label>
                <input type="password" id="password" name="password" minlength="6" required>
                <?= fieldError($errors, 'password') ?>
            </div>

            <div class="field<?= $invalid('confirm_password') ?>">
                <label for="confirm_password">Confirm Password <span class="req">*</span></label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
                <?= fieldError($errors, 'confirm_password') ?>
            </div>

            <div class="field<?= $invalid('age') ?>">
                <label for="age">Age <span class="req">*</span></label>
                <input type="number" id="age" name="age" min="10" max="100" required value="<?= e($values['age']) ?>">
                <?= fieldError($errors, 'age') ?>
            </div>

            <div class="field<?= $invalid('gender') ?>">
                <span class="label">Gender <span class="req">*</span></span>
                <div class="choices">
                    <?php foreach (GENDERS as $gender): ?>
                        <label>
                            <input type="radio" name="gender" value="<?= e($gender) ?>" required<?= $values['gender'] === $gender ? ' checked' : '' ?>>
                            <?= e($gender) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= fieldError($errors, 'gender') ?>
            </div>

            <div class="actions">
                <button type="submit" class="btn">Next: Survey →</button>
            </div>
        </form>
    </main>
    <footer>INS3064 · Homework 3 · Dang Minh Tam (24070614)</footer>
</div>
</body>
</html>
