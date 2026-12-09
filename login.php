<?php
session_start();

require_once __DIR__ . '/includes/auth_validation.php';

if (isset($_SESSION['user'])) {
    header('Location: game.php');
    exit();
}

$errors = [];
$username = '';
$loginAttemptFailed = false;
$csrfToken = createCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginAttemptFailed = true;

    if (!validateCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session has expired. Refresh the page and try again.';
    }

    $username = sanitizeTextInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $errors = array_merge(
        $errors,
        validateUsername($username)
    );

    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if (empty($errors)) {
        // Add prepared-statement lookup and password verification here
        // when includes/database.php is configured for CODD.
        $errors[] =
            'Account login is not configured yet. Please try again after database setup.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Log in to Santa's Workshop">
    <title>Login - Santa's Workshop</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/auth.css">
    <script src="js/auth.js" defer></script>
</head>

<body>
    <header class="site-header">
        <nav class="site-nav" aria-label="Main navigation">
            <a href="index.php" class="site-logo">
                Santa's Workshop
            </a>

            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="leaderboard.php">Leaderboard</a></li>
            </ul>

            <div class="profile-menu">
                <button
                    type="button"
                    class="profile-menu-button"
                    id="profile-menu-button"
                    aria-expanded="false"
                    aria-controls="profile-menu-dropdown"
                    aria-label="Open account menu"
                >
                    <img
                        src="assets/images/profile.png"
                        alt=""
                        width="44"
                        height="44"
                    >
                </button>

                <div
                    class="profile-menu-dropdown"
                    id="profile-menu-dropdown"
                    hidden
                >
                    <?php if (isset($_SESSION['user'])): ?>
                        <a href="profile.php">Profile</a>
                        <a href="logout.php">Logout</a>
                    <?php else: ?>
                        <a href="register.php">Register</a>
                        <a href="login.php" aria-current="page">Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="auth-layout login-layout" aria-label="Log in to Santa's Workshop">
            <div class="auth-art login-art">
                <img
                    class="login-santa"
                    src="assets/images/authentication/<?= $loginAttemptFailed ? 'login-fail.png' : 'login-default.png' ?>"
                    alt="<?= $loginAttemptFailed ? 'An angry Santa disapprovingly looks toward the login form.' : 'Santa points toward the login form.' ?>"
                >
                <p class="auth-art-caption" aria-live="polite">
                    <?= $loginAttemptFailed
                        ? 'NAUGHTY NAUGHTY!'
                        : 'Login here to get to the North Pole.' ?>
                </p>
            </div>

            <section class="auth-card login-section" aria-labelledby="login-title">
                <h1 id="login-title">Welcome Back</h1>
                <p>Log in to continue restoring Christmas magic.</p>

                <?php if (!empty($errors)): ?>
                    <div class="error-message" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form
                    id="login-form"
                    action="login.php"
                    method="post"
                    autocomplete="on"
                    novalidate
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                            minlength="3"
                            maxlength="30"
                            pattern="[A-Za-z0-9_]+"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button type="submit" class="button">Login</button>
                </form>

                <p class="auth-link">
                    Don't have an account?
                    <a href="register.php">Register here</a>
                </p>
            </section>
        </section>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 Santa's Workshop. All rights reserved.</p>
    </footer>
</body>
</html>
