<?php

declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/User.php';

$database = new Database();
$user = new User($database);
if ($user->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$fullName = '';
$email = '';
$gender = '';
$pronouns = '';
$errors = [];
$allowedGenders = ['', 'Woman', 'Man', 'Non-binary', 'Self-describe'];
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$postString = static fn (string $key): string =>
    isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = $postString('full_name');
    $email = $postString('email');
    $password = $postString('password');
    $gender = $postString('gender');
    $pronouns = $postString('pronouns');

    if (!in_array($gender, $allowedGenders, true)) {
        $errors['gender'] = 'Select a valid gender option.';
    } else {
        $result = $user->register(
            $fullName,
            $email,
            $password,
            $gender,
            $pronouns
        );
        $errors = $result['errors'];

        if ($result['success']) {
            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account - GATEPASS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php">GATEPASS</a>
    <nav class="site-nav" aria-label="Account navigation">
        <a class="nav-cta" href="login.php">Login</a>
    </nav>
</header>
<main>
    <section class="box auth-box">
        <div class="section-head">
            <h1 class="section-title">Create your account</h1>
            <p class="section-sub">Join GATEPASS to book tickets and keep your event badges together.</p>
        </div>

        <?php if ($errors !== []): ?>
        <div class="errors" role="alert">
            <strong>Please review the following:</strong>
            <ul>
                <?php foreach ($errors as $message): ?>
                <li><?= $escape((string) $message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form method="post" action="register.php">
            <label for="full-name">Full name</label>
            <input id="full-name" type="text" name="full_name" value="<?= $escape($fullName) ?>" autocomplete="name" maxlength="100" required>

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="<?= $escape($email) ?>" autocomplete="email" maxlength="150" required>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>

            <label for="gender">Gender <span class="field-hint">Optional</span></label>
            <select id="gender" name="gender">
                <option value="" <?= $gender === '' ? 'selected' : '' ?>>Prefer not to say / Optional</option>
                <?php foreach (['Woman', 'Man', 'Non-binary', 'Self-describe'] as $option): ?>
                <option value="<?= $escape($option) ?>" <?= $gender === $option ? 'selected' : '' ?>><?= $escape($option) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="pronouns">Pronouns <span class="field-hint">Optional</span></label>
            <input id="pronouns" type="text" name="pronouns" value="<?= $escape($pronouns) ?>" placeholder="e.g., she/her, he/him, they/them (optional)" maxlength="50">

            <button type="submit" class="btn-primary">Register</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
    </section>
</main>
</body>
</html>
