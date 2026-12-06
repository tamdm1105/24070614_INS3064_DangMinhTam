<?php
/*
 * Page 3 — Summary (Homework 3, Dang Minh Tam, 24070614).
 * Shows everything collected on both forms (escaped with htmlspecialchars via e()).
 * "Start Over" destroys the session and returns to register.php.
 */
session_start();
require __DIR__ . '/common.php';

// "Start Over": wipe the session completely, then go back to the first page.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'start_over') {
    session_unset();
    session_destroy();
    redirect('register.php');
}

// Both forms must be completed first.
if (!isset($_SESSION['registration'], $_SESSION['survey'])) {
    redirect('register.php');
}

$registration = $_SESSION['registration'];
$survey       = $_SESSION['survey'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Summary · Homework 3</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <?= steps(3) ?>
    <main class="card">
        <h1>All done!</h1>
        <p class="thanks">🎉 Thank you, <strong><?= e($registration['name']) ?></strong>! Here is everything you told us.</p>

        <h2>Registration</h2>
        <dl>
            <dt>Full Name</dt><dd><?= e($registration['name']) ?></dd>
            <dt>Email</dt><dd><?= e($registration['email']) ?></dd>
            <dt>Age</dt><dd><?= e($registration['age']) ?></dd>
            <dt>Gender</dt><dd><?= e($registration['gender']) ?></dd>
        </dl>

        <h2>Survey</h2>
        <dl>
            <dt>Favorite Language</dt><dd><?= e($survey['language']) ?></dd>
            <dt>Experience Level</dt><dd><?= e($survey['experience']) ?></dd>
            <dt>Interests</dt>
            <dd class="tags">
                <?php foreach ($survey['interests'] as $interest): ?>
                    <span class="tag"><?= e($interest) ?></span>
                <?php endforeach; ?>
            </dd>
        </dl>

        <form method="post" action="summary.php" class="actions">
            <a href="survey.php" class="btn btn-secondary">← Edit answers</a>
            <button type="submit" name="action" value="start_over" class="btn btn-danger">Start Over</button>
        </form>
    </main>
    <footer>INS3064 · Homework 3 · Dang Minh Tam (24070614)</footer>
</div>
</body>
</html>
