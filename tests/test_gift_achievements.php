<?php

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("CLI execution only.");
}

require_once __DIR__ . "/../includes/gift_repository.php";

$passed = 0;
$failed = 0;

function runTest(string $name, array $expected, array $actual): void
{
    global $passed, $failed;

    if ($expected === $actual) {
        echo "[PASS] " . $name . "\n";
        $passed++;
    } else {
        echo "[FAIL] " . $name . "\n";
        echo "Expected: " . implode(", ", $expected) . "\n";
        echo "Actual: " . implode(", ", $actual) . "\n";
        $failed++;
    }
}

echo "\n=== Gift Achievement Eligibility Tests ===\n\n";

runTest(
    "First puzzle awards Candy",
    ["candy"],
    evaluateGiftAchievements([
        "completedCount" => 1,
        "completedModes" => ["village"],
        "completedStoryChapters" => 0,
        "difficulty" => "easy",
        "boardSize" => 3,
        "assistanceUsed" => true
    ])
);

runTest(
    "All three modes awards Christmas Tree",
    ["candy", "christmas-tree"],
    evaluateGiftAchievements([
        "completedCount" => 3,
        "completedModes" => ["village", "workshop", "forest"],
        "completedStoryChapters" => 0,
        "difficulty" => "easy",
        "boardSize" => 4,
        "assistanceUsed" => false
    ])
);

runTest(
    "Ten completed puzzles awards Reindeer",
    ["candy", "reindeer"],
    evaluateGiftAchievements([
        "completedCount" => 10,
        "completedModes" => ["village"],
        "completedStoryChapters" => 0,
        "difficulty" => "easy",
        "boardSize" => 4,
        "assistanceUsed" => false
    ])
);

runTest(
    "Three story chapters awards Sleigh",
    ["candy", "sleigh"],
    evaluateGiftAchievements([
        "completedCount" => 1,
        "completedModes" => ["forest"],
        "completedStoryChapters" => 3,
        "difficulty" => "easy",
        "boardSize" => 4,
        "assistanceUsed" => true
    ])
);

runTest(
    "Hard 6x6 puzzle awards Grinch",
    ["candy", "grinch"],
    evaluateGiftAchievements([
        "completedCount" => 1,
        "completedModes" => ["workshop"],
        "completedStoryChapters" => 0,
        "difficulty" => "hard",
        "boardSize" => 6,
        "assistanceUsed" => true
    ])
);

runTest(
    "Normal puzzle without assistance awards Scrooge",
    ["candy", "scrooge"],
    evaluateGiftAchievements([
        "completedCount" => 1,
        "completedModes" => ["village"],
        "completedStoryChapters" => 0,
        "difficulty" => "normal",
        "boardSize" => 4,
        "assistanceUsed" => false
    ])
);

runTest(
    "Assisted Normal puzzle does not award Scrooge",
    ["candy"],
    evaluateGiftAchievements([
        "completedCount" => 1,
        "completedModes" => ["village"],
        "completedStoryChapters" => 0,
        "difficulty" => "normal",
        "boardSize" => 4,
        "assistanceUsed" => true
    ])
);

echo "\nPassed: " . $passed . "\n";
echo "Failed: " . $failed . "\n\n";

exit($failed === 0 ? 0 : 1);
