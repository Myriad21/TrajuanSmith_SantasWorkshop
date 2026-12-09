<?php

require_once __DIR__ . "/adaptive_difficulty.php";

function getLatestSkillHistory(
    PDO $pdo,
    int $userId
): ?array {

    $statement = $pdo->prepare("
        SELECT
            sh.history_id,
            sh.session_id,
            sh.performance_rating,
            sh.previous_difficulty,
            sh.recommended_difficulty,
            sh.strong_streak,
            sh.weak_streak,
            sh.evaluated_at

        FROM sw_skill_history sh

        INNER JOIN sw_game_sessions gs
            ON sh.session_id = gs.session_id

        WHERE gs.user_id = :user_id
            AND gs.status = 'completed'

        ORDER BY sh.history_id DESC

        LIMIT 1
    ");

    $statement->execute([
        "user_id" => $userId
    ]);

    $history = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$history) {
        return null;
    }

    return [
        "historyId" => (int) $history["history_id"],
        "sessionId" => (int) $history["session_id"],
        "performanceRating" => $history["performance_rating"],
        "previousDifficulty" => $history["previous_difficulty"],
        "recommendedDifficulty" => $history["recommended_difficulty"],
        "strongStreak" => (int) $history["strong_streak"],
        "weakStreak" => (int) $history["weak_streak"],
        "evaluatedAt" => $history["evaluated_at"]
    ];
}

function getPlayerAdaptationState(
    PDO $pdo,
    int $userId,
    string $adaptiveDifficulty
): array {

    // Validate the current difficulty
    if (!isValidDifficulty($adaptiveDifficulty)) {
        throw new InvalidArgumentException(
            "Invalid player adaptive difficulty."
        );
    }

    // Retrieve the latest recorded evaluation
    $history = getLatestSkillHistory($pdo, $userId);

    // Initialize streaks for a new player
    if ($history === null) {

        return [
            "adaptiveDifficulty" => $adaptiveDifficulty,
            "strongStreak" => 0,
            "weakStreak" => 0
        ];
    }

    // Verify consistency between profile and history
    if (
        $history["recommendedDifficulty"] !==
        $adaptiveDifficulty
    ) {
        throw new RuntimeException(
            "Player difficulty and skill history are inconsistent."
        );
    }

    // Restore the player's existing adaptation state
    return [
        "adaptiveDifficulty" => $adaptiveDifficulty,
        "strongStreak" => $history["strongStreak"],
        "weakStreak" => $history["weakStreak"]
    ];
}

