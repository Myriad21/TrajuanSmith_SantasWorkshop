<?php

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("CLI execution only.");
}

require_once __DIR__ . "/../includes/hint_generator.php";
require_once __DIR__ . "/../includes/puzzle_generator.php";
require_once __DIR__ . "/../includes/difficulty_config.php";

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

function simulatePlayerMovements(
    array $initialBoard,
    int $boardSize,
    int $moveCount
): array {

    $currentBoard = $initialBoard;

    $moveHistory = [];

    for ($i = 0; $i < $moveCount; $i++) {

        // Stop if the player solves the puzzle

        if (isBoardSolved($currentBoard, $boardSize)) {

            break;
        }

        $legalMoves = [];

        // Identify all available legal movements

        foreach ($currentBoard as $tileIndex => $tileValue) {

            if (isLegalMove(
                $currentBoard,
                $tileIndex,
                $boardSize
            )) {

                $legalMoves[] = $tileIndex;
            }
        }

        if (empty($legalMoves)) {

            throw new RuntimeException(
                "No legal movements available."
            );
        }

        // Select a random legal movement

        $selectedIndex = $legalMoves[
            random_int(0, count($legalMoves) - 1)
        ];

        $currentBoard = moveTile(
            $currentBoard,
            $selectedIndex,
            $boardSize
        );

        $moveHistory[] = $selectedIndex;
    }

    return [
        "board" => $currentBoard,
        "moveHistory" => $moveHistory
    ];
}

echo "\n=== Magic Hint Algorithm Tests ===\n\n";

$initialBoard = [
    1, 2, 3,
    4, 5, 6,
    7, 0, 8
];

$solutionPath = [8];

$deviatedBoard = [
    1, 2, 3,
    4, 0, 6,
    7, 5, 8
];

$solvedBoard = [
    1, 2, 3,
    4, 5, 6,
    7, 8, 0
];

echo "\n=== Puzzle Reconstruction Tests ===\n\n";

runTest(
    "Empty history preserves initial board",
    $initialBoard,
    reconstructPuzzleState($initialBoard, [], 3)
);

runTest(
    "Legal deviation reconstructs correct board",
    $deviatedBoard,
    reconstructPuzzleState($initialBoard, [4], 3)
);

runTest(
    "Reversing deviation restores initial board",
    $initialBoard,
    reconstructPuzzleState($initialBoard, [4, 7], 3)
);

runTest(
    "Correct movement solves puzzle",
    $solvedBoard,
    reconstructPuzzleState($initialBoard, [8], 3)
);

runTest(
    "Multiple legal movements reconstruct solved board",
    $solvedBoard,
    reconstructPuzzleState($initialBoard, [4, 7, 8], 3)
);

echo "\n=== Invalid Move History Tests ===\n\n";

$invalidHistories = [
    "Non-adjacent movement" => [0],

    "Selecting empty space" => [7],

    "Negative tile index" => [-1],

    "Out-of-range tile index" => [9],

    "String tile index" => ["4"],

    "Decimal tile index" => [4.5],

    "Boolean tile index" => [true],

    "Associative move history" => [2 => 4],

    "Illegal movement after legal movement" => [4, 0],

    "Movement after puzzle completion" => [8, 7],

    "Excessive move history" => array_fill(0, 10001, 4)
];

foreach ($invalidHistories as $name => $history) {

    runTest(
        $name . " rejected",
        null,
        reconstructPuzzleState(
            $initialBoard,
            $history,
            3
        )
    );
}

runTest(
    "Unsupported board size rejected",
    null,
    reconstructPuzzleState($initialBoard, [], 5)
);

runTest(
    "Invalid initial board rejected",
    null,
    reconstructPuzzleState(
        [1, 1, 3, 4, 5, 6, 7, 0, 8],
        [],
        3
    )
);

runTest(
    "Already solved initial board rejected",
    null,
    reconstructPuzzleState($solvedBoard, [], 3)
);

echo "\n=== Solution Path Adjustment Tests ===\n\n";

runTest(
    "Empty history preserves original solution path",
    [
        "board" => $initialBoard,
        "solutionPath" => [8]
    ],
    adjustSolutionPath(
        $initialBoard,
        $solutionPath,
        [],
        3
    )
);

runTest(
    "Deviation adds reverse movement",
    [
        "board" => $deviatedBoard,
        "solutionPath" => [7, 8]
    ],
    adjustSolutionPath(
        $initialBoard,
        $solutionPath,
        [4],
        3
    )
);

runTest(
    "Reversing deviation restores original path",
    [
        "board" => $initialBoard,
        "solutionPath" => [8]
    ],
    adjustSolutionPath(
        $initialBoard,
        $solutionPath,
        [4, 7],
        3
    )
);

runTest(
    "Multiple deviations produce adjusted path",
    [
        "board" => [
            1, 2, 3,
            0, 4, 6,
            7, 5, 8
        ],
        "solutionPath" => [4, 7, 8]
    ],
    adjustSolutionPath(
        $initialBoard,
        $solutionPath,
        [4, 3],
        3
    )
);

runTest(
    "Solved puzzle clears remaining solution path",
    [
        "board" => $solvedBoard,
        "solutionPath" => []
    ],
    adjustSolutionPath(
        $initialBoard,
        $solutionPath,
        [8],
        3
    )
);

