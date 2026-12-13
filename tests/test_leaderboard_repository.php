<?php

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("CLI execution only.");
}

require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/../includes/leaderboard_repository.php";

try {
    $database = getDatabaseConnection();

    $allRows = getLeaderboardRows($database);
    $boardRows = getLeaderboardRows($database, 4, null);
    $difficultyRows = getLeaderboardRows(
        $database,
        null,
        "normal"
    );
    $assistedRows = getLeaderboardRows(
        $database,
        null,
        null,
        "assisted"
    );
    $unassistedRows = getLeaderboardRows(
        $database,
        null,
        null,
        "unassisted"
    );

    foreach ([$allRows, $boardRows, $difficultyRows, $assistedRows, $unassistedRows] as $rows) {
        $previousElapsed = null;
        $previousMoves = null;

        foreach ($rows as $row) {
            if (
                !isset($row["fastestElapsedTime"]) ||
                !isset($row["fastestMoves"]) ||
                !isset($row["gamesPlayed"])
            ) {
                throw new RuntimeException(
                    "Leaderboard row has an invalid shape."
                );
            }

            $elapsed = (int) $row["fastestElapsedTime"];
            $moves = (int) $row["fastestMoves"];

            if (
                $previousElapsed !== null &&
                (
                    $elapsed < $previousElapsed ||
                    (
                        $elapsed === $previousElapsed &&
                        $previousMoves !== null &&
                        $moves < $previousMoves
                    )
                )
            ) {
                throw new RuntimeException(
                    "Leaderboard rows are not ranked correctly."
                );
            }

            $previousElapsed = $elapsed;
            $previousMoves = $moves;
        }
    }

    echo "[PASS] Leaderboard repository query and row shape\n";
    echo "All: " . count($allRows) . " players\n";
    echo "4x4: " . count($boardRows) . " players\n";
    echo "Normal: " . count($difficultyRows) . " players\n";
    echo "Assisted: " . count($assistedRows) . " players\n";
    echo "Unassisted: " . count($unassistedRows) . " players\n";
    exit(0);
} catch (Throwable $error) {
    echo "[FAIL] " . $error->getMessage() . "\n";
    exit(1);
}
