<?php

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("CLI execution only.");
}

require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/../includes/magic_repository.php";
require_once __DIR__ . "/../includes/difficulty_config.php";
require_once __DIR__ . "/../includes/puzzle_validation.php";
require_once __DIR__ . "/../includes/hint_generator.php";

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

     echo "\n=== Magic Star Spending Tests ===\n\n";

        // Purchase a Picture Preview

        $previewRequestId = "assist_preview_" . $playingSessionId;

        $previewPurchase = spendMagicStars(
            $pdo,
            $testUserId,
            $playingSessionId,
            "preview",
            0,
            $previewRequestId
        );

        runTest(
            "Picture Preview purchase successful",
            true,
            $previewPurchase["success"]
        );

        runTest(
            "Picture Preview costs one Magic Star",
            1,
            $previewPurchase["starsSpent"]
        );

        runTest(
            "Picture Preview returns correct balance",
            3,
            $previewPurchase["magicStars"]
        );

        runTest(
            "Picture Preview duration is five seconds",
            5,
            $previewPurchase["duration"]
        );

        runTest(
            "Picture Preview usage incremented",
            1,
            $previewPurchase["used"]
        );

        runTest(
            "Picture Preview allowance is three",
            3,
            $previewPurchase["limit"]
        );

        runTest(
            "Two Picture Previews remain",
            2,
            $previewPurchase["remaining"]
        );

        runTest(
            "Session marked as assisted",
            true,
            $previewPurchase["assistanceUsed"]
        );

        runTest(
            "Picture Preview transaction created",
            true,
            $previewPurchase["transactionId"] > 0
        );

        // Purchase a Magic Hint

    $hintRequestId = "assist_hint_" . $playingSessionId;

    $hintPurchase = spendMagicStars(
        $pdo,
        $testUserId,
        $playingSessionId,
        "hint",
        0,
        $hintRequestId
    );

    runTest(
        "Magic Hint purchase successful",
        true,
        $hintPurchase["success"]
    );

    runTest(
        "Magic Hint costs two Magic Stars",
        2,
        $hintPurchase["starsSpent"]
    );

    runTest(
        "Magic Hint returns correct balance",
        1,
        $hintPurchase["magicStars"]
    );

    runTest(
        "Magic Hint duration is five seconds",
        5,
        $hintPurchase["duration"]
    );

    runTest(
        "Magic Hint usage incremented",
        1,
        $hintPurchase["used"]
    );

    runTest(
        "Magic Hint allowance is five",
        5,
        $hintPurchase["limit"]
    );

    runTest(
        "Four Magic Hints remain",
        4,
        $hintPurchase["remaining"]
    );

    runTest(
        "Magic Hint marks session as assisted",
        true,
        $hintPurchase["assistanceUsed"]
    );

    runTest(
        "Magic Hint transaction created",
        true,
        $hintPurchase["transactionId"] > 0
    );

    // Verify actual database balance

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Balance after both purchases stored correctly",
        1,
        (int) $balanceStatement->fetchColumn()
    );


    // Verify actual session assistance usage

    $assistanceStatement = $pdo->prepare("
        SELECT
            hints_used,
            previews_used,
            assistance_used,
            reset_count

        FROM sw_game_sessions

        WHERE session_id = :session_id
    ");

    $assistanceStatement->execute([
        "session_id" => $playingSessionId
    ]);

    $assistanceRecord = $assistanceStatement->fetch();

    if (!$assistanceRecord) {

        throw new RuntimeException(
            "Assistance session record not found."
        );
    }

    runTest(
        "Database records one hint used",
        1,
        (int) $assistanceRecord["hints_used"]
    );

    runTest(
        "Database records one preview used",
        1,
        (int) $assistanceRecord["previews_used"]
    );

    runTest(
        "Database permanently marks session as assisted",
        true,
        (bool) $assistanceRecord["assistance_used"]
    );

    runTest(
        "Purchases do not change reset count",
        0,
        (int) $assistanceRecord["reset_count"]
    );

    // Verify Magic Star expenditure records

    $expenditureStatement = $pdo->prepare("
        SELECT
            transaction_type,
            amount,
            balance_after,
            request_id

        FROM sw_magic_transactions

        WHERE session_id = :session_id

        ORDER BY transaction_id ASC
    ");

    $expenditureStatement->execute([
        "session_id" => $playingSessionId
    ]);

    $expenditures = $expenditureStatement->fetchAll();

    runTest(
        "Exactly two expenditure records created",
        2,
        count($expenditures)
    );

    if (count($expenditures) !== 2) {

        throw new RuntimeException(
            "Unexpected number of expenditure records."
        );
    }

    runTest(
        "First expenditure is a preview",
        "preview",
        $expenditures[0]["transaction_type"]
    );

    runTest(
        "Preview expenditure records negative one",
        -1,
        (int) $expenditures[0]["amount"]
    );

    runTest(
        "Preview expenditure records balance of three",
        3,
        (int) $expenditures[0]["balance_after"]
    );

    runTest(
        "Preview request ID stored correctly",
        $previewRequestId,
        $expenditures[0]["request_id"]
    );

    runTest(
        "Second expenditure is a hint",
        "hint",
        $expenditures[1]["transaction_type"]
    );

    runTest(
        "Hint expenditure records negative two",
        -2,
        (int) $expenditures[1]["amount"]
    );

    runTest(
        "Hint expenditure records balance of one",
        1,
        (int) $expenditures[1]["balance_after"]
    );

    runTest(
        "Hint request ID stored correctly",
        $hintRequestId,
        $expenditures[1]["request_id"]
    );

    // Test duplicate assistance request

    $duplicatePurchase = spendMagicStars(
        $pdo,
        $testUserId,
        $playingSessionId,
        "preview",
        0,
        $previewRequestId
    );

    runTest(
        "Duplicate assistance purchase rejected",
        false,
        $duplicatePurchase["success"]
    );

    runTest(
        "Duplicate assistance returns correct error",
        "duplicate_request",
        $duplicatePurchase["error"]
    );

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Duplicate purchase does not deduct stars",
        1,
        (int) $balanceStatement->fetchColumn()
    );

    // Test insufficient Magic Stars

    $insufficientPurchase = spendMagicStars(
        $pdo,
        $testUserId,
        $playingSessionId,
        "hint",
        0,
        "assist_insufficient_" . $playingSessionId
    );

    runTest(
        "Purchase with insufficient stars rejected",
        false,
        $insufficientPurchase["success"]
    );

    runTest(
        "Insufficient balance returns correct error",
        "insufficient_magic_stars",
        $insufficientPurchase["error"]
    );

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Insufficient purchase leaves balance unchanged",
        1,
        (int) $balanceStatement->fetchColumn()
    );

    $assistanceStatement->execute([
        "session_id" => $playingSessionId
    ]);

    $assistanceRecord = $assistanceStatement->fetch();

    runTest(
        "Rejected purchases do not consume hints",
        1,
        (int) $assistanceRecord["hints_used"]
    );

    runTest(
        "Rejected purchases do not consume previews",
        1,
        (int) $assistanceRecord["previews_used"]
    );

    $expenditureStatement->execute([
        "session_id" => $playingSessionId
    ]);

    runTest(
        "Rejected purchases create no additional transactions",
        2,
        count($expenditureStatement->fetchAll())
    );

    echo "\n=== Assistance Restriction Tests ===\n\n";

    $invalidAssistanceCases = [
        [
            "name" => "Completed session",
            "sessionId" => $firstSessionId,
            "powerUp" => "preview",
            "resetCount" => 0,
            "expectedError" => "session_not_active"
        ],
        [
            "name" => "Abandoned session",
            "sessionId" => $abandonedSessionId,
            "powerUp" => "preview",
            "resetCount" => 0,
            "expectedError" => "session_not_active"
        ],
        [
            "name" => "Another player's session",
            "sessionId" => $foreignSessionId,
            "powerUp" => "preview",
            "resetCount" => 0,
            "expectedError" => "session_not_found"
        ],
        [
            "name" => "Outdated attempt",
            "sessionId" => $playingSessionId,
            "powerUp" => "preview",
            "resetCount" => 1,
            "expectedError" => "stale_game_attempt"
        ],
        [
            "name" => "Invalid power-up",
            "sessionId" => $playingSessionId,
            "powerUp" => "invalid",
            "resetCount" => 0,
            "expectedError" => "invalid_assistance_type"
        ]
    ];

    foreach ($invalidAssistanceCases as $index => $testCase) {

        $requestId = "assist_invalid_" .
            $playingSessionId . "_" . $index;

        $result = spendMagicStars(
            $pdo,
            $testUserId,
            $testCase["sessionId"],
            $testCase["powerUp"],
            $testCase["resetCount"],
            $requestId
        );

        runTest(
            $testCase["name"] . " request rejected",
            false,
            $result["success"]
        );

        runTest(
            $testCase["name"] . " returns correct error",
            $testCase["expectedError"],
            $result["error"]
        );

        runTest(
            $testCase["name"] . " creates no transaction",
            false,
            hasMagicRequest($pdo, $requestId)
        );
    }

    $invalidRequest = spendMagicStars(
        $pdo,
        $testUserId,
        $playingSessionId,
        "preview",
        0,
        "invalid request ID"
    );

    runTest(
        "Malformed request ID rejected",
        false,
        $invalidRequest["success"]
    );

    runTest(
        "Malformed request returns correct error",
        "invalid_request_id",
        $invalidRequest["error"]
    );

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Invalid requests leave player balance unchanged",
        1,
        (int) $balanceStatement->fetchColumn()
    );

    $balanceStatement->execute([
        "user_id" => $secondUserId
    ]);

    runTest(
        "Invalid requests leave second player balance unchanged",
        0,
        (int) $balanceStatement->fetchColumn()
    );

    $assistanceStatement->execute([
        "session_id" => $playingSessionId
    ]);

    $assistanceRecord = $assistanceStatement->fetch();

    runTest(
        "Invalid requests do not consume hints",
        1,
        (int) $assistanceRecord["hints_used"]
    );

    runTest(
        "Invalid requests do not consume previews",
        1,
        (int) $assistanceRecord["previews_used"]
    );

    $expenditureStatement->execute([
        "session_id" => $playingSessionId
    ]);

    runTest(
        "Invalid requests create no additional expenditures",
        2,
        count($expenditureStatement->fetchAll())
    );

    echo "\n=== Assistance Allowance Tests ===\n\n";

    $pdo->exec("SAVEPOINT assistance_limit_test");

    try {

        // Temporarily provide sufficient test funds

        updateMagicStarBalance(
            $pdo,
            $testUserId,
            1,
            20
        );

        // Consume the two remaining previews

        for ($i = 0; $i < 2; $i++) {

            $purchase = spendMagicStars(
                $pdo,
                $testUserId,
                $playingSessionId,
                "preview",
                0,
                "assist_limit_preview_" .
                    $playingSessionId . "_" . $i
            );

            runTest(
                "Remaining preview purchase " . ($i + 1),
                true,
                $purchase["success"]
            );
        }

        // Attempt to exceed the preview allowance

        $exhaustedPreview = spendMagicStars(
            $pdo,
            $testUserId,
            $playingSessionId,
            "preview",
            0,
            "assist_exhausted_preview_" . $playingSessionId
        );

        runTest(
            "Exhausted preview allowance rejected",
            false,
            $exhaustedPreview["success"]
        );

        runTest(
            "Exhausted preview returns correct error",
            "assistance_limit_reached",
            $exhaustedPreview["error"]
        );

        // Consume the four remaining hints

        for ($i = 0; $i < 4; $i++) {

            $purchase = spendMagicStars(
                $pdo,
                $testUserId,
                $playingSessionId,
                "hint",
                0,
                "assist_limit_hint_" .
                    $playingSessionId . "_" . $i
            );

            runTest(
                "Remaining hint purchase " . ($i + 1),
                true,
                $purchase["success"]
            );
        }

        // Attempt to exceed the hint allowance

        $exhaustedHint = spendMagicStars(
            $pdo,
            $testUserId,
            $playingSessionId,
            "hint",
            0,
            "assist_exhausted_hint_" . $playingSessionId
        );

        runTest(
            "Exhausted hint allowance rejected",
            false,
            $exhaustedHint["success"]
        );

        runTest(
            "Exhausted hint returns correct error",
            "assistance_limit_reached",
            $exhaustedHint["error"]
        );

        // Verify final balance

        $balanceStatement->execute([
            "user_id" => $testUserId
        ]);

        runTest(
            "Exhausted purchases do not deduct additional stars",
            10,
            (int) $balanceStatement->fetchColumn()
        );

        // Verify assistance counters

        $assistanceStatement->execute([
            "session_id" => $playingSessionId
        ]);

        $assistanceRecord = $assistanceStatement->fetch();

        runTest(
            "Preview usage cannot exceed three",
            3,
            (int) $assistanceRecord["previews_used"]
        );

        runTest(
            "Hint usage cannot exceed five",
            5,
            (int) $assistanceRecord["hints_used"]
        );

        $expenditureStatement->execute([
            "session_id" => $playingSessionId
        ]);

        runTest(
            "Exactly eight successful expenditures recorded",
            8,
            count($expenditureStatement->fetchAll())
        );

    } finally {

        $pdo->exec(
            "ROLLBACK TO SAVEPOINT assistance_limit_test"
        );

        $pdo->exec(
            "RELEASE SAVEPOINT assistance_limit_test"
        );
    }

    echo "\n=== Assistance Savepoint Verification ===\n\n";

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Savepoint rollback restores original balance",
        1,
        (int) $balanceStatement->fetchColumn()
    );

    $assistanceStatement->execute([
        "session_id" => $playingSessionId
    ]);

    $assistanceRecord = $assistanceStatement->fetch();

    runTest(
        "Savepoint rollback restores hint usage",
        1,
        (int) $assistanceRecord["hints_used"]
    );

    runTest(
        "Savepoint rollback restores preview usage",
        1,
        (int) $assistanceRecord["previews_used"]
    );

    runTest(
        "Original assistance flag remains true",
        true,
        (bool) $assistanceRecord["assistance_used"]
    );

    $expenditureStatement->execute([
        "session_id" => $playingSessionId
    ]);

    runTest(
        "Savepoint rollback removes temporary expenditures",
        2,
        count($expenditureStatement->fetchAll())
    );


    echo "\n=== Difficulty Assistance Tests ===\n\n";

    $expectedAllowances = [
        "easy" => [
            "hint" => 5,
            "preview" => 3
        ],
        "normal" => [
            "hint" => 3,
            "preview" => 2
        ],
        "hard" => [
            "hint" => 1,
            "preview" => 1
        ]
    ];

    foreach ($expectedAllowances as $difficulty => $limits) {

        $config = getDifficultyConfig($difficulty);

        runTest(
            ucfirst($difficulty) . " hint limit correct",
            $limits["hint"],
            $config["hintLimit"]
        );

        runTest(
            ucfirst($difficulty) . " preview limit correct",
            $limits["preview"],
            $config["previewLimit"]
        );

        $testSession = [
            "status" => "playing",
            "reset_count" => 0,
            "hint_limit" => $config["hintLimit"],
            "preview_limit" => $config["previewLimit"],
            "hints_used" => 0,
            "previews_used" => 0
        ];

        foreach (["hint", "preview"] as $powerUp) {

            $result = validateMagicAssistance(
                $testSession,
                20,
                $powerUp,
                0
            );

            runTest(
                "$difficulty $powerUp initially allowed",
                true,
                $result["allowed"]
            );

            runTest(
                "$difficulty $powerUp allowance correct",
                $limits[$powerUp],
                $result["remaining"]
            );
        }

        // Simulate exhausted assistance allowances

        $testSession["hints_used"] = $config["hintLimit"];

        $testSession["previews_used"] = $config["previewLimit"];

        foreach (["hint", "preview"] as $powerUp) {

            $result = validateMagicAssistance(
                $testSession,
                20,
                $powerUp,
                0
            );

            runTest(
                "$difficulty exhausted $powerUp rejected",
                false,
                $result["allowed"]
            );

            runTest(
                "$difficulty exhausted $powerUp error correct",
                "assistance_limit_reached",
                $result["error"]
            );
        }
    }

    echo "\n=== Assistance Reset Tests ===\n\n";

    $resetStatement = $pdo->prepare("
        UPDATE sw_game_sessions

        SET
            moves = 0,
            elapsed_time = 0,
            hints_used = 0,
            previews_used = 0,
            reset_count = reset_count + 1,
            started_at = CURRENT_TIMESTAMP

        WHERE session_id = :session_id
        AND user_id = :user_id
        AND status = 'playing'
    ");

    $resetStatement->execute([
        "session_id" => $playingSessionId,
        "user_id" => $testUserId
    ]);

    runTest(
        "Active puzzle reset successfully",
        1,
        $resetStatement->rowCount()
    );

    $assistanceStatement->execute([
        "session_id" => $playingSessionId
    ]);

    $assistanceRecord = $assistanceStatement->fetch();

    runTest(
        "Reset restores hint allowance",
        0,
        (int) $assistanceRecord["hints_used"]
    );

    runTest(
        "Reset restores preview allowance",
        0,
        (int) $assistanceRecord["previews_used"]
    );

    runTest(
        "Reset increments attempt count",
        1,
        (int) $assistanceRecord["reset_count"]
    );

    runTest(
        "Reset preserves assistance history",
        true,
        (bool) $assistanceRecord["assistance_used"]
    );

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Reset does not refund Magic Stars",
        1,
        (int) $balanceStatement->fetchColumn()
    );

    $expenditureStatement->execute([
        "session_id" => $playingSessionId
    ]);

    runTest(
        "Reset preserves previous expenditures",
        2,
        count($expenditureStatement->fetchAll())
    );

    $staleRequestId = "assist_stale_" . $playingSessionId;

    $stalePurchase = spendMagicStars(
        $pdo,
        $testUserId,
        $playingSessionId,
        "preview",
        0,
        $staleRequestId
    );

    runTest(
        "Previous attempt assistance rejected",
        false,
        $stalePurchase["success"]
    );

    runTest(
        "Previous attempt returns stale error",
        "stale_game_attempt",
        $stalePurchase["error"]
    );

    runTest(
        "Previous attempt creates no transaction",
        false,
        hasMagicRequest($pdo, $staleRequestId)
    );

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Stale request leaves balance unchanged",
        1,
        (int) $balanceStatement->fetchColumn()
    );

    echo "\n=== Atomic Spending Rollback Tests ===\n\n";

    $atomicRequestId = "assist_atomic_" . $playingSessionId;

    $pdo->exec("SAVEPOINT atomic_spending_test");

    try {

        $atomicPurchase = spendMagicStars(
            $pdo,
            $testUserId,
            $playingSessionId,
            "preview",
            1,
            $atomicRequestId
        );

        runTest(
            "Temporary assistance purchase succeeds",
            true,
            $atomicPurchase["success"]
        );

        runTest(
            "Temporary purchase deducts final star",
            0,
            $atomicPurchase["magicStars"]
        );

        runTest(
            "Temporary purchase creates ledger entry",
            true,
            hasMagicRequest($pdo, $atomicRequestId)
        );

    } finally {

        $pdo->exec(
            "ROLLBACK TO SAVEPOINT atomic_spending_test"
        );

        $pdo->exec(
            "RELEASE SAVEPOINT atomic_spending_test"
        );
    }

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Atomic rollback restores Magic Star balance",
        1,
        (int) $balanceStatement->fetchColumn()
    );

    $assistanceStatement->execute([
        "session_id" => $playingSessionId
    ]);

    $assistanceRecord = $assistanceStatement->fetch();

    runTest(
        "Atomic rollback restores preview usage",
        0,
        (int) $assistanceRecord["previews_used"]
    );

    runTest(
        "Atomic rollback removes transaction",
        false,
        hasMagicRequest($pdo, $atomicRequestId)
    );

    echo "\n=== New Attempt Assistance Tests ===\n\n";

    $newAttemptPurchase = spendMagicStars(
        $pdo,
        $testUserId,
        $playingSessionId,
        "preview",
        1,
        "assist_new_attempt_" . $playingSessionId
    );

    runTest(
        "Assistance allowed after reset",
        true,
        $newAttemptPurchase["success"]
    );

    runTest(
        "New attempt purchase deducts final star",
        0,
        $newAttemptPurchase["magicStars"]
    );

    runTest(
        "New attempt preview usage starts at one",
        1,
        $newAttemptPurchase["used"]
    );

    runTest(
        "New attempt has two previews remaining",
        2,
        $newAttemptPurchase["remaining"]
    );

    runTest(
        "Purchase references current attempt",
        1,
        $newAttemptPurchase["resetCount"]
    );

    runTest(
        "New attempt remains marked as assisted",
        true,
        $newAttemptPurchase["assistanceUsed"]
    );

    $expenditureStatement->execute([
        "session_id" => $playingSessionId
    ]);

    runTest(
        "Ledger preserves purchases across resets",
        3,
        count($expenditureStatement->fetchAll())
    );

    echo "\n=== Magic Hint Integration Tests ===\n\n";

    $pdo->exec("SAVEPOINT hint_integration_test");

    try {

        // Provide temporary funds for integration testing

        updateMagicStarBalance(
            $pdo,
            $testUserId,
            0,
            10
        );

        $integrationBoard = [
            1, 2, 3, 4,
            5, 6, 7, 8,
            9, 10, 11, 12,
            13, 14, 0, 15
        ];

        $integrationPath = [15];

        $integrationResetCount = 1;

            $validHintRequestId =
            "assist_integration_valid_" . $playingSessionId;

        $validHintPurchase = spendMagicStars(
            $pdo,
            $testUserId,
            $playingSessionId,
            "hint",
            $integrationResetCount,
            $validHintRequestId
        );

        $validHint = generateMagicHint(
            $integrationBoard,
            $integrationPath,
            [],
            4
        );

        runTest(
            "Valid hint purchase succeeds",
            true,
            $validHintPurchase["success"]
        );

        runTest(
            "Valid hint deducts two Magic Stars",
            8,
            $validHintPurchase["magicStars"]
        );

        runTest(
            "Valid hint increments usage",
            1,
            $validHintPurchase["used"]
        );

        runTest(
            "Valid hint recommends correct movement",
            [
                "tileIndex" => 15,
                "tileValue" => 15,
                "emptyIndex" => 14
            ],
            $validHint
        );

        runTest(
            "Valid hint transaction exists",
            true,
            hasMagicRequest(
                $pdo,
                $validHintRequestId
            )
        );

        runTest(
            "Valid hint movement is legal",
            true,
            $validHint !== null &&
            isLegalMove(
                $integrationBoard,
                $validHint["tileIndex"],
                4
            )
        );

            $invalidHintCases = [

            "Illegal movement history" => [0],

            "Already solved puzzle" => [15],

            "Movement after completion" => [15, 14]

        ];

        $caseIndex = 0;

        foreach ($invalidHintCases as $name => $history) {

            $caseIndex++;

            $requestId =
                "assist_integration_invalid_" .
                $playingSessionId . "_" . $caseIndex;

            $pdo->exec("SAVEPOINT invalid_hint_test");

            try {

                // Provisionally process the purchase

                $purchase = spendMagicStars(
                    $pdo,
                    $testUserId,
                    $playingSessionId,
                    "hint",
                    $integrationResetCount,
                    $requestId
                );

                runTest(
                    "$name provisional purchase succeeds",
                    true,
                    $purchase["success"]
                );

                runTest(
                    "$name provisionally deducts stars",
                    6,
                    $purchase["magicStars"]
                );

                // Attempt to generate a hint

                $hint = generateMagicHint(
                    $integrationBoard,
                    $integrationPath,
                    $history,
                    4
                );

                runTest(
                    "$name generates no hint",
                    null,
                    $hint
                );

            } finally {

                // Reproduce the API's rollback behavior

                $pdo->exec(
                    "ROLLBACK TO SAVEPOINT invalid_hint_test"
                );

                $pdo->exec(
                    "RELEASE SAVEPOINT invalid_hint_test"
                );
            }

            // Verify that the player's balance is restored

            $balanceStatement->execute([
                "user_id" => $testUserId
            ]);

            runTest(
                "$name restores Magic Star balance",
                8,
                (int) $balanceStatement->fetchColumn()
            );

            // Verify that assistance usage is restored

            $assistanceStatement->execute([
                "session_id" => $playingSessionId
            ]);

            $assistanceRecord =
                $assistanceStatement->fetch();

            runTest(
                "$name restores hint usage",
                1,
                (int) $assistanceRecord["hints_used"]
            );

            runTest(
                "$name preserves preview usage",
                1,
                (int) $assistanceRecord["previews_used"]
            );

            // Verify that the failed transaction is removed

            runTest(
                "$name removes provisional transaction",
                false,
                hasMagicRequest($pdo, $requestId)
            );
        }

            $balanceStatement->execute([
            "user_id" => $testUserId
        ]);

        runTest(
            "Only successful hint affects final balance",
            8,
            (int) $balanceStatement->fetchColumn()
        );

        $expenditureStatement->execute([
            "session_id" => $playingSessionId
        ]);

        runTest(
            "Only successful hint adds ledger entry",
            4,
            count($expenditureStatement->fetchAll())
        );

        runTest(
            "Successful hint transaction remains recorded",
            true,
            hasMagicRequest(
                $pdo,
                $validHintRequestId
            )
        );

    } finally {

        $pdo->exec(
            "ROLLBACK TO SAVEPOINT hint_integration_test"
        );

        $pdo->exec(
            "RELEASE SAVEPOINT hint_integration_test"
        );
    }

    $balanceStatement->execute([
        "user_id" => $testUserId
    ]);

    runTest(
        "Integration cleanup restores original balance",
        0,
        (int) $balanceStatement->fetchColumn()
    );

    $assistanceStatement->execute([
        "session_id" => $playingSessionId
    ]);

    $assistanceRecord = $assistanceStatement->fetch();

    runTest(
        "Integration cleanup restores hint usage",
        0,
        (int) $assistanceRecord["hints_used"]
    );

    runTest(
        "Integration cleanup preserves preview usage",
        1,
        (int) $assistanceRecord["previews_used"]
    );

    $expenditureStatement->execute([
        "session_id" => $playingSessionId
    ]);

    runTest(
        "Integration cleanup restores original ledger",
        3,
        count($expenditureStatement->fetchAll())
    );

    runTest(
        "Integration cleanup removes test hint transaction",
        false,
        hasMagicRequest(
            $pdo,
            $validHintRequestId
        )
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