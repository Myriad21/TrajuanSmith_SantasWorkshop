<?php

// Send a consistent JSON response
function sendJsonResponse(
    int $statusCode,
    array $data
): void {
    http_response_code($statusCode);

    header("Content-Type: application/json");
    header("Cache-Control: no-store");

    echo json_encode($data);

    exit;
}


// Validate the HTTP request method
function requireRequestMethod(string $method): void
{
    if ($_SERVER["REQUEST_METHOD"] !== $method) {

        header("Allow: " . $method);

        sendJsonResponse(405, [
            "success" => false,
            "error" => "method_not_allowed",
            "message" => "Invalid request method."
        ]);
    }
}


// Read and validate a JSON request
function readJsonRequest(): array
{
    $rawData = file_get_contents("php://input");

    $data = json_decode($rawData);

    if (
        json_last_error() !== JSON_ERROR_NONE
        || !($data instanceof stdClass)
    ) {
        sendJsonResponse(400, [
            "success" => false,
            "error" => "invalid_json",
            "message" => "Invalid JSON request."
        ]);
    }

    return json_decode($rawData, true);
}


// Require an authenticated player
function requireAuthenticatedUser(): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $userId = filter_var(
        $_SESSION["user_id"] ?? null,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if ($userId === false) {
        sendJsonResponse(401, [
            "success" => false,
            "error" => "authentication_required",
            "message" => "Please log in to continue."
        ]);
    }

    return $userId;
}

// Protect authenticated API requests against CSRF
function requireCsrfToken(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $sessionToken = $_SESSION["csrf_token"] ?? null;

    $requestToken =
        $_SERVER["HTTP_X_CSRF_TOKEN"] ?? null;

    if (
        !is_string($sessionToken) ||
        !is_string($requestToken) ||
        $sessionToken === "" ||
        !hash_equals($sessionToken, $requestToken)
    ) {
        sendJsonResponse(403, [
            "success" => false,
            "error" => "invalid_csrf_token",
            "message" => "Invalid security token."
        ]);
    }
}