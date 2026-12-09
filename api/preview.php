<?php

require_once __DIR__ . "/../includes/api_helpers.php";
require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/../includes/magic_repository.php";

requireRequestMethod("POST");

$userId = requireAuthenticatedUser();

requireCsrfToken();

$request = readJsonRequest();

$sessionId = $request["sessionId"] ?? null;

$resetCount = $request["resetCount"] ?? null;

$requestId = $request["requestId"] ?? null;


// Validate session ID

if (
    !is_int($sessionId) ||
    $sessionId < 1 ||
    $sessionId > 4294967295
) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_session_id",
        "message" => "Invalid game session ID."
    ]);
}


// Validate reset count

if (
    !is_int($resetCount) ||
    $resetCount < 0 ||
    $resetCount > 4294967295
) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_reset_count",
        "message" => "Invalid puzzle attempt."
    ]);
}


// Validate request ID

if (
    !is_string($requestId) ||
    !preg_match(
        '/\Aassist_[a-zA-Z0-9_-]{1,57}\z/',
        $requestId
    )
) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_request_id",
        "message" => "Invalid assistance request ID."
    ]);
}


$pdo = null;

try {

    $pdo = getDatabaseConnection();

    $pdo->beginTransaction();

    $result = spendMagicStars(
        $pdo,
        $userId,
        $sessionId,
        "preview",
        $resetCount,
        $requestId
    );

    // Handle rejected purchases

    if (!$result["success"]) {

        $pdo->rollBack();

        switch ($result["error"]) {

            case "profile_not_found":
            case "session_not_found":

                $statusCode = 404;

                break;

            case "invalid_request_id":
            case "invalid_assistance_type":

                $statusCode = 400;

                break;

            case "session_not_active":
            case "stale_game_attempt":
            case "duplicate_request":
            case "assistance_limit_reached":
            case "insufficient_magic_stars":

                $statusCode = 409;

                break;

            default:

                throw new RuntimeException(
                    "Unexpected assistance error."
                );
        }

        sendJsonResponse($statusCode, [
            "success" => false,
            "error" => $result["error"],
            "message" => $result["message"]
        ]);
    }

    // Save successful purchase

    $pdo->commit();

    sendJsonResponse(200, [
        "success" => true,
        "message" => "Picture Preview activated.",
        "data" => $result
    ]);

} catch (Throwable $error) {

    if ($pdo !== null && $pdo->inTransaction()) {

        $pdo->rollBack();
    }

    error_log(
        "Picture Preview API error: " .
        $error->getMessage()
    );

    sendJsonResponse(500, [
        "success" => false,
        "error" => "server_error",
        "message" => "Unable to activate Picture Preview."
    ]);
}