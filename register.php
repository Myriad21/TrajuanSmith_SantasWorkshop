<?php
session_start();

require_once __DIR__ . '/includes/auth_validation.php';
require_once __DIR__ . '/includes/database.php';

if (isAuthenticated()) {
    header('Location: profile.php');
    exit();
}

$errors = [];
$username = '';
$csrfToken = createCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session has expired. Refresh the page and try again.';
    }

    $username = sanitizeTextInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $errors = array_merge(
        $errors,
        validateUsername($username),
        validatePassword($password)
    );

    if (!hash_equals($password, $confirmPassword)) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $database = getDatabaseConnection();

            $database->beginTransaction();

            $insertUser = $database->prepare(
                'INSERT INTO sw_users (username, password_hash)
                 VALUES (?, ?)'
            );
            $insertUser->execute([
                $username,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $userId = (int) $database->lastInsertId();

            $insertProfile = $database->prepare(
                "INSERT INTO sw_player_profiles (
                    user_id,
                    display_name,
                    magic_stars,
                    adaptive_difficulty
                 ) VALUES (?, ?, 0, 'easy')"
            );
            $insertProfile->execute([
                $userId,
                $username
            ]);

            $database->commit();

            setAuthenticatedUser($userId, $username);

            header('Location: profile.php');
            exit();
        } catch (PDOException $exception) {
            if (isset($database) && $database->inTransaction()) {
                $database->rollBack();
            }

            if ($exception->getCode() === '23000') {
                $errors[] = 'Username is already registered.';
            } else {
                $errors[] =
                    'Account registration could not be completed. Please try again.';
            }
        } catch (RuntimeException $exception) {
            $errors[] =
                'Account registration is unavailable. Please try again later.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Create a Santa's Workshop player account">
    <title>Register - Santa's Workshop</title>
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
                    <?php if (isAuthenticated()): ?>
                        <a href="profile.php">Profile</a>
                        <a href="logout.php">Logout</a>
                    <?php else: ?>
                        <a href="register.php" aria-current="page">Register</a>
                        <a href="login.php">Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="auth-layout register-layout" aria-label="Create a Santa's Workshop account">
            <div class="auth-art register-art">
                <img
                    class="register-scroll"
                    src="assets/images/authentication/register-requirement.png"
                    alt="Santa stands beside a parchment scroll showing the account requirements."
                >
                <div class="requirements-panel" aria-live="polite">
                    <h2>Account Checklist</h2>
                    <ul class="requirement-list">
                        <li data-requirement="username">
                            <span class="requirement-icon" aria-hidden="true">✕</span>
                            <span>Username: 3-30 letters, numbers, or underscores</span>
                            <span class="visually-hidden requirement-status">Not met</span>
                        </li>
                        <li data-requirement="length">
                            <span class="requirement-icon" aria-hidden="true">✕</span>
                            <span>At least 12 characters</span>
                            <span class="visually-hidden requirement-status">Not met</span>
                        </li>
                        <li data-requirement="uppercase">
                            <span class="requirement-icon" aria-hidden="true">✕</span>
                            <span>One uppercase letter</span>
                            <span class="visually-hidden requirement-status">Not met</span>
                        </li>
                        <li data-requirement="lowercase">
                            <span class="requirement-icon" aria-hidden="true">✕</span>
                            <span>One lowercase letter</span>
                            <span class="visually-hidden requirement-status">Not met</span>
                        </li>
                        <li data-requirement="number">
                            <span class="requirement-icon" aria-hidden="true">✕</span>
                            <span>One number</span>
                            <span class="visually-hidden requirement-status">Not met</span>
                        </li>
                        <li data-requirement="special">
                            <span class="requirement-icon" aria-hidden="true">✕</span>
                            <span>One special character</span>
                            <span class="visually-hidden requirement-status">Not met</span>
                        </li>
                        <li data-requirement="match">
                            <span class="requirement-icon" aria-hidden="true">✕</span>
                            <span>Passwords match</span>
                            <span class="visually-hidden requirement-status">Not met</span>
                        </li>
                    </ul>
                </div>
            </div>

            <section class="auth-card register-section" aria-labelledby="register-title">
                <h1 id="register-title">Create Your Account</h1>
                <p>Follow Santa's checklist to get your account ready.</p>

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
                    id="register-form"
                    action="register.php"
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
                            minlength="12"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            minlength="12"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <button type="submit" class="button">Create Account</button>
                </form>

                <p class="auth-link">
                    Already have an account?
                    <a href="login.php">Login here</a>
                </p>
            </section>
        </section>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 Santa's Workshop. All rights reserved.</p>
    </footer>
</body>
</html>
