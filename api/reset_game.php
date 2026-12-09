<?php

require_once __DIR__ . "/../includes/api_helpers.php";
require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/../includes/puzzle_validation.php";

requireRequestMethod("POST");

$userId = requireAuthenticatedUser();

requireCsrfToken();

$data = readJsonRequest();

$sessionId = $data["sessionId"] ?? null;

if (
    !is_int($sessionId) ||
    $sessionId < 1
) {
    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_session_id",
        "message" => "Invalid game session ID."
    ]);
}

$pdo = null;

try {

    $pdo = getDatabaseConnection();

    $pdo->beginTransaction();

    $sessionStatement = $pdo->prepare(
        "SELECT
            gs.session_id,
            gs.puzzle_id,
            gs.status,
            gs.difficulty_mode,
            gs.hint_limit,
            gs.preview_limit,
            gs.assistance_used,
            gs.reset_count,
            pc.initial_board,
            pc.board_size,
            pc.puzzle_mode,
            pc.difficulty
         FROM sw_game_sessions gs
         INNER JOIN sw_puzzle_configurations pc
            ON gs.puzzle_id = pc.puzzle_id
         WHERE gs.session_id = :session_id
            AND gs.user_id = :user_id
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

    // Only active game sessions can be reset
    if ($gameSession["status"] !== "playing") {

        $pdo->rollBack();

        sendJsonResponse(409, [
            "success" => false,
            "error" => "invalid_session_status",
            "message" => "Only active puzzles can be reset."
        ]);
    }

    // Retrieve the original shuffled board
    $boardSize = (int) $gameSession["board_size"];

    $initialBoard = json_decode(
        $gameSession["initial_board"],
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    // Verify the stored board before returning it
    if (
        !isValidBoard($initialBoard, $boardSize) ||
        isBoardSolved($initialBoard, $boardSize)
    ) {
        throw new RuntimeException(
            "Invalid stored puzzle configuration."
        );
    }

    // Reset gameplay counters and assistance usage
    $resetStatement = $pdo->prepare(
        "UPDATE sw_game_sessions
        SET
            moves = 0,
            elapsed_time = 0,
            hints_used = 0,
            previews_used = 0,
            reset_count = reset_count + 1,
            started_at = CURRENT_TIMESTAMP
        WHERE session_id = :session_id
            AND user_id = :user_id
            AND status = 'playing'"
    );

    $resetStatement->execute([
        "session_id" => $sessionId,
        "user_id" => $userId
    ]);

    if ($resetStatement->rowCount() !== 1) {

        throw new RuntimeException(
            "Game session could not be reset."
        );
    }

    // Permanently save the reset
    $pdo->commit();

    sendJsonResponse(200, [
        "success" => true,
        "message" => "Puzzle reset successfully.",
        "data" => [
            "sessionId" => $sessionId,
            "puzzleId" => (int) $gameSession["puzzle_id"],
            "puzzleMode" => $gameSession["puzzle_mode"],
            "boardSize" => $boardSize,
            "difficultyMode" => $gameSession["difficulty_mode"],
            "difficulty" => $gameSession["difficulty"],
            "board" => $initialBoard,
            "moves" => 0,
            "elapsedTime" => 0,
            "hintLimit" => (int) $gameSession["hint_limit"],
            "previewLimit" => (int) $gameSession["preview_limit"],
            "hintsUsed" => 0,
            "previewsUsed" => 0,
            "assistanceUsed" => (bool) $gameSession["assistance_used"],
            "resetCount" => (int) $gameSession["reset_count"] + 1,
            "status" => "playing"
        ]
    ]);

} catch (Throwable $error) {

    if ($pdo !== null && $pdo->inTransaction()) {

        $pdo->rollBack();
    }

    error_log(
        "Reset game error: " . $error->getMessage()
    );

    sendJsonResponse(500, [
        "success" => false,
        "error" => "reset_game_failed",
        "message" => "Unable to reset the puzzle. Please try again."
    ]);
}


