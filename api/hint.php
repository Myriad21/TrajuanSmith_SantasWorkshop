<?php

require_once __DIR__ . "/../includes/api_helpers.php";
require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/../includes/magic_repository.php";
require_once __DIR__ . "/../includes/hint_generator.php";

requireRequestMethod("POST");

$userId = requireAuthenticatedUser();

requireCsrfToken();

$request = readJsonRequest();

$sessionId = $request["sessionId"] ?? null;

$resetCount = $request["resetCount"] ?? null;

$requestId = $request["requestId"] ?? null;

$moveHistory = $request["moveHistory"] ?? null;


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


// Validate movement history structure

if (
    !is_array($moveHistory) ||
    count($moveHistory) > 10000 ||
    array_values($moveHistory) !== $moveHistory
) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_move_history",
        "message" => "Invalid puzzle movement history."
    ]);
}


// Validate individual movement indexes

foreach ($moveHistory as $tileIndex) {

    if (
        !is_int($tileIndex) ||
        $tileIndex < 0 ||
        $tileIndex > 99
    ) {

        sendJsonResponse(400, [
            "success" => false,
            "error" => "invalid_move_history",
            "message" => "Invalid tile movement."
        ]);
    }
}


$pdo = null;

try {

    $pdo = getDatabaseConnection();

    $pdo->beginTransaction();

    $result = spendMagicStars(
        $pdo,
        $userId,
        $sessionId,
        "hint",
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

        $puzzleStatement = $pdo->prepare("
        SELECT
            pc.board_size,
            pc.initial_board,
            pc.solution_path

        FROM sw_game_sessions gs

        INNER JOIN sw_puzzle_configurations pc
            ON gs.puzzle_id = pc.puzzle_id

        WHERE gs.session_id = :session_id
          AND gs.user_id = :user_id
          AND gs.status = 'playing'
          AND gs.reset_count = :reset_count

        FOR UPDATE
    ");

    $puzzleStatement->execute([
        "session_id" => $sessionId,
        "user_id" => $userId,
        "reset_count" => $resetCount
    ]);

    $puzzle = $puzzleStatement->fetch();

    if (!$puzzle) {

        throw new RuntimeException(
            "Puzzle configuration could not be retrieved."
        );
    }

    $boardSize = (int) $puzzle["board_size"];

    $initialBoard = json_decode(
        $puzzle["initial_board"],
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $solutionPath = json_decode(
        $puzzle["solution_path"],
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    // Validate stored puzzle configuration

    if (
        !isValidBoardSize($boardSize) ||
        !is_array($initialBoard) ||
        !is_array($solutionPath) ||
        !isValidSolutionPath(
            $initialBoard,
            $solutionPath,
            $boardSize
        )
    ) {

        throw new RuntimeException(
            "Invalid stored puzzle configuration."
        );
    }

        $hint = generateMagicHint(
        $initialBoard,
        $solutionPath,
        $moveHistory,
        $boardSize
    );

    // Reject invalid or already completed puzzles

    if ($hint === null) {

        $pdo->rollBack();

        sendJsonResponse(422, [
            "success" => false,
            "error" => "hint_unavailable",
            "message" =>
                "A hint cannot be generated for the current puzzle state."
        ]);
    }

    // Attach the recommended movement

    $result["hint"] = $hint;

    // Commit the purchase only after generating a valid hint

    $pdo->commit();

    sendJsonResponse(200, [
        "success" => true,
        "message" => "Magic Hint activated.",
        "data" => $result
    ]);

} catch (Throwable $error) {

    if ($pdo !== null && $pdo->inTransaction()) {

        $pdo->rollBack();
    }

    error_log(
        "Magic Hint API error: " .
        $error->getMessage()
    );

    sendJsonResponse(500, [
        "success" => false,
        "error" => "server_error",
        "message" => "Unable to activate Magic Hint."
    ]);
}