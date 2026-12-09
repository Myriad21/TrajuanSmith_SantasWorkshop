<?php

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("CLI execution only.");
}

require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/../includes/magic_repository.php";
require_once __DIR__ . "/../includes/difficulty_config.php";
require_once __DIR__ . "/../includes/puzzle_validation.php";

$passed = 0;
$failed = 0;

function runTest(string $name, $expected, $actual): void {

    global $passed, $failed;

    if ($expected === $actual) {

        echo "[PASS] " . $name . "\n";
        $passed++;

    } else {

        echo "[FAIL] " . $name . "\n";

        echo "Expected: " . var_export($expected, true) . "\n";
        echo "Actual: " . var_export($actual, true) . "\n";

        $failed++;
    }
}

function createMagicTestSession(
    PDO $pdo,
    int $userId,
    int $puzzleId,
    string $status
): int {

    $config = getDifficultyConfig("easy");

    $moves = $status === "completed" ? 1 : 0;

    $elapsedTime = $status === "completed" ? 10 : 0;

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
        )

        VALUES (
            :user_id,
            :puzzle_id,
            :difficulty_mode,
            :status,
            :moves,
            :elapsed_time,
            :hint_limit,
            :preview_limit,
            :ended_at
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
        "preview_limit" => $config["previewLimit"],
        "ended_at" => $status === "playing"
            ? null
            : date("Y-m-d H:i:s")
    ]);

    return (int) $pdo->lastInsertId();
}

$pdo = null;

