<?php

/**
 * Retrieve and rank completed game sessions for the public leaderboard.
 */
function getLeaderboardRows(
    PDO $database,
    ?int $boardSize = null,
    ?string $difficulty = null,
    ?string $assistance = null
): array {
    $whereClauses = ["gs.status = 'completed'"];
    $parameters = [];

    if ($boardSize !== null) {
        $whereClauses[] = "pc.board_size = :board_size";
        $parameters["board_size"] = $boardSize;
    }

    if ($difficulty !== null) {
        $whereClauses[] = "pc.difficulty = :difficulty";
        $parameters["difficulty"] = $difficulty;
    }

    if ($assistance === "assisted") {
        $whereClauses[] = "(
            gs.assistance_used = TRUE
            OR gs.hints_used > 0
            OR gs.previews_used > 0
        )";
    } elseif ($assistance === "unassisted") {
        $whereClauses[] = "(
            gs.assistance_used = FALSE
            AND gs.hints_used = 0
            AND gs.previews_used = 0
        )";
    }

    $statement = $database->prepare(
        "WITH filtered_sessions AS (
            SELECT
                gs.session_id,
                gs.user_id,
                gs.elapsed_time,
                gs.moves,
                pp.display_name,
                ROW_NUMBER() OVER (
                    PARTITION BY gs.user_id
                    ORDER BY gs.elapsed_time ASC,
                        gs.moves ASC,
                        gs.session_id ASC
                ) AS player_rank,
                COUNT(*) OVER (
                    PARTITION BY gs.user_id
                ) AS games_played
            FROM sw_game_sessions gs
            INNER JOIN sw_puzzle_configurations pc
                ON pc.puzzle_id = gs.puzzle_id
            INNER JOIN sw_player_profiles pp
                ON pp.user_id = gs.user_id
            WHERE " . implode(" AND ", $whereClauses) . "
        )
        SELECT
            display_name,
            elapsed_time AS fastest_elapsed_time,
            moves AS fastest_moves,
            games_played
        FROM filtered_sessions
        WHERE player_rank = 1
        ORDER BY fastest_elapsed_time ASC,
            fastest_moves ASC,
            display_name ASC"
    );
    $statement->execute($parameters);

    $rows = [];
    foreach ($statement->fetchAll() as $row) {
        $rows[] = [
            "displayName" => (string) $row["display_name"],
            "fastestElapsedTime" =>
                (int) $row["fastest_elapsed_time"],
            "fastestMoves" => (int) $row["fastest_moves"],
            "gamesPlayed" => (int) $row["games_played"]
        ];
    }

    return $rows;
}
