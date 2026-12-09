<?php

/**
 * Shared server-side authentication input validation helpers.
 *
 * Database lookup and password verification belong in the PHP endpoints
 * after database.php has been configured.
 */

function sanitizeTextInput(string $value): string
{
    $value = trim($value);

    $value = str_replace(
        ["\0", "\r", "\n"],
        '',
        $value
    );

    return $value;
}

function createCsrfToken(): string
{
    if (empty($_SESSION['auth_csrf_token'])) {
        $_SESSION['auth_csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['auth_csrf_token'];
}

function validateCsrfToken($token): bool
{
    if (!is_string($token) ||
        empty($_SESSION['auth_csrf_token'])) {
        return false;
    }

    return hash_equals(
        $_SESSION['auth_csrf_token'],
        $token
    );
}

function validateUsername(string $username): array
{
    $errors = [];

    if (strlen($username) < 3 || strlen($username) > 30) {
        $errors[] =
            'Username must be between 3 and 30 characters.';
    }

    if (!preg_match('/\A[A-Za-z0-9_]+\z/', $username)) {
        $errors[] =
            'Username can only contain letters, numbers, and underscores.';
    }

    return $errors;
}

function validatePassword(string $password): array
{
    $errors = [];

    if (strlen($password) < 12) {
        $errors[] =
            'Password must be at least 12 characters long.';
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] =
            'Password must contain at least one uppercase letter.';
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] =
            'Password must contain at least one lowercase letter.';
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] =
            'Password must contain at least one number.';
    }

    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] =
            'Password must contain at least one special character.';
    }

    return $errors;
}

function isAuthenticated(): bool
{
    return isset($_SESSION['user_id'])
        && is_int($_SESSION['user_id'])
        && $_SESSION['user_id'] > 0;
}

function requireAuthentication(string $redirect = 'login.php'): void
{
    if (!isAuthenticated()) {
        header('Location: ' . $redirect);
        exit();
    }
}

function setAuthenticatedUser(int $userId, string $username): void
{
    session_regenerate_id(true);

    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;

    unset($_SESSION['auth_csrf_token']);
}
