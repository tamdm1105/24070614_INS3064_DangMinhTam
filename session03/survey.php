<?php
/*
 * Page 2 — Survey form (Homework 3, Dang Minh Tam, 24070614).
 * Only reachable after registration (otherwise back to register.php). Validates the answers on the server
 * (at least one interest, only known options), merges them into the session and redirects to summary.php.
 */
session_start();
require __DIR__ . '/common.php';

if (!isset($_SESSION['registration'])) {
    redirect('register.php');   // no registration data yet
}

$values = $_SESSION['survey'] ?? ['language' => '', 'experience' => '', 'interests' => []];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $interests = $_POST['interests'] ?? [];
    $values = [
        'language'   => (string) ($_POST['language'] ?? ''),
        'experience' => (string) ($_POST['experience'] ?? ''),
        // keep only known options (in the form's order), whatever the browser sent
        'interests'  => is_array($interests) ? array_values(array_intersect(INTERESTS, $interests)) : [],
    ];

    if (!in_array($values['language'], LANGUAGES, true)) {
        $errors['language'] = 'Please choose your favorite programming language.';
    }
    if (!in_array($values['experience'], LEVELS, true)) {
        $errors['experience'] = 'Please choose your experience level.';
    }
    if ($values['interests'] === []) {
        $errors['interests'] = 'Please select at least one interest.';
    }

    if ($errors === []) {
        $_SESSION['survey'] = $values;   // merged next to $_SESSION['registration']
        redirect('summary.php');
    }
}

$invalid = static fn(string $field): string => isset($errors[$field]) ? ' invalid' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Survey · Homework 3</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <?= steps(2) ?>
    <main class="card">
        <h1>A few questions, <?= e($_SESSION['registration']['name']) ?></h1>
        <p class="lead">Step 2 of 3 — tell us about your programming background.</p>

        <?php if ($errors): ?>
            <div class="alert">Please fix the <?= count($errors) ?> highlighted field(s) below.</div>
        <?php endif; ?>

        <form method="post" action="survey.php">
            <div class="field<?= $invalid('language') ?>">
                <label for="language">Favorite Programming Language <span class="req">*</span></label>
                <select id="language" name="language" required>
                    <option value="">— Choose one —</option>
                    <?php foreach (LANGUAGES as $language): ?>
                        <option value="<?= e($language) ?>"<?= $values['language'] === $language ? ' selected' : '' ?>><?= e($language) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= fieldError($errors, 'language') ?>
            </div>

            <div class="field<?= $invalid('experience') ?>">
                <span class="label">Experience Level <span class="req">*</span></span>
                <div class="choices">
                    <?php foreach (LEVELS as $level): ?>
                        <label>
                            <input type="radio" name="experience" value="<?= e($level) ?>" required<?= $values['experience'] === $level ? ' checked' : '' ?>>
                            <?= e($level) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= fieldError($errors, 'experience') ?>
            </div>

            <div class="field<?= $invalid('interests') ?>">
                <span class="label">Interests <span class="req">*</span> <small>(choose at least one)</small></span>
                <div class="choices">
                    <?php foreach (INTERESTS as $interest): ?>
                        <label>
                            <input type="checkbox" name="interests[]" value="<?= e($interest) ?>"<?= in_array($interest, $values['interests'], true) ? ' checked' : '' ?>>
                            <?= e($interest) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= fieldError($errors, 'interests') ?>
            </div>

            <div class="actions">
                <a href="register.php" class="btn btn-secondary">← Back</a>
                <button type="submit" class="btn">Finish →</button>
            </div>
        </form>
    </main>
    <footer>INS3064 · Homework 3 · Dang Minh Tam (24070614)</footer>
</div>
</body>
</html>