function saveSkillHistory(
    PDO $pdo,
    int $sessionId,
    string $performanceRating,
    array $recommendation,
    array $thresholds
): int {

    $statement = $pdo->prepare("
        INSERT INTO sw_skill_history (
            session_id,
            performance_rating,
            previous_difficulty,
            recommended_difficulty,
            strong_streak,
            weak_streak,
            time_threshold,
            move_threshold,
            weak_time_threshold,
            weak_move_threshold
        ) VALUES (
            :session_id,
            :performance_rating,
            :previous_difficulty,
            :recommended_difficulty,
            :strong_streak,
            :weak_streak,
            :time_threshold,
            :move_threshold,
            :weak_time_threshold,
            :weak_move_threshold
        )
    ");

    $statement->execute([
        "session_id" => $sessionId,
        "performance_rating" => $performanceRating,

        "previous_difficulty" =>
            $recommendation["previousDifficulty"],

        "recommended_difficulty" =>
            $recommendation["recommendedDifficulty"],

        "strong_streak" =>
            $recommendation["strongStreak"],

        "weak_streak" =>
            $recommendation["weakStreak"],

        "time_threshold" =>
            $thresholds["timeThreshold"],

        "move_threshold" =>
            $thresholds["moveThreshold"],

        "weak_time_threshold" =>
            $thresholds["weakTimeThreshold"],

        "weak_move_threshold" =>
            $thresholds["weakMoveThreshold"]
    ]);

    return (int) $pdo->lastInsertId();
}

function updatePlayerAdaptiveDifficulty(
    PDO $pdo,
    int $userId,
    string $previousDifficulty,
    string $recommendedDifficulty
): bool {

    // Validate both difficulty values
    if (
        !isValidDifficulty($previousDifficulty) ||
        !isValidDifficulty($recommendedDifficulty)
    ) {
        throw new InvalidArgumentException(
            "Invalid adaptive difficulty."
        );
    }

    // No update required if difficulty remains unchanged
    if ($previousDifficulty === $recommendedDifficulty) {
        return false;
    }

    // Update the player's recommended difficulty
    $statement = $pdo->prepare("
        UPDATE sw_player_profiles

        SET adaptive_difficulty = :recommended_difficulty

        WHERE user_id = :user_id
            AND adaptive_difficulty = :previous_difficulty
    ");

    $statement->execute([
        "recommended_difficulty" => $recommendedDifficulty,
        "user_id" => $userId,
        "previous_difficulty" => $previousDifficulty
    ]);

    // Verify that exactly one profile was updated
    if ($statement->rowCount() !== 1) {
        throw new RuntimeException(
            "Unable to update player adaptive difficulty."
        );
    }

    return true;
}

function processAdaptiveDifficulty(
    PDO $pdo,
    int $userId,
    string $adaptiveDifficulty,
    array $completionResult
): array {

    // Ensure processing occurs within a transaction
    if (!$pdo->inTransaction()) {
        throw new RuntimeException(
            "Adaptive difficulty requires an active transaction."
        );
    }

    // Retrieve the player's existing adaptation state
    $state = getPlayerAdaptationState(
        $pdo,
        $userId,
        $adaptiveDifficulty
    );

    // Determine whether this completion qualifies
    $eligible = isEligibleForAdaptation(
        $completionResult["status"],
        $completionResult["difficultyMode"],
        $completionResult["difficulty"],
        $adaptiveDifficulty,
        $completionResult["assistanceUsed"],
        $completionResult["resetCount"]
    );

    // Preserve existing state for ineligible sessions
    if (!$eligible) {

        return [
            "eligible" => false,
            "historyId" => null,
            "performanceRating" => null,
            "previousDifficulty" => $adaptiveDifficulty,
            "recommendedDifficulty" => $adaptiveDifficulty,
            "difficultyChanged" => false,
            "strongStreak" => $state["strongStreak"],
            "weakStreak" => $state["weakStreak"]
        ];
    }

        // Retrieve the applicable performance thresholds
    $thresholds = getPerformanceThresholds(
        $completionResult["boardSize"],
        $completionResult["difficulty"]
    );

    // Classify the completed performance
    $performanceRating = classifyPerformance(
        $completionResult["boardSize"],
        $completionResult["difficulty"],
        $completionResult["moves"],
        $completionResult["elapsedTime"]
    );

    // Reject invalid performance calculations
    if (
        $thresholds === null ||
        $performanceRating === null
    ) {
        throw new RuntimeException(
            "Unable to evaluate player performance."
        );
    }

    // Calculate updated performance streaks
    $streaks = updatePerformanceStreaks(
        $performanceRating,
        $state["strongStreak"],
        $state["weakStreak"],
        true
    );

    // Calculate the next recommended difficulty
    $recommendation = calculateNextDifficulty(
        $adaptiveDifficulty,
        $streaks["strongStreak"],
        $streaks["weakStreak"]
    );

        // Save the performance evaluation
    $historyId = saveSkillHistory(
        $pdo,
        $completionResult["sessionId"],
        $performanceRating,
        $recommendation,
        $thresholds
    );

    // Update the player's recommended difficulty
    updatePlayerAdaptiveDifficulty(
        $pdo,
        $userId,
        $recommendation["previousDifficulty"],
        $recommendation["recommendedDifficulty"]
    );

    // Return the complete adaptation result
    return [
        "eligible" => true,
        "historyId" => $historyId,
        "performanceRating" => $performanceRating,

        "previousDifficulty" =>
            $recommendation["previousDifficulty"],

        "recommendedDifficulty" =>
            $recommendation["recommendedDifficulty"],

        "difficultyChanged" =>
            $recommendation["difficultyChanged"],

        "strongStreak" =>
            $recommendation["strongStreak"],

        "weakStreak" =>
            $recommendation["weakStreak"]
    ];
}