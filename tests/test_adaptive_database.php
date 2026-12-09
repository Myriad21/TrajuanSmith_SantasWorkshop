<?php

// Prevent execution through a web browser
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("CLI execution only.");
}

require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/../includes/adaptive_repository.php";
require_once __DIR__ . "/../includes/difficulty_config.php";

$passed = 0;
$failed = 0;

function runTest(
    string $name,
    $expected,
    $actual
): void {

    global $passed, $failed;

    if ($expected === $actual) {

        echo "[PASS] $name\n";
        $passed++;

    } else {

        echo "[FAIL] $name\n";

        echo "Expected: ";
        var_export($expected);

        echo "\nActual: ";
        var_export($actual);

        echo "\n";

        $failed++;
    }
}

function createTestPuzzle(
    PDO $pdo,
    string $difficulty = "easy"
): int {

    // Create a valid 4x4 puzzle that is one move from completion
    $board = [
        1,  2,  3,  4,
        5,  6,  7,  8,
        9, 10, 11, 12,
        13, 14, 0, 15
    ];

    $solutionPath = [15];

    $statement = $pdo->prepare("
        INSERT INTO sw_puzzle_configurations (
            puzzle_mode,
            board_size,
            difficulty,
            initial_board,
            solution_path,
            shuffle_count
        ) VALUES (
            :puzzle_mode,
            :board_size,
            :difficulty,
            :initial_board,
            :solution_path,
            :shuffle_count
        )
    ");

    $statement->execute([
        "puzzle_mode" => "village",
        "board_size" => 4,
        "difficulty" => $difficulty,
        "initial_board" => json_encode($board),
        "solution_path" => json_encode($solutionPath),
        "shuffle_count" => getShuffleCount(4, $difficulty)
    ]);

    return (int) $pdo->lastInsertId();
}

function createTestGameSession(
    PDO $pdo,
    int $userId,
    int $puzzleId,
    string $status,
    int $moves,
    int $elapsedTime,
    string $difficulty = "easy"
): int {

    $config = getDifficultyConfig($difficulty);

    $statement = $pdo->prepare("
        INSERT INTO sw_game_sessions (
            user_id,
            puzzle_id,
            difficulty_mode,
            status,
            moves,
            elapsed_time,
            hint_limit,
            preview_limit,
            ended_at
        ) VALUES (
            :user_id,
            :puzzle_id,
            :difficulty_mode,
            :status,
            :moves,
            :elapsed_time,
            :hint_limit,
            :preview_limit,
            CURRENT_TIMESTAMP
        )
    ");

    $statement->execute([
        "user_id" => $userId,
        "puzzle_id" => $puzzleId,
        "difficulty_mode" => "adaptive",
        "status" => $status,
        "moves" => $moves,
        "elapsed_time" => $elapsedTime,
        "hint_limit" => $config["hintLimit"],
        "preview_limit" => $config["previewLimit"]
    ]);

    return (int) $pdo->lastInsertId();
}

$pdo = null;

try {

    $pdo = getDatabaseConnection();

    echo "=== Adaptive Difficulty Database Tests ===\n\n";

    echo "[CONNECTED] MySQL database connection established.\n";

    $pdo->beginTransaction();

    echo "[STARTED] Test transaction started.\n";

    // Create a temporary test player
    $testUserId = random_int(1000000000, 2000000000);

    $profileStatement = $pdo->prepare("
        INSERT INTO sw_player_profiles (
            user_id,
            display_name
        ) VALUES (
            :user_id,
            :display_name
        )
    ");

    $profileStatement->execute([
        "user_id" => $testUserId,
        "display_name" => "Adaptive Test Player"
    ]);

    echo "[CREATED] Temporary test player: $testUserId\n\n";

    // Retrieve the newly created player profile
    $profileStatement = $pdo->prepare("
        SELECT user_id, magic_stars, adaptive_difficulty

        FROM sw_player_profiles

        WHERE user_id = :user_id
    ");

    $profileStatement->execute([
        "user_id" => $testUserId
    ]);

    $testProfile = $profileStatement->fetch();

    if (!$testProfile) {
        throw new RuntimeException(
            "Temporary test profile could not be retrieved."
        );
    }

    runTest(
        "New player profile exists",
        $testUserId,
        (int) $testProfile["user_id"]
    );

    runTest(
        "New player starts at Easy difficulty",
        "easy",
        $testProfile["adaptive_difficulty"]
    );

    runTest(
        "New player starts with zero Magic Stars",
        0,
        (int) $testProfile["magic_stars"]
    );

    // Verify that the new player has no skill history
    $latestHistory = getLatestSkillHistory(
        $pdo,
        $testUserId
    );

    runTest(
        "New player has no skill history",
        null,
        $latestHistory
    );

    // Retrieve the new player's adaptation state
    $adaptationState = getPlayerAdaptationState(
        $pdo,
        $testUserId,
        $testProfile["adaptive_difficulty"]
    );

    runTest(
        "Initial adaptive difficulty is Easy",
        "easy",
        $adaptationState["adaptiveDifficulty"]
    );

    runTest(
        "Initial strong streak is zero",
        0,
        $adaptationState["strongStreak"]
    );

    runTest(
        "Initial weak streak is zero",
        0,
        $adaptationState["weakStreak"]
    );

    // Create a reusable test puzzle
    $testPuzzleId = createTestPuzzle($pdo);

    runTest(
        "Test puzzle configuration created",
        true,
        $testPuzzleId > 0
    );

    // Retrieve the stored puzzle configuration
    $puzzleStatement = $pdo->prepare("
        SELECT puzzle_mode, board_size, difficulty,
            initial_board, solution_path

        FROM sw_puzzle_configurations

        WHERE puzzle_id = :puzzle_id
    ");

    $puzzleStatement->execute([
        "puzzle_id" => $testPuzzleId
    ]);

    $testPuzzle = $puzzleStatement->fetch();

    if (!$testPuzzle) {
        throw new RuntimeException(
            "Test puzzle could not be retrieved."
        );
    }

    runTest(
        "Test puzzle mode is Village",
        "village",
        $testPuzzle["puzzle_mode"]
    );

    runTest(
        "Test puzzle board size is 4",
        4,
        (int) $testPuzzle["board_size"]
    );

    runTest(
        "Test puzzle difficulty is Easy",
        "easy",
        $testPuzzle["difficulty"]
    );

    runTest(
        "Stored test puzzle has a valid solution path",
        true,
        isValidSolutionPath(
            json_decode($testPuzzle["initial_board"], true),
            json_decode($testPuzzle["solution_path"], true),
            (int) $testPuzzle["board_size"]
        )
    );

    echo "\n=== First Strong Completion ===\n";

// Create the first completed game session
$firstSessionId = createTestGameSession(
    $pdo,
    $testUserId,
    $testPuzzleId,
    "completed",
    40,
    90
);

runTest(
    "First completed session created",
    true,
    $firstSessionId > 0
);

$firstCompletion = [
    "sessionId" => $firstSessionId,
    "puzzleId" => $testPuzzleId,
    "puzzleMode" => "village",
    "boardSize" => 4,
    "difficultyMode" => "adaptive",
    "difficulty" => "easy",
    "moves" => 40,
    "elapsedTime" => 90,
    "hintsUsed" => 0,
    "previewsUsed" => 0,
    "assistanceUsed" => false,
    "resetCount" => 0,
    "status" => "completed"
];

$firstAdaptation = processAdaptiveDifficulty(
    $pdo,
    $testUserId,
    $testProfile["adaptive_difficulty"],
    $firstCompletion
);

runTest(
    "First completion is eligible",
    true,
    $firstAdaptation["eligible"]
);

runTest(
    "First completion rated Strong",
    "strong",
    $firstAdaptation["performanceRating"]
);

runTest(
    "First completion strong streak is 1",
    1,
    $firstAdaptation["strongStreak"]
);

runTest(
    "First completion weak streak is 0",
    0,
    $firstAdaptation["weakStreak"]
);

runTest(
    "First completion recommendation remains Easy",
    "easy",
    $firstAdaptation["recommendedDifficulty"]
);

runTest(
    "First completion does not change difficulty",
    false,
    $firstAdaptation["difficultyChanged"]
);

runTest(
    "First skill history record created",
    true,
    $firstAdaptation["historyId"] > 0
);

// Retrieve the saved performance evaluation
$firstHistory = getLatestSkillHistory(
    $pdo,
    $testUserId
);

if ($firstHistory === null) {
    throw new RuntimeException(
        "First skill history record was not found."
    );
}

runTest(
    "Stored history belongs to first session",
    $firstSessionId,
    $firstHistory["sessionId"]
);

runTest(
    "Stored performance rating is Strong",
    "strong",
    $firstHistory["performanceRating"]
);

runTest(
    "Stored strong streak is 1",
    1,
    $firstHistory["strongStreak"]
);

runTest(
    "Stored recommendation is Easy",
    "easy",
    $firstHistory["recommendedDifficulty"]
);

// Retrieve the current profile difficulty
$difficultyStatement = $pdo->prepare("
    SELECT adaptive_difficulty

    FROM sw_player_profiles

    WHERE user_id = :user_id
");

$difficultyStatement->execute([
    "user_id" => $testUserId
]);

$currentDifficulty = $difficultyStatement->fetchColumn();

runTest(
    "Database profile difficulty remains Easy",
    "easy",
    $currentDifficulty
);

echo "\n=== Second Strong Completion ===\n";

$secondSessionId = createTestGameSession(
    $pdo,
    $testUserId,
    $testPuzzleId,
    "completed",
    38,
    85
);

runTest(
    "Second completed session created",
    true,
    $secondSessionId > 0
);

$secondCompletion = array_replace(
    $firstCompletion,
    [
        "sessionId" => $secondSessionId,
        "moves" => 38,
        "elapsedTime" => 85
    ]
);

$secondAdaptation = processAdaptiveDifficulty(
    $pdo,
    $testUserId,
    $currentDifficulty,
    $secondCompletion
);

runTest(
    "Second completion is eligible",
    true,
    $secondAdaptation["eligible"]
);

runTest(
    "Second completion rated Strong",
    "strong",
    $secondAdaptation["performanceRating"]
);

runTest(
    "Second completion strong streak is 2",
    2,
    $secondAdaptation["strongStreak"]
);

runTest(
    "Second completion weak streak is 0",
    0,
    $secondAdaptation["weakStreak"]
);

runTest(
    "Second completion recommendation remains Easy",
    "easy",
    $secondAdaptation["recommendedDifficulty"]
);

runTest(
    "Second completion does not change difficulty",
    false,
    $secondAdaptation["difficultyChanged"]
);

runTest(
    "Second skill history record created",
    true,
    $secondAdaptation["historyId"] > 0
);

$secondHistory = getLatestSkillHistory(
    $pdo,
    $testUserId
);

if ($secondHistory === null) {
    throw new RuntimeException(
        "Second skill history record was not found."
    );
}

runTest(
    "Latest history belongs to second session",
    $secondSessionId,
    $secondHistory["sessionId"]
);

runTest(
    "Second stored performance rating is Strong",
    "strong",
    $secondHistory["performanceRating"]
);

runTest(
    "Second stored strong streak is 2",
    2,
    $secondHistory["strongStreak"]
);

runTest(
    "Second stored recommendation is Easy",
    "easy",
    $secondHistory["recommendedDifficulty"]
);

// Retrieve the profile difficulty again
$difficultyStatement->execute([
    "user_id" => $testUserId
]);

$currentDifficulty = $difficultyStatement->fetchColumn();

runTest(
    "Profile difficulty remains Easy after second run",
    "easy",
    $currentDifficulty
);

echo "\n=== Third Strong Completion ===\n";

$thirdSessionId = createTestGameSession(
    $pdo,
    $testUserId,
    $testPuzzleId,
    "completed",
    35,
    80
);

runTest(
    "Third completed session created",
    true,
    $thirdSessionId > 0
);

$thirdCompletion = array_replace(
    $firstCompletion,
    [
        "sessionId" => $thirdSessionId,
        "moves" => 35,
        "elapsedTime" => 80
    ]
);

$thirdAdaptation = processAdaptiveDifficulty(
    $pdo,
    $testUserId,
    $currentDifficulty,
    $thirdCompletion
);

runTest(
    "Third completion is eligible",
    true,
    $thirdAdaptation["eligible"]
);

runTest(
    "Third completion rated Strong",
    "strong",
    $thirdAdaptation["performanceRating"]
);

runTest(
    "Previous difficulty was Easy",
    "easy",
    $thirdAdaptation["previousDifficulty"]
);

runTest(
    "Third completion recommends Normal",
    "normal",
    $thirdAdaptation["recommendedDifficulty"]
);

runTest(
    "Third completion changes difficulty",
    true,
    $thirdAdaptation["difficultyChanged"]
);

runTest(
    "Strong streak resets after difficulty increase",
    0,
    $thirdAdaptation["strongStreak"]
);

runTest(
    "Weak streak remains zero",
    0,
    $thirdAdaptation["weakStreak"]
);

runTest(
    "Third skill history record created",
    true,
    $thirdAdaptation["historyId"] > 0
);

$thirdHistory = getLatestSkillHistory(
    $pdo,
    $testUserId
);

if ($thirdHistory === null) {
    throw new RuntimeException(
        "Third skill history record was not found."
    );
}

runTest(
    "Latest history belongs to third session",
    $thirdSessionId,
    $thirdHistory["sessionId"]
);

runTest(
    "Third stored performance rating is Strong",
    "strong",
    $thirdHistory["performanceRating"]
);

runTest(
    "Stored previous difficulty is Easy",
    "easy",
    $thirdHistory["previousDifficulty"]
);

runTest(
    "Stored recommendation is Normal",
    "normal",
    $thirdHistory["recommendedDifficulty"]
);

runTest(
    "Stored strong streak resets to zero",
    0,
    $thirdHistory["strongStreak"]
);

runTest(
    "Stored weak streak is zero",
    0,
    $thirdHistory["weakStreak"]
);

// Retrieve the updated profile difficulty
$difficultyStatement->execute([
    "user_id" => $testUserId
]);

$currentDifficulty = $difficultyStatement->fetchColumn();

runTest(
    "Database profile difficulty increased to Normal",
    "normal",
    $currentDifficulty
);

$updatedState = getPlayerAdaptationState(
    $pdo,
    $testUserId,
    $currentDifficulty
);

runTest(
    "Restored adaptation state uses Normal difficulty",
    "normal",
    $updatedState["adaptiveDifficulty"]
);

runTest(
    "Restored strong streak is zero",
    0,
    $updatedState["strongStreak"]
);

runTest(
    "Restored weak streak is zero",
    0,
    $updatedState["weakStreak"]
);

echo "\n=== Abandoned Fourth Session ===\n";

// Create a Normal difficulty puzzle
$normalPuzzleId = createTestPuzzle(
    $pdo,
    "normal"
);

// Create the abandoned game session
$fourthSessionId = createTestGameSession(
    $pdo,
    $testUserId,
    $normalPuzzleId,
    "abandoned",
    90,
    200,
    "normal"
);

runTest(
    "Normal difficulty test puzzle created",
    true,
    $normalPuzzleId > 0
);

runTest(
    "Abandoned fourth session created",
    true,
    $fourthSessionId > 0
);

$fourthCompletion = array_replace(
    $firstCompletion,
    [
        "sessionId" => $fourthSessionId,
        "puzzleId" => $normalPuzzleId,
        "difficulty" => "normal",
        "moves" => 90,
        "elapsedTime" => 200,
        "status" => "abandoned"
    ]
);

$fourthAdaptation = processAdaptiveDifficulty(
    $pdo,
    $testUserId,
    $currentDifficulty,
    $fourthCompletion
);

runTest(
    "Abandoned session is ineligible",
    false,
    $fourthAdaptation["eligible"]
);

runTest(
    "Abandoned session has no performance rating",
    null,
    $fourthAdaptation["performanceRating"]
);

runTest(
    "Abandoned session creates no history ID",
    null,
    $fourthAdaptation["historyId"]
);

runTest(
    "Recommendation remains Normal",
    "normal",
    $fourthAdaptation["recommendedDifficulty"]
);

runTest(
    "Abandoned session does not change difficulty",
    false,
    $fourthAdaptation["difficultyChanged"]
);

runTest(
    "Strong streak remains zero",
    0,
    $fourthAdaptation["strongStreak"]
);

runTest(
    "Weak streak remains zero",
    0,
    $fourthAdaptation["weakStreak"]
);

// Retrieve the latest skill history
$historyAfterAbandonment = getLatestSkillHistory(
    $pdo,
    $testUserId
);

runTest(
    "Latest skill history remains unchanged",
    $thirdHistory,
    $historyAfterAbandonment
);

// Retrieve the current profile difficulty
$difficultyStatement->execute([
    "user_id" => $testUserId
]);

$currentDifficulty = $difficultyStatement->fetchColumn();

runTest(
    "Database profile remains Normal after abandonment",
    "normal",
    $currentDifficulty
);

// Verify no evaluation exists for the abandoned session
$abandonedHistoryStatement = $pdo->prepare("
    SELECT COUNT(*)

    FROM sw_skill_history

    WHERE session_id = :session_id
");

$abandonedHistoryStatement->execute([
    "session_id" => $fourthSessionId
]);

runTest(
    "Abandoned session has no skill history record",
    0,
    (int) $abandonedHistoryStatement->fetchColumn()
);

echo "\n=== Database Integrity Tests ===\n";

// Count the test player's game sessions by status
$sessionCountStatement = $pdo->prepare("
    SELECT
        COUNT(*) AS total_sessions,
        SUM(status = 'completed') AS completed_sessions,
        SUM(status = 'abandoned') AS abandoned_sessions

    FROM sw_game_sessions

    WHERE user_id = :user_id
");

$sessionCountStatement->execute([
    "user_id" => $testUserId
]);

$sessionCounts = $sessionCountStatement->fetch();

runTest(
    "Player has exactly four game sessions",
    4,
    (int) $sessionCounts["total_sessions"]
);

runTest(
    "Player has exactly three completed sessions",
    3,
    (int) $sessionCounts["completed_sessions"]
);

runTest(
    "Player has exactly one abandoned session",
    1,
    (int) $sessionCounts["abandoned_sessions"]
);

$historyCountStatement = $pdo->prepare("
    SELECT COUNT(*)

    FROM sw_skill_history sh

    INNER JOIN sw_game_sessions gs
        ON sh.session_id = gs.session_id

    WHERE gs.user_id = :user_id
");

$historyCountStatement->execute([
    "user_id" => $testUserId
]);

runTest(
    "Player has exactly three skill evaluations",
    3,
    (int) $historyCountStatement->fetchColumn()
);

echo "\n=== Duplicate Evaluation Test ===\n";

$duplicateRejected = false;

// Establish a recovery point inside the test transaction
$pdo->exec("SAVEPOINT duplicate_evaluation_test");

try {

    $duplicateThresholds = getPerformanceThresholds(
        4,
        "easy"
    );

    saveSkillHistory(
        $pdo,
        $thirdSessionId,
        "strong",
        $thirdAdaptation,
        $duplicateThresholds
    );

} catch (PDOException $error) {

    // MySQL error 1062 indicates a duplicate entry
    $duplicateRejected =
        (int) ($error->errorInfo[1] ?? 0) === 1062;

    if (!$duplicateRejected) {
        throw $error;
    }

} finally {

    $pdo->exec(
        "ROLLBACK TO SAVEPOINT duplicate_evaluation_test"
    );

    $pdo->exec(
        "RELEASE SAVEPOINT duplicate_evaluation_test"
    );
}

runTest(
    "Duplicate skill evaluation is rejected",
    true,
    $duplicateRejected
);

// Verify that no additional evaluation was created
$historyCountStatement->execute([
    "user_id" => $testUserId
]);

runTest(
    "Skill history count remains three",
    3,
    (int) $historyCountStatement->fetchColumn()
);

// Verify that the latest evaluation remains unchanged
runTest(
    "Original skill history remains intact",
    $thirdHistory,
    getLatestSkillHistory($pdo, $testUserId)
);

// Verify that the player's difficulty remains unchanged
$difficultyStatement->execute([
    "user_id" => $testUserId
]);

runTest(
    "Profile difficulty remains Normal",
    "normal",
    $difficultyStatement->fetchColumn()
);


} catch (Throwable $error) {

    echo "[ERROR] " . $error->getMessage() . "\n";

    $failed++;

} finally {

    if ($pdo !== null && $pdo->inTransaction()) {

        $pdo->rollBack();

        echo "[ROLLBACK] Test transaction rolled back.\n";
    }
}

// Verify that temporary records were removed
if (
    $pdo !== null &&
    isset($testUserId, $testPuzzleId, $normalPuzzleId) &&
    !$pdo->inTransaction()
) {

    echo "\n=== Rollback Cleanup Tests ===\n";

    try {

        $cleanupQueries = [
            "Temporary player profile removed" => "
                SELECT COUNT(*)
                FROM sw_player_profiles
                WHERE user_id = :id
            ",

            "Temporary game sessions removed" => "
                SELECT COUNT(*)
                FROM sw_game_sessions
                WHERE user_id = :id
            "
        ];

        foreach ($cleanupQueries as $name => $query) {

            $statement = $pdo->prepare($query);

            $statement->execute([
                "id" => $testUserId
            ]);

            runTest(
                $name,
                0,
                (int) $statement->fetchColumn()
            );
        }

        // Verify temporary puzzle configurations
        $statement = $pdo->prepare("
            SELECT COUNT(*)
            FROM sw_puzzle_configurations
            WHERE puzzle_id IN (:easy_id, :normal_id)
        ");

        $statement->execute([
            "easy_id" => $testPuzzleId,
            "normal_id" => $normalPuzzleId
        ]);

        runTest(
            "Temporary puzzle configurations removed",
            0,
            (int) $statement->fetchColumn()
        );

        // Verify temporary skill evaluations
        $statement = $pdo->prepare("
            SELECT COUNT(*)
            FROM sw_skill_history
            WHERE session_id IN (
                :first_id,
                :second_id,
                :third_id
            )
        ");

        $statement->execute([
            "first_id" => $firstSessionId,
            "second_id" => $secondSessionId,
            "third_id" => $thirdSessionId
        ]);

        runTest(
            "Temporary skill history records removed",
            0,
            (int) $statement->fetchColumn()
        );

    } catch (Throwable $error) {

        echo "[ERROR] Cleanup verification failed: "
            . $error->getMessage() . "\n";

        $failed++;
    }
}

echo "\n=== Test Summary ===\n";

echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total: " . ($passed + $failed) . "\n";

exit($failed > 0 ? 1 : 0);