runTest(
    "Invalid original solution path rejected",
    null,
    adjustSolutionPath(
        $initialBoard,
        [0],
        [],
        3
    )
);

runTest(
    "Invalid player history rejected",
    null,
    adjustSolutionPath(
        $initialBoard,
        $solutionPath,
        [0],
        3
    )
);

echo "\n=== Magic Hint Generation Tests ===\n\n";

runTest(
    "Initial hint recommends correct tile",
    [
        "tileIndex" => 8,
        "tileValue" => 8,
        "emptyIndex" => 7
    ],
    generateMagicHint(
        $initialBoard,
        $solutionPath,
        [],
        3
    )
);

runTest(
    "Hint correctly reverses player deviation",
    [
        "tileIndex" => 7,
        "tileValue" => 5,
        "emptyIndex" => 4
    ],
    generateMagicHint(
        $initialBoard,
        $solutionPath,
        [4],
        3
    )
);

runTest(
    "Hint restores original recommendation after reversal",
    [
        "tileIndex" => 8,
        "tileValue" => 8,
        "emptyIndex" => 7
    ],
    generateMagicHint(
        $initialBoard,
        $solutionPath,
        [4, 7],
        3
    )
);

runTest(
    "Hint handles multiple deviations",
    [
        "tileIndex" => 4,
        "tileValue" => 4,
        "emptyIndex" => 3
    ],
    generateMagicHint(
        $initialBoard,
        $solutionPath,
        [4, 3],
        3
    )
);

runTest(
    "Completed puzzle receives no hint",
    null,
    generateMagicHint(
        $initialBoard,
        $solutionPath,
        [8],
        3
    )
);

runTest(
    "Invalid movement history receives no hint",
    null,
    generateMagicHint(
        $initialBoard,
        $solutionPath,
        [0],
        3
    )
);

runTest(
    "Invalid solution path receives no hint",
    null,
    generateMagicHint(
        $initialBoard,
        [0],
        [],
        3
    )
);

echo "\n=== Randomized Magic Hint Tests ===\n\n";

$boardSizes = [3, 4, 6, 8, 10];

$difficulties = ["easy", "normal", "hard"];

$attemptsPerCombination = 10;

foreach ($boardSizes as $boardSize) {

    foreach ($difficulties as $difficulty) {

        $shuffleCount = getShuffleCount(
            $boardSize,
            $difficulty
        );

        for (
            $attempt = 1;
            $attempt <= $attemptsPerCombination;
            $attempt++
        ) {

            $testName =
                "{$boardSize}x{$boardSize} " .
                "$difficulty attempt $attempt";

            // Generate a solvable puzzle

            $puzzle = shuffleBoard(
                $boardSize,
                $shuffleCount
            );

            // Simulate random player movements

            $simulation = simulatePlayerMovements(
                $puzzle["board"],
                $boardSize,
                20
            );

            $currentBoard = $simulation["board"];

            $moveHistory = $simulation["moveHistory"];

            // Reconstruct the simulated board

            $reconstructedBoard = reconstructPuzzleState(
                $puzzle["board"],
                $moveHistory,
                $boardSize
            );

            runTest(
                "$testName reconstructs board correctly",
                $currentBoard,
                $reconstructedBoard
            );

            // Adjust the original solution path

            $adjusted = adjustSolutionPath(
                $puzzle["board"],
                $puzzle["solutionPath"],
                $moveHistory,
                $boardSize
            );

            // Generate the recommended hint

            $hint = generateMagicHint(
                $puzzle["board"],
                $puzzle["solutionPath"],
                $moveHistory,
                $boardSize
            );

            // Handle puzzles solved during simulation

            if (isBoardSolved($currentBoard, $boardSize)) {

                runTest(
                    "$testName solved board has empty path",
                    [],
                    $adjusted["solutionPath"] ?? null
                );

                runTest(
                    "$testName solved board receives no hint",
                    null,
                    $hint
                );

                runTest(
                    "$testName solved board matches adjusted board",
                    $currentBoard,
                    $adjusted["board"] ?? null
                );

                runTest(
                    "$testName solved board reconstruction valid",
                    true,
                    $reconstructedBoard !== null &&
                    isBoardSolved(
                        $reconstructedBoard,
                        $boardSize
                    )
                );

                continue;
            }

            // Verify the adjusted path solves the puzzle

            runTest(
                "$testName adjusted path solves puzzle",
                true,
                $adjusted !== null &&
                isValidSolutionPath(
                    $currentBoard,
                    $adjusted["solutionPath"],
                    $boardSize
                )
            );

            // Verify the recommended movement is legal

            runTest(
                "$testName recommended hint is legal",
                true,
                $hint !== null &&
                isLegalMove(
                    $currentBoard,
                    $hint["tileIndex"],
                    $boardSize
                )
            );

            // Verify the recommended tile value

            runTest(
                "$testName recommended tile value correct",
                true,
                $hint !== null &&
                $currentBoard[$hint["tileIndex"]] ===
                $hint["tileValue"]
            );

            // Verify the empty space location

            runTest(
                "$testName empty index correct",
                array_search(0, $currentBoard, true),
                $hint["emptyIndex"] ?? null
            );
        }
    }
}


echo "\n=== Test Summary ===\n\n";

echo "Passed: " . $passed . "\n";

echo "Failed: " . $failed . "\n";

echo "Total: " . ($passed + $failed) . "\n";

exit($failed > 0 ? 1 : 0);