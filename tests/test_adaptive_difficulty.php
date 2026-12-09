<?php

// Prevent execution through the browser
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("CLI access only.");
}

require_once __DIR__ . "/../includes/adaptive_difficulty.php";

$passed = 0;
$failed = 0;

function runTest($name, $expected, $actual): void {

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

        echo "\n\n";

        $failed++;
    }
}

function runExceptionTest(
    string $name,
    callable $callback
): void {

    $exceptionThrown = false;

    try {

        $callback();

    } catch (InvalidArgumentException $error) {

        $exceptionThrown = true;
    }

    runTest($name, true, $exceptionThrown);
}

echo "\n=== Performance Threshold Tests ===\n";

runTest(
    "4x4 Easy thresholds",
    [
        "timeThreshold" => 120,
        "moveThreshold" => 50,
        "weakTimeThreshold" => 300,
        "weakMoveThreshold" => 150
    ],
    getPerformanceThresholds(4, "easy")
);

runTest(
    "4x4 Normal thresholds",
    [
        "timeThreshold" => 180,
        "moveThreshold" => 75,
        "weakTimeThreshold" => 450,
        "weakMoveThreshold" => 225
    ],
    getPerformanceThresholds(4, "normal")
);

runTest(
    "4x4 Hard thresholds",
    [
        "timeThreshold" => 240,
        "moveThreshold" => 100,
        "weakTimeThreshold" => 600,
        "weakMoveThreshold" => 300
    ],
    getPerformanceThresholds(4, "hard")
);

runTest(
    "3x3 Easy thresholds",
    [
        "timeThreshold" => 60,
        "moveThreshold" => 30,
        "weakTimeThreshold" => 180,
        "weakMoveThreshold" => 90
    ],
    getPerformanceThresholds(3, "easy")
);

runTest(
    "10x10 Hard thresholds",
    [
        "timeThreshold" => 1440,
        "moveThreshold" => 800,
        "weakTimeThreshold" => 3600,
        "weakMoveThreshold" => 2400
    ],
    getPerformanceThresholds(10, "hard")
);

runTest(
    "Unsupported board size",
    null,
    getPerformanceThresholds(5, "easy")
);

runTest(
    "Unsupported difficulty",
    null,
    getPerformanceThresholds(4, "expert")
);

echo "\n=== Threshold Configuration Tests ===\n";

$boardSizes = [3, 4, 6, 8, 10];

$difficulties = ["easy", "normal", "hard"];

foreach ($boardSizes as $size) {

    foreach ($difficulties as $difficulty) {

        $thresholds = getPerformanceThresholds(
            $size,
            $difficulty
        );

        $valid = (
            $thresholds !== null &&
            $thresholds["timeThreshold"] > 0 &&
            $thresholds["moveThreshold"] > 0 &&
            $thresholds["weakTimeThreshold"] >
                $thresholds["timeThreshold"] &&
            $thresholds["weakMoveThreshold"] >
                $thresholds["moveThreshold"]
        );

        runTest(
            "{$size}x{$size} {$difficulty} valid thresholds",
            true,
            $valid
        );
    }
}

echo "\n=== Performance Classification Tests ===\n";

// Strong performance
runTest(
    "Strong 4x4 Easy performance",
    "strong",
    classifyPerformance(4, "easy", 40, 90)
);

runTest(
    "Exact strong threshold boundary",
    "strong",
    classifyPerformance(4, "easy", 50, 120)
);

// Average performance
runTest(
    "One second above strong threshold",
    "average",
    classifyPerformance(4, "easy", 50, 121)
);

runTest(
    "One move above strong threshold",
    "average",
    classifyPerformance(4, "easy", 51, 120)
);

runTest(
    "Average performance",
    "average",
    classifyPerformance(4, "easy", 90, 200)
);

runTest(
    "Exact weak threshold boundary",
    "average",
    classifyPerformance(4, "easy", 150, 300)
);

// Weak performance
runTest(
    "One second above weak threshold",
    "weak",
    classifyPerformance(4, "easy", 40, 301)
);

runTest(
    "One move above weak threshold",
    "weak",
    classifyPerformance(4, "easy", 151, 90)
);

runTest(
    "Both weak thresholds exceeded",
    "weak",
    classifyPerformance(4, "easy", 200, 400)
);

// Difficulty-specific classification
runTest(
    "Normal difficulty strong performance",
    "strong",
    classifyPerformance(4, "normal", 75, 180)
);

runTest(
    "Hard difficulty strong performance",
    "strong",
    classifyPerformance(4, "hard", 100, 240)
);

runTest(
    "Same performance classified as weak on Easy",
    "weak",
    classifyPerformance(4, "easy", 200, 400)
);

runTest(
    "Same performance classified as average on Hard",
    "average",
    classifyPerformance(4, "hard", 200, 400)
);

// Board size classification
runTest(
    "3x3 Easy strong performance",
    "strong",
    classifyPerformance(3, "easy", 30, 60)
);

runTest(
    "6x6 Easy strong performance",
    "strong",
    classifyPerformance(6, "easy", 120, 240)
);

runTest(
    "8x8 Easy strong performance",
    "strong",
    classifyPerformance(8, "easy", 240, 480)
);

runTest(
    "10x10 Easy strong performance",
    "strong",
    classifyPerformance(10, "easy", 400, 720)
);


// Invalid performance measurements
runTest(
    "Negative move count",
    null,
    classifyPerformance(4, "easy", -1, 90)
);

runTest(
    "Zero move count",
    null,
    classifyPerformance(4, "easy", 0, 90)
);

runTest(
    "Negative elapsed time",
    null,
    classifyPerformance(4, "easy", 40, -1)
);

runTest(
    "Unsupported board size classification",
    null,
    classifyPerformance(5, "easy", 40, 90)
);

runTest(
    "Unsupported difficulty classification",
    null,
    classifyPerformance(4, "expert", 40, 90)
);

runTest(
    "Zero elapsed time is permitted",
    "strong",
    classifyPerformance(4, "easy", 1, 0)
);

echo "\n=== Adaptation Eligibility Tests ===\n";

// Valid adaptive completions
runTest(
    "Eligible Easy completion",
    true,
    isEligibleForAdaptation(
        "completed", "adaptive", "easy", "easy", false, 0
    )
);

runTest(
    "Eligible Normal completion",
    true,
    isEligibleForAdaptation(
        "completed", "adaptive", "normal", "normal", false, 0
    )
);

runTest(
    "Eligible Hard completion",
    true,
    isEligibleForAdaptation(
        "completed", "adaptive", "hard", "hard", false, 0
    )
);

// Invalid session statuses
runTest(
    "Abandoned session excluded",
    false,
    isEligibleForAdaptation(
        "abandoned", "adaptive", "easy", "easy", false, 0
    )
);

runTest(
    "Incomplete session excluded",
    false,
    isEligibleForAdaptation(
        "playing", "adaptive", "easy", "easy", false, 0
    )
);

// Manual difficulty
runTest(
    "Manual difficulty excluded",
    false,
    isEligibleForAdaptation(
        "completed", "manual", "easy", "easy", false, 0
    )
);

// Assistance and reset restrictions
runTest(
    "Assisted completion excluded",
    false,
    isEligibleForAdaptation(
        "completed", "adaptive", "easy", "easy", true, 0
    )
);

runTest(
    "Reset completion excluded",
    false,
    isEligibleForAdaptation(
        "completed", "adaptive", "easy", "easy", false, 1
    )
);

runTest(
    "Multiple resets excluded",
    false,
    isEligibleForAdaptation(
        "completed", "adaptive", "easy", "easy", false, 3
    )
);

// Outdated difficulty
runTest(
    "Outdated lower difficulty excluded",
    false,
    isEligibleForAdaptation(
        "completed", "adaptive", "easy", "normal", false, 0
    )
);

runTest(
    "Outdated higher difficulty excluded",
    false,
    isEligibleForAdaptation(
        "completed", "adaptive", "hard", "normal", false, 0
    )
);

// Invalid eligibility parameters
runTest(
    "Invalid session status",
    false,
    isEligibleForAdaptation(
        "unknown", "adaptive", "easy", "easy", false, 0
    )
);

runTest(
    "Invalid difficulty mode",
    false,
    isEligibleForAdaptation(
        "completed", "unknown", "easy", "easy", false, 0
    )
);

runTest(
    "Invalid played difficulty",
    false,
    isEligibleForAdaptation(
        "completed", "adaptive", "expert", "easy", false, 0
    )
);

runTest(
    "Invalid recommended difficulty",
    false,
    isEligibleForAdaptation(
        "completed", "adaptive", "easy", "expert", false, 0
    )
);

runTest(
    "Matching invalid difficulties",
    false,
    isEligibleForAdaptation(
        "completed", "adaptive", "expert", "expert", false, 0
    )
);

runTest(
    "Negative reset count",
    false,
    isEligibleForAdaptation(
        "completed", "adaptive", "easy", "easy", false, -1
    )
);

echo "\n=== Performance Streak Tests ===\n";

// Strong performance streaks
runTest(
    "First strong performance",
    ["strongStreak" => 1, "weakStreak" => 0],
    updatePerformanceStreaks("strong", 0, 0, true)
);

runTest(
    "Second consecutive strong performance",
    ["strongStreak" => 2, "weakStreak" => 0],
    updatePerformanceStreaks("strong", 1, 0, true)
);

runTest(
    "Third consecutive strong performance",
    ["strongStreak" => 3, "weakStreak" => 0],
    updatePerformanceStreaks("strong", 2, 0, true)
);

// Weak performance streaks
runTest(
    "First weak performance",
    ["strongStreak" => 0, "weakStreak" => 1],
    updatePerformanceStreaks("weak", 0, 0, true)
);

runTest(
    "Second consecutive weak performance",
    ["strongStreak" => 0, "weakStreak" => 2],
    updatePerformanceStreaks("weak", 0, 1, true)
);

runTest(
    "Third consecutive weak performance",
    ["strongStreak" => 0, "weakStreak" => 3],
    updatePerformanceStreaks("weak", 0, 2, true)
);

// Interrupted streaks
runTest(
    "Strong performance interrupts weak streak",
    ["strongStreak" => 1, "weakStreak" => 0],
    updatePerformanceStreaks("strong", 0, 2, true)
);

runTest(
    "Weak performance interrupts strong streak",
    ["strongStreak" => 0, "weakStreak" => 1],
    updatePerformanceStreaks("weak", 2, 0, true)
);

runTest(
    "Average performance clears strong streak",
    ["strongStreak" => 0, "weakStreak" => 0],
    updatePerformanceStreaks("average", 2, 0, true)
);

runTest(
    "Average performance clears weak streak",
    ["strongStreak" => 0, "weakStreak" => 0],
    updatePerformanceStreaks("average", 0, 2, true)
);

runTest(
    "Average performance maintains empty streaks",
    ["strongStreak" => 0, "weakStreak" => 0],
    updatePerformanceStreaks("average", 0, 0, true)
);

// Ineligible sessions preserve existing streaks
runTest(
    "Ineligible strong run preserves strong streak",
    ["strongStreak" => 2, "weakStreak" => 0],
    updatePerformanceStreaks("strong", 2, 0, false)
);

runTest(
    "Ineligible weak run preserves strong streak",
    ["strongStreak" => 2, "weakStreak" => 0],
    updatePerformanceStreaks("weak", 2, 0, false)
);

runTest(
    "Ineligible average run preserves strong streak",
    ["strongStreak" => 2, "weakStreak" => 0],
    updatePerformanceStreaks("average", 2, 0, false)
);

runTest(
    "Ineligible strong run preserves weak streak",
    ["strongStreak" => 0, "weakStreak" => 2],
    updatePerformanceStreaks("strong", 0, 2, false)
);

runTest(
    "Ineligible weak run preserves weak streak",
    ["strongStreak" => 0, "weakStreak" => 2],
    updatePerformanceStreaks("weak", 0, 2, false)
);

runTest(
    "Ineligible average run preserves weak streak",
    ["strongStreak" => 0, "weakStreak" => 2],
    updatePerformanceStreaks("average", 0, 2, false)
);

runTest(
    "Ineligible run maintains empty streaks",
    ["strongStreak" => 0, "weakStreak" => 0],
    updatePerformanceStreaks("strong", 0, 0, false)
);

// Invalid streak parameters
runExceptionTest(
    "Invalid performance rating rejected",
    function () {
        updatePerformanceStreaks("unknown", 0, 0, true);
    }
);

runExceptionTest(
    "Negative strong streak rejected",
    function () {
        updatePerformanceStreaks("strong", -1, 0, true);
    }
);

runExceptionTest(
    "Negative weak streak rejected",
    function () {
        updatePerformanceStreaks("weak", 0, -1, true);
    }
);

runExceptionTest(
    "Simultaneous strong and weak streaks rejected",
    function () {
        updatePerformanceStreaks("strong", 2, 2, true);
    }
);

echo "\n=== Difficulty Progression Tests ===\n";

// Difficulty increases
runTest(
    "Easy increases to Normal",
    [
        "previousDifficulty" => "easy",
        "recommendedDifficulty" => "normal",
        "difficultyChanged" => true,
        "strongStreak" => 0,
        "weakStreak" => 0
    ],
    calculateNextDifficulty("easy", 3, 0)
);

runTest(
    "Normal increases to Hard",
    [
        "previousDifficulty" => "normal",
        "recommendedDifficulty" => "hard",
        "difficultyChanged" => true,
        "strongStreak" => 0,
        "weakStreak" => 0
    ],
    calculateNextDifficulty("normal", 3, 0)
);

// Difficulty decreases
runTest(
    "Hard decreases to Normal",
    [
        "previousDifficulty" => "hard",
        "recommendedDifficulty" => "normal",
        "difficultyChanged" => true,
        "strongStreak" => 0,
        "weakStreak" => 0
    ],
    calculateNextDifficulty("hard", 0, 3)
);

runTest(
    "Normal decreases to Easy",
    [
        "previousDifficulty" => "normal",
        "recommendedDifficulty" => "easy",
        "difficultyChanged" => true,
        "strongStreak" => 0,
        "weakStreak" => 0
    ],
    calculateNextDifficulty("normal", 0, 3)
);

// Difficulty boundaries
runTest(
    "Hard cannot increase further",
    [
        "previousDifficulty" => "hard",
        "recommendedDifficulty" => "hard",
        "difficultyChanged" => false,
        "strongStreak" => 0,
        "weakStreak" => 0
    ],
    calculateNextDifficulty("hard", 3, 0)
);

runTest(
    "Easy cannot decrease further",
    [
        "previousDifficulty" => "easy",
        "recommendedDifficulty" => "easy",
        "difficultyChanged" => false,
        "strongStreak" => 0,
        "weakStreak" => 0
    ],
    calculateNextDifficulty("easy", 0, 3)
);

// Streaks below the transition threshold
foreach (["easy", "normal", "hard"] as $difficulty) {

    $streakCases = [
        [0, 0],
        [1, 0],
        [2, 0],
        [0, 1],
        [0, 2]
    ];

    foreach ($streakCases as $streak) {

        $strongStreak = $streak[0];
        $weakStreak = $streak[1];

        runTest(
            "$difficulty unchanged with streaks "
                . "$strongStreak/$weakStreak",
            [
                "previousDifficulty" => $difficulty,
                "recommendedDifficulty" => $difficulty,
                "difficultyChanged" => false,
                "strongStreak" => $strongStreak,
                "weakStreak" => $weakStreak
            ],
            calculateNextDifficulty(
                $difficulty,
                $strongStreak,
                $weakStreak
            )
        );
    }
}

// Invalid difficulty progression parameters
runExceptionTest(
    "Invalid current difficulty rejected",
    function () {
        calculateNextDifficulty("expert", 3, 0);
    }
);

runExceptionTest(
    "Negative strong streak rejected",
    function () {
        calculateNextDifficulty("easy", -1, 0);
    }
);

runExceptionTest(
    "Negative weak streak rejected",
    function () {
        calculateNextDifficulty("normal", 0, -1);
    }
);

runExceptionTest(
    "Conflicting streaks rejected",
    function () {
        calculateNextDifficulty("normal", 3, 3);
    }
);

echo "\n=== Architecture Anchor Tests ===\n";

$currentDifficulty = "easy";
$strongStreak = 0;
$weakStreak = 0;

$testRuns = [
    [
        "status" => "completed",
        "moves" => 40,
        "elapsedTime" => 90,
        "expectedDifficulty" => "easy",
        "expectedStrongStreak" => 1
    ],
    [
        "status" => "completed",
        "moves" => 38,
        "elapsedTime" => 85,
        "expectedDifficulty" => "easy",
        "expectedStrongStreak" => 2
    ],
    [
        "status" => "completed",
        "moves" => 35,
        "elapsedTime" => 80,
        "expectedDifficulty" => "normal",
        "expectedStrongStreak" => 0
    ],
    [
        "status" => "abandoned",
        "moves" => 90,
        "elapsedTime" => 200,
        "expectedDifficulty" => "normal",
        "expectedStrongStreak" => 0
    ]
];

foreach ($testRuns as $index => $run) {

    $runNumber = $index + 1;

    $eligible = isEligibleForAdaptation(
        $run["status"],
        "adaptive",
        $currentDifficulty,
        $currentDifficulty,
        false,
        0
    );

    runTest(
        "Run $runNumber eligibility",
        $run["status"] === "completed",
        $eligible
    );

    if ($eligible) {

        $rating = classifyPerformance(
            4,
            $currentDifficulty,
            $run["moves"],
            $run["elapsedTime"]
        );

        runTest(
            "Run $runNumber performance rating",
            "strong",
            $rating
        );

        $streaks = updatePerformanceStreaks(
            $rating,
            $strongStreak,
            $weakStreak,
            true
        );

        $recommendation = calculateNextDifficulty(
            $currentDifficulty,
            $streaks["strongStreak"],
            $streaks["weakStreak"]
        );

        $currentDifficulty =
            $recommendation["recommendedDifficulty"];

        $strongStreak =
            $recommendation["strongStreak"];

        $weakStreak =
            $recommendation["weakStreak"];
    }

    runTest(
        "Run $runNumber recommended difficulty",
        $run["expectedDifficulty"],
        $currentDifficulty
    );

    runTest(
        "Run $runNumber strong streak",
        $run["expectedStrongStreak"],
        $strongStreak
    );

    runTest(
        "Run $runNumber weak streak",
        0,
        $weakStreak
    );
}

echo "\n=== Test Summary ===\n";

echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total: " . ($passed + $failed) . "\n";

exit($failed > 0 ? 1 : 0);