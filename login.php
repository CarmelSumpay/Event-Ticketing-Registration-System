<?php

declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/User.php';

$database = new Database();
$user = new User($database);
if ($user->isLoggedIn()) {
    header('Location: ' . ($user->isAdmin() ? 'admin/dashboard.php' : 'index.php'));
    exit;
}

$email = '';
$error = '';
$registered = isset($_GET['registered']) && $_GET['registered'] === '1';
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$postString = static fn (string $key): string =>
    isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $postString('email');
    $password = $postString('password');
    if ($user->login($email, $password)) {
        header('Location: ' . ($user->isAdmin() ? 'admin/dashboard.php' : 'index.php'));
        exit;
    }

    $error = 'The email or password you entered is incorrect.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - GATEPASS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php">GATEPASS</a>
    <nav class="site-nav" aria-label="Account navigation">
        <a class="nav-cta" href="register.php">Register</a>
    </nav>
</header>
<main>
    <section class="box auth-box">
        <div class="section-head">
            <h1 class="section-title">Welcome back</h1>
            <p class="section-sub">Log in to book tickets and view your digital event badges.</p>
        </div>

        <?php if ($registered): ?>
        <p class="flash-success" role="status">Your account is ready. Please log in.</p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
        <p class="errors" role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>

        <form method="post" action="login.php">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="<?= $escape($email) ?>" autocomplete="email" required>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>

            <button type="submit" class="btn-primary">Log in</button>
        </form>
        <p class="auth-switch">New to GATEPASS? <a href="register.php">Create an account</a></p>
    </section>
</main>
</body>
</html>