try {

    echo "\n=== Holiday Magic Database Tests ===\n\n";

    $pdo = getDatabaseConnection();

    echo "[CONNECTED] Database connection established.\n";

    $pdo->beginTransaction();

    echo "[TRANSACTION] Test transaction started.\n\n";

    $testUserId = random_int(1000000000, 1499999999);
    $secondUserId = random_int(1500000000, 2000000000);

    $profileStatement = $pdo->prepare("
        INSERT INTO sw_player_profiles (
            user_id,
            display_name
        )

        VALUES (
            :user_id,
            :display_name
        )
    ");

    $profileStatement->execute([
        "user_id" => $testUserId,
        "display_name" => "Magic Test Player"
    ]);

    $profileStatement->execute([
        "user_id" => $secondUserId,
        "display_name" => "Second Magic Test Player"
    ]);

    $balanceStatement = $pdo->prepare("
        SELECT magic_stars

        FROM sw_player_profiles

        WHERE user_id = :user_id
    ");

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    $startingBalance = $balanceStatement->fetchColumn();

    runTest(
        "First test player exists",
        true,
        $startingBalance !== false
    );

    runTest(
        "First player starts with zero Magic Stars",
        0,
        (int) $startingBalance
    );

    $balanceStatement->execute([
        "user_id" => $secondUserId
    ]);

    $secondStartingBalance = $balanceStatement->fetchColumn();

    runTest(
        "Second test player exists",
        true,
        $secondStartingBalance !== false
    );

    runTest(
        "Second player starts with zero Magic Stars",
        0,
        (int) $secondStartingBalance
    );

    // Create temporary puzzle configurations 
    $testBoard = [
        1,  2,  3,  4,
        5,  6,  7,  8,
        9, 10, 11, 12,
        13, 14, 0, 15
    ];

    $testSolutionPath = [15];

    $puzzleStatement = $pdo->prepare("
        INSERT INTO sw_puzzle_configurations (
            puzzle_mode,
            board_size,
            difficulty,
            initial_board,
            solution_path,
            shuffle_count
        )

        VALUES (
            :puzzle_mode,
            :board_size,
            :difficulty,
            :initial_board,
            :solution_path,
            :shuffle_count
        )
    ");

    $puzzleStatement->execute([
        "puzzle_mode" => "village",
        "board_size" => 4,
        "difficulty" => "easy",
        "initial_board" => json_encode($testBoard),
        "solution_path" => json_encode($testSolutionPath),
        "shuffle_count" => getShuffleCount(4, "easy")
    ]);

    $testPuzzleId = (int) $pdo->lastInsertId();

    runTest(
        "Temporary puzzle configuration created",
        true,
        $testPuzzleId > 0
    );

    runTest(
        "Temporary puzzle has a valid solution path",
        true,
        isValidSolutionPath(
            $testBoard,
            $testSolutionPath,
            4
        )
    );

    // Create temporary game sessions 
    $firstSessionId = createMagicTestSession(
        $pdo,
        $testUserId,
        $testPuzzleId,
        "completed"
    );

    $secondSessionId = createMagicTestSession(
        $pdo,
        $testUserId,
        $testPuzzleId,
        "completed"
    );

    $abandonedSessionId = createMagicTestSession(
        $pdo,
        $testUserId,
        $testPuzzleId,
        "abandoned"
    );

    $playingSessionId = createMagicTestSession(
        $pdo,
        $testUserId,
        $testPuzzleId,
        "playing"
    );

    $foreignSessionId = createMagicTestSession(
        $pdo,
        $secondUserId,
        $testPuzzleId,
        "completed"
    );

    runTest(
        "First completed session created",
        true,
        $firstSessionId > 0
    );

    runTest(
        "Second completed session created",
        true,
        $secondSessionId > 0
    );

    runTest(
        "Abandoned session created",
        true,
        $abandonedSessionId > 0
    );

    runTest(
        "Active playing session created",
        true,
        $playingSessionId > 0
    );

    runTest(
        "Second player's completed session created",
        true,
        $foreignSessionId > 0
    );


    // Test the first completion reward

    $firstReward = awardCompletionMagicStars(
        $pdo,
        $testUserId,
        $firstSessionId
    );

    runTest(
        "First completion reward awarded",
        true,
        $firstReward["rewardAwarded"]
    );

    runTest(
        "First completion earns two Magic Stars",
        2,
        $firstReward["starsEarned"]
    );

    runTest(
        "First reward returns correct balance",
        2,
        $firstReward["magicStars"]
    );

    runTest(
        "First reward transaction created",
        true,
        $firstReward["transactionId"] > 0
    );

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    $currentBalance = $balanceStatement->fetchColumn();

    runTest(
        "First reward balance persisted in database",
        2,
        (int) $currentBalance
    );

    runTest(
        "First session has a recorded completion reward",
        true,
        hasReceivedCompletionReward(
            $pdo,
            $firstSessionId
        )
    );

    $transactionStatement = $pdo->prepare("
        SELECT
            session_id,
            transaction_type,
            amount,
            balance_after,
            request_id

        FROM sw_magic_transactions

        WHERE transaction_id = :transaction_id
    ");

    $transactionStatement->execute([
        "transaction_id" => $firstReward["transactionId"]
    ]);

    $firstTransaction = $transactionStatement->fetch();

    if (!$firstTransaction) {
        throw new RuntimeException(
            "First reward transaction was not found."
        );
    }

    runTest(
        "Reward transaction references correct session",
        $firstSessionId,
        (int) $firstTransaction["session_id"]
    );

    runTest(
        "Reward transaction has correct type",
        "completion_reward",
        $firstTransaction["transaction_type"]
    );

    runTest(
        "Reward transaction records correct amount",
        2,
        (int) $firstTransaction["amount"]
    );

    runTest(
        "Reward transaction records correct resulting balance",
        2,
        (int) $firstTransaction["balance_after"]
    );

    runTest(
        "Reward transaction has correct request ID",
        "completion_" . $firstSessionId,
        $firstTransaction["request_id"]
    );

    // Test duplicate completion reward
    $duplicateReward = awardCompletionMagicStars(
        $pdo,
        $testUserId,
        $firstSessionId
    );

    runTest(
        "Duplicate completion reward not awarded",
        false,
        $duplicateReward["rewardAwarded"]
    );

    runTest(
        "Duplicate completion earns zero stars",
        0,
        $duplicateReward["starsEarned"]
    );

    runTest(
        "Duplicate completion returns unchanged balance",
        2,
        $duplicateReward["magicStars"]
    );

    runTest(
        "Duplicate completion creates no transaction ID",
        null,
        $duplicateReward["transactionId"]
    );

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Database balance unchanged after duplicate reward",
        2,
        (int) $balanceStatement->fetchColumn()
    );

    $rewardCountStatement = $pdo->prepare("
        SELECT COUNT(*)

        FROM sw_magic_transactions

        WHERE session_id = :session_id
        AND transaction_type = 'completion_reward'
    ");

    $rewardCountStatement->execute([
        "session_id" => $firstSessionId
    ]);

    runTest(
        "First session has exactly one completion reward",
        1,
        (int) $rewardCountStatement->fetchColumn()
    );

    // Test a second successful completion
    $secondReward = awardCompletionMagicStars(
        $pdo,
        $testUserId,
        $secondSessionId
    );

    runTest(
        "Second completion reward awarded",
        true,
        $secondReward["rewardAwarded"]
    );

    runTest(
        "Second completion earns two Magic Stars",
        2,
        $secondReward["starsEarned"]
    );

    runTest(
        "Second reward returns accumulated balance",
        4,
        $secondReward["magicStars"]
    );

    runTest(
        "Second reward transaction created",
        true,
        $secondReward["transactionId"] > 0
    );

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Accumulated balance correctly stored in database",
        4,
        (int) $balanceStatement->fetchColumn()
    );

    $rewardCountStatement->execute([
        "session_id" => $secondSessionId
    ]);

    runTest(
        "Second session has exactly one completion reward",
        1,
        (int) $rewardCountStatement->fetchColumn()
    );

    // Test invalid completion reward requests

    $invalidRewardCases = [
        [
            "name" => "Abandoned puzzle reward rejected",
            "sessionId" => $abandonedSessionId,
            "expectedMessage" =>
                "Only completed puzzles can receive Magic Stars."
        ],
        [
            "name" => "Unfinished puzzle reward rejected",
            "sessionId" => $playingSessionId,
            "expectedMessage" =>
                "Only completed puzzles can receive Magic Stars."
        ],
        [
            "name" => "Another player's puzzle reward rejected",
            "sessionId" => $foreignSessionId,
            "expectedMessage" => "Game session not found."
        ]
    ];

    foreach ($invalidRewardCases as $testCase) {

        $rejected = false;

        try {

            awardCompletionMagicStars(
                $pdo,
                $testUserId,
                $testCase["sessionId"]
            );

        } catch (RuntimeException $error) {

            $rejected = $error->getMessage()
                === $testCase["expectedMessage"];
        }

        runTest(
            $testCase["name"],
            true,
            $rejected
        );

        runTest(
            $testCase["name"] . " - no reward recorded",
            false,
            hasReceivedCompletionReward(
                $pdo,
                $testCase["sessionId"]
            )
        );
    }

    // Verify balances after rejected requests

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "First player's balance unchanged after invalid requests",
        4,
        (int) $balanceStatement->fetchColumn()
    );

    $balanceStatement->execute([
        "user_id" => $secondUserId
    ]);

    runTest(
        "Second player's balance remains unchanged",
        0,
        (int) $balanceStatement->fetchColumn()
    );

    // Test database-level duplicate reward protection

    $duplicateRejected = false;

    $pdo->exec("SAVEPOINT duplicate_magic_reward_test");

    try {

        recordMagicTransaction(
            $pdo,
            $firstSessionId,
            "completion_reward",
            MAGIC_COMPLETION_REWARD,
            6,
            "duplicate_test_" . $firstSessionId
        );

    } catch (PDOException $error) {

        $duplicateRejected =
            (int) ($error->errorInfo[1] ?? 0) === 1062;

        if (!$duplicateRejected) {
            throw $error;
        }

    } finally {

        $pdo->exec(
            "ROLLBACK TO SAVEPOINT duplicate_magic_reward_test"
        );

        $pdo->exec(
            "RELEASE SAVEPOINT duplicate_magic_reward_test"
        );
    }

    runTest(
        "Database rejects duplicate completion reward",
        true,
        $duplicateRejected
    );

    // Verify overall Magic Star transaction integrity

    $playerRewardStatement = $pdo->prepare("
        SELECT
            COUNT(*) AS total_rewards,
            COALESCE(SUM(mt.amount), 0) AS total_stars

        FROM sw_magic_transactions mt

        INNER JOIN sw_game_sessions gs
            ON mt.session_id = gs.session_id

        WHERE gs.user_id = :user_id
        AND mt.transaction_type = 'completion_reward'
    ");

    $playerRewardStatement->execute([
        "user_id" => $testUserId
    ]);

    $rewardSummary = $playerRewardStatement->fetch();

    runTest(
        "First player has exactly two completion rewards",
        2,
        (int) $rewardSummary["total_rewards"]
    );

    runTest(
        "First player's reward ledger totals four stars",
        4,
        (int) $rewardSummary["total_stars"]
    );

    $rewardCountStatement->execute([
        "session_id" => $firstSessionId
    ]);

    runTest(
        "First session still has exactly one reward",
        1,
        (int) $rewardCountStatement->fetchColumn()
    );

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Final player balance remains four stars",
        4,
        (int) $balanceStatement->fetchColumn()
    );

} catch (Throwable $error) {

    echo "[ERROR] " . $error->getMessage() . "\n";

    $failed++;

} finally {

    if ($pdo !== null && $pdo->inTransaction()) {

        $pdo->rollBack();

        echo "\n[ROLLBACK] Test transaction rolled back.\n";
    }
}

// Verify that all temporary records were removed

if (
    $pdo !== null &&
    !$pdo->inTransaction() &&
    isset(
        $testUserId,
        $secondUserId,
        $testPuzzleId,
        $firstSessionId,
        $secondSessionId,
        $abandonedSessionId,
        $playingSessionId,
        $foreignSessionId
    )
) {

    try {

        echo "\n=== Rollback Verification ===\n\n";

        $cleanupStatement = $pdo->prepare("
            SELECT COUNT(*)

            FROM sw_player_profiles

            WHERE user_id IN (?, ?)
        ");

        $cleanupStatement->execute([
            $testUserId,
            $secondUserId
        ]);

        runTest(
            "Temporary player profiles removed",
            0,
            (int) $cleanupStatement->fetchColumn()
        );


        $cleanupStatement = $pdo->prepare("
            SELECT COUNT(*)

            FROM sw_game_sessions

            WHERE user_id IN (?, ?)
        ");

        $cleanupStatement->execute([
            $testUserId,
            $secondUserId
        ]);

        runTest(
            "Temporary game sessions removed",
            0,
            (int) $cleanupStatement->fetchColumn()
        );


        $cleanupStatement = $pdo->prepare("
            SELECT COUNT(*)

            FROM sw_puzzle_configurations

            WHERE puzzle_id = ?
        ");

        $cleanupStatement->execute([
            $testPuzzleId
        ]);

        runTest(
            "Temporary puzzle configuration removed",
            0,
            (int) $cleanupStatement->fetchColumn()
        );


        $cleanupStatement = $pdo->prepare("
            SELECT COUNT(*)

            FROM sw_magic_transactions

            WHERE session_id IN (?, ?, ?, ?, ?)
        ");

        $cleanupStatement->execute([
            $firstSessionId,
            $secondSessionId,
            $abandonedSessionId,
            $playingSessionId,
            $foreignSessionId
        ]);

        runTest(
            "Temporary Magic Star transactions removed",
            0,
            (int) $cleanupStatement->fetchColumn()
        );

    } catch (Throwable $error) {

        echo "[ERROR] " . $error->getMessage() . "\n";

        $failed++;
    }
}

echo "\n=== Test Summary ===\n";

echo "Passed: " . $passed . "\n";
echo "Failed: " . $failed . "\n";
echo "Total: " . ($passed + $failed) . "\n";

exit($failed > 0 ? 1 : 0);