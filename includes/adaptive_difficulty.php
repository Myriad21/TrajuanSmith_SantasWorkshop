<?php

require_once __DIR__ . "/puzzle_validation.php";

function getPerformanceThresholds(
    int $boardSize,
    string $difficulty
): ?array {

    $baseThresholds = [
        3 => [
            "timeThreshold" => 60,
            "moveThreshold" => 30,
            "weakTimeThreshold" => 180,
            "weakMoveThreshold" => 90
        ],
        4 => [
            "timeThreshold" => 120,
            "moveThreshold" => 50,
            "weakTimeThreshold" => 300,
            "weakMoveThreshold" => 150
        ],
        6 => [
            "timeThreshold" => 240,
            "moveThreshold" => 120,
            "weakTimeThreshold" => 600,
            "weakMoveThreshold" => 360
        ],
        8 => [
            "timeThreshold" => 480,
            "moveThreshold" => 240,
            "weakTimeThreshold" => 1200,
            "weakMoveThreshold" => 720
        ],
        10 => [
            "timeThreshold" => 720,
            "moveThreshold" => 400,
            "weakTimeThreshold" => 1800,
            "weakMoveThreshold" => 1200
        ]
    ];

    $difficultyMultipliers = [
        "easy" => 1.0,
        "normal" => 1.5,
        "hard" => 2.0
    ];

    // Validate board size and difficulty
    if (
        !isValidBoardSize($boardSize) ||
        !isValidDifficulty($difficulty)
    ) {
        return null;
    }

    $thresholds = $baseThresholds[$boardSize];

    $multiplier = $difficultyMultipliers[$difficulty];

    // Scale each threshold based on difficulty
    foreach ($thresholds as $key => $value) {

        $thresholds[$key] = (int) ceil(
            $value * $multiplier
        );
    }

    return $thresholds;
}

function classifyPerformance(
    int $boardSize,
    string $difficulty,
    int $moves,
    int $elapsedTime
): ?string {

    // Validate performance measurements
    if ($moves < 1 || $elapsedTime < 0) {
        return null;
    }

    $thresholds = getPerformanceThresholds(
        $boardSize,
        $difficulty
    );

    if ($thresholds === null) {
        return null;
    }

    // Strong performance
    if (
        $elapsedTime <= $thresholds["timeThreshold"] &&
        $moves <= $thresholds["moveThreshold"]
    ) {
        return "strong";
    }

    // Weak performance
    if (
        $elapsedTime > $thresholds["weakTimeThreshold"] ||
        $moves > $thresholds["weakMoveThreshold"]
    ) {
        return "weak";
    }

    // Average performance
    return "average";
}

function isEligibleForAdaptation(
    string $status,
    string $difficultyMode,
    string $playedDifficulty,
    string $adaptiveDifficulty,
    bool $assistanceUsed,
    int $resetCount
): bool {

    // Only completed sessions qualify
    if ($status !== "completed") {
        return false;
    }

    // Only adaptive mode qualifies
    if ($difficultyMode !== "adaptive") {
        return false;
    }

    // Validate difficulty values
    if (
        !isValidDifficulty($playedDifficulty) ||
        !isValidDifficulty($adaptiveDifficulty)
    ) {
        return false;
    }

    // The played difficulty must match the recommendation
    if ($playedDifficulty !== $adaptiveDifficulty) {
        return false;
    }

    // Assisted runs do not qualify
    if ($assistanceUsed) {
        return false;
    }

    // Reset runs do not qualify
    if ($resetCount !== 0) {
        return false;
    }

    return true;
}

function updatePerformanceStreaks(
    string $performanceRating,
    int $strongStreak,
    int $weakStreak,
    bool $eligible
): array {

    // Validate performance rating
    if (
        !in_array(
            $performanceRating,
            ["strong", "average", "weak"],
            true
        )
    ) {
        throw new InvalidArgumentException(
            "Invalid performance rating."
        );
    }

    // Validate existing streaks
    if (
        $strongStreak < 0 ||
        $weakStreak < 0 ||
        ($strongStreak > 0 && $weakStreak > 0)
    ) {
        throw new InvalidArgumentException(
            "Invalid performance streaks."
        );
    }

    // Ineligible sessions do not affect streaks
    if ($eligible) {

        if ($performanceRating === "strong") {

            $strongStreak++;
            $weakStreak = 0;

        } elseif ($performanceRating === "weak") {

            $weakStreak++;
            $strongStreak = 0;

        } else {

            $strongStreak = 0;
            $weakStreak = 0;
        }
    }

    return [
        "strongStreak" => $strongStreak,
        "weakStreak" => $weakStreak
    ];
}

function calculateNextDifficulty(
    string $currentDifficulty,
    int $strongStreak,
    int $weakStreak
): array {

    $difficultyLevels = [
        "easy",
        "normal",
        "hard"
    ];

    // Find the current difficulty position
    $currentIndex = array_search(
        $currentDifficulty,
        $difficultyLevels,
        true
    );

    if ($currentIndex === false) {
        throw new InvalidArgumentException(
            "Invalid current difficulty."
        );
    }

    // Validate performance streaks
    if (
        $strongStreak < 0 ||
        $weakStreak < 0 ||
        ($strongStreak > 0 && $weakStreak > 0)
    ) {
        throw new InvalidArgumentException(
            "Invalid performance streaks."
        );
    }

    $nextIndex = $currentIndex;

    // Increase difficulty
    if ($strongStreak >= 3) {

        $nextIndex = min(
            $currentIndex + 1,
            count($difficultyLevels) - 1
        );

        $strongStreak = 0;
        $weakStreak = 0;

    // Decrease difficulty
    } elseif ($weakStreak >= 3) {

        $nextIndex = max(
            $currentIndex - 1,
            0
        );

        $strongStreak = 0;
        $weakStreak = 0;
    }

    return [
        "previousDifficulty" => $currentDifficulty,
        "recommendedDifficulty" => $difficultyLevels[$nextIndex],
        "difficultyChanged" => $nextIndex !== $currentIndex,
        "strongStreak" => $strongStreak,
        "weakStreak" => $weakStreak
    ];
}