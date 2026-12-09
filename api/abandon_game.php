<?php

require_once __DIR__ . "/../includes/api_helpers.php";
require_once __DIR__ . "/../includes/database.php";

requireRequestMethod("POST");

$userId = requireAuthenticatedUser();

requireCsrfToken();

$data = readJsonRequest();

$sessionId = $data["sessionId"] ?? null;
$moves = $data["moves"] ?? null;
$elapsedTime = $data["elapsedTime"] ?? null;

// Validate session ID
if (!is_int($sessionId) || $sessionId < 1) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_session_id",
        "message" => "Invalid game session ID."
    ]);
}

// Validate move count
if (!is_int($moves) || $moves < 0 || $moves > 4294967295) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_moves",
        "message" => "Invalid move count."
    ]);
}

// Validate elapsed time
if (!is_int($elapsedTime) || $elapsedTime < 0 || $elapsedTime > 4294967295) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_elapsed_time",
        "message" => "Invalid elapsed time."
    ]);
}

$pdo = null;

try {

    $pdo = getDatabaseConnection();

    $pdo->beginTransaction();

    $sessionStatement = $pdo->prepare(
        "SELECT session_id, status
         FROM sw_game_sessions
         WHERE session_id = :session_id
            AND user_id = :user_id
         FOR UPDATE"
    );

    $sessionStatement->execute([
        "session_id" => $sessionId,
        "user_id" => $userId
    ]);

    $gameSession = $sessionStatement->fetch();

    if (!$gameSession) {

        $pdo->rollBack();

        sendJsonResponse(404, [
            "success" => false,
            "error" => "session_not_found",
            "message" => "Game session could not be found."
        ]);
    }

    // Only active sessions can be abandoned
    if ($gameSession["status"] !== "playing") {

        $pdo->rollBack();

        sendJsonResponse(409, [
            "success" => false,
            "error" => "invalid_session_status",
            "message" => "Only active puzzles can be abandoned."
        ]);
    }

    // Mark the game session as abandoned
    $abandonStatement = $pdo->prepare(
        "UPDATE sw_game_sessions
        SET
            status = 'abandoned',
            moves = :moves,
            elapsed_time = :elapsed_time,
            ended_at = CURRENT_TIMESTAMP
        WHERE session_id = :session_id
            AND user_id = :user_id
            AND status = 'playing'"
    );

    $abandonStatement->execute([
        "moves" => $moves,
        "elapsed_time" => $elapsedTime,
        "session_id" => $sessionId,
        "user_id" => $userId
    ]);

    if ($abandonStatement->rowCount() !== 1) {

        throw new RuntimeException(
            "Game session could not be abandoned."
        );
    }

        $pdo->commit();

    sendJsonResponse(200, [
        "success" => true,
        "message" => "Puzzle abandoned successfully.",
        "data" => [
            "sessionId" => $sessionId,
            "moves" => $moves,
            "elapsedTime" => $elapsedTime,
            "status" => "abandoned"
        ]
    ]);

} catch (Throwable $error) {

    if ($pdo !== null && $pdo->inTransaction()) {

        $pdo->rollBack();
    }

    error_log(
        "Abandon game error: " . $error->getMessage()
    );

    sendJsonResponse(500, [
        "success" => false,
        "error" => "abandon_game_failed",
        "message" => "Unable to abandon the puzzle. Please try again."
    ]);
}