<?php

require_once __DIR__ . "/../includes/api_helpers.php";
require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/../includes/leaderboard_repository.php";

requireRequestMethod("GET");

$boardSize = null;
$difficulty = null;

if (($boardSizeValue = $_GET["boardSize"] ?? "all") !== "all") {
    if (
        filter_var($boardSizeValue, FILTER_VALIDATE_INT) === false ||
        !in_array((int) $boardSizeValue, [3, 4, 6, 8, 10], true)
    ) {
        sendJsonResponse(400, [
            "success" => false,
            "error" => "invalid_board_size",
            "message" => "Unsupported board size."
        ]);
    }
    $boardSize = (int) $boardSizeValue;
}

if (($difficultyValue = $_GET["difficulty"] ?? "all") !== "all") {
    if (!in_array($difficultyValue, ["easy", "normal", "hard"], true)) {
        sendJsonResponse(400, [
            "success" => false,
            "error" => "invalid_difficulty",
            "message" => "Unsupported difficulty."
        ]);
    }
    $difficulty = $difficultyValue;
}

try {
    $database = getDatabaseConnection();
    $rows = getLeaderboardRows(
        $database,
        $boardSize,
        $difficulty
    );

    sendJsonResponse(200, [
        "success" => true,
        "rows" => $rows
    ]);
} catch (PDOException $exception) {
    error_log("Leaderboard database error: " . $exception->getMessage());
    sendJsonResponse(503, [
        "success" => false,
        "error" => "leaderboard_unavailable",
        "message" => "The leaderboard is temporarily unavailable."
    ]);
} catch (RuntimeException $exception) {
    error_log("Leaderboard configuration error: " . $exception->getMessage());
    sendJsonResponse(503, [
        "success" => false,
        "error" => "leaderboard_unavailable",
        "message" => "The leaderboard is temporarily unavailable."
    ]);
}
