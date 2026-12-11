<?php

/**
 * Retrieve and rank completed game sessions for the public leaderboard.
 */
function getLeaderboardRows(
    PDO $database,
    ?int $boardSize = null,
    ?string $difficulty = null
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

    $statement = $database->prepare(
        "SELECT
            pp.display_name,
            AVG(gs.elapsed_time) AS average_elapsed_time,
            AVG(gs.moves) AS average_moves,
            COUNT(gs.session_id) AS completed_games
         FROM sw_game_sessions gs
         INNER JOIN sw_puzzle_configurations pc
            ON pc.puzzle_id = gs.puzzle_id
         INNER JOIN sw_player_profiles pp
            ON pp.user_id = gs.user_id
         WHERE " . implode(" AND ", $whereClauses) . "
         GROUP BY pp.user_id, pp.display_name
         ORDER BY average_elapsed_time ASC,
            average_moves ASC,
            pp.display_name ASC"
    );
    $statement->execute($parameters);

    $rows = [];
    foreach ($statement->fetchAll() as $row) {
        $rows[] = [
            "displayName" => (string) $row["display_name"],
            "averageElapsedTime" =>
                (int) round((float) $row["average_elapsed_time"]),
            "averageMoves" =>
                (int) round((float) $row["average_moves"]),
            "completedGames" => (int) $row["completed_games"]
        ];
    }

    return $rows;
}
