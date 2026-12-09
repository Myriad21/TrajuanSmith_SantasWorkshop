<?php

// Only allow execution through the terminal
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Access denied.");
}

require_once __DIR__ . "/../includes/puzzle_validation.php";

$passed = 0;
$failed = 0;

function runTest($name, $expected, $actual): void
{
    global $passed, $failed;

    if ($expected === $actual) {
        echo "PASS: " . $name . PHP_EOL;
        $passed++;
    } else {
        echo "FAIL: " . $name . PHP_EOL;

        echo "Expected: " . var_export($expected, true)
            . PHP_EOL;

        echo "Actual: " . var_export($actual, true)
            . PHP_EOL;

        $failed++;
    }
}

echo "Santa's Workshop - Puzzle Validation Tests";
echo PHP_EOL . PHP_EOL;


// Board validation tests

runTest(
    "Valid 3x3 board",
    true,
    isValidBoard([1,2,3,4,5,6,7,0,8], 3)
);

runTest(
    "Board with missing tile",
    false,
    isValidBoard([1,2,3,4,5,6,7,0], 3)
);

runTest(
    "Board with duplicate tile",
    false,
    isValidBoard([1,2,3,4,5,6,7,7,0], 3)
);

runTest(
    "Board with multiple empty spaces",
    false,
    isValidBoard([1,2,3,4,5,6,7,0,0], 3)
);

runTest(
    "Board with out-of-range tile",
    false,
    isValidBoard([1,2,3,4,5,6,7,9,0], 3)
);

runTest(
    "Board containing string instead of integer",
    false,
    isValidBoard([1,2,3,4,5,6,7,"8",0], 3)
);

runTest(
    "Unsupported board size",
    false,
    isValidBoard(range(0, 24), 5)
);


// Puzzle settings validation tests

runTest(
    "Supported board sizes",
    true,
    isValidBoardSize(3)
        && isValidBoardSize(4)
        && isValidBoardSize(6)
        && isValidBoardSize(8)
        && isValidBoardSize(10)
);

runTest(
    "Reject string board size",
    false,
    isValidBoardSize("4")
);

runTest(
    "Supported puzzle modes",
    true,
    isValidPuzzleMode("village")
        && isValidPuzzleMode("workshop")
        && isValidPuzzleMode("forest")
);

runTest(
    "Invalid puzzle mode",
    false,
    isValidPuzzleMode("desert")
);

runTest(
    "Supported difficulty levels",
    true,
    isValidDifficulty("easy")
        && isValidDifficulty("normal")
        && isValidDifficulty("hard")
);

runTest(
    "Invalid difficulty level",
    false,
    isValidDifficulty("extreme")
);

runTest(
    "Supported difficulty modes",
    true,
    isValidDifficultyMode("manual")
        && isValidDifficultyMode("adaptive")
);

runTest(
    "Invalid difficulty mode",
    false,
    isValidDifficultyMode("automatic")
);


// Solved-state validation tests

runTest(
    "Correctly solved 3x3 board",
    true,
    isBoardSolved([1,2,3,4,5,6,7,8,0], 3)
);

runTest(
    "Unsolved 3x3 board",
    false,
    isBoardSolved([1,2,3,4,5,6,7,0,8], 3)
);

runTest(
    "Invalid board cannot be solved",
    false,
    isBoardSolved([1,2,3,4,5,6,7,7,0], 3)
);

runTest(
    "Correctly solved 10x10 board",
    true,
    isBoardSolved(
        array_merge(range(1, 99), [0]),
        10
    )
);


// Legal movement validation tests

$testBoard = [1,2,3,4,0,5,6,7,8];

runTest(
    "Legal horizontal movement",
    true,
    isLegalMove($testBoard, 3, 3)
);

runTest(
    "Legal vertical movement",
    true,
    isLegalMove($testBoard, 1, 3)
);

runTest(
    "Reject diagonal movement",
    false,
    isLegalMove($testBoard, 0, 3)
);

runTest(
    "Reject selecting empty space",
    false,
    isLegalMove($testBoard, 4, 3)
);

runTest(
    "Reject negative tile index",
    false,
    isLegalMove($testBoard, -1, 3)
);

runTest(
    "Reject out-of-range tile index",
    false,
    isLegalMove($testBoard, 9, 3)
);

runTest(
    "Reject movement across row boundary",
    false,
    isLegalMove([1,2,0,3,4,5,6,7,8], 3, 3)
);

runTest(
    "Reject movement on invalid board",
    false,
    isLegalMove([1,2,3,4,5,6,7,7,0], 7, 3)
);

// Tile movement execution tests

$movementBoard = [1,2,3,4,5,6,7,0,8];

runTest(
    "Execute legal tile movement",
    [1,2,3,4,5,6,7,8,0],
    moveTile($movementBoard, 8, 3)
);

runTest(
    "Illegal movement returns null",
    null,
    moveTile($movementBoard, 0, 3)
);

runTest(
    "Original board remains unchanged",
    [1,2,3,4,5,6,7,0,8],
    $movementBoard
);

runTest(
    "Legal movement produces solved board",
    true,
    isBoardSolved(
        moveTile($movementBoard, 8, 3),
        3
    )
);

// Solution path validation tests

$solutionBoard = [1,2,3,4,5,6,0,7,8];

runTest(
    "Valid solution path",
    true,
    isValidSolutionPath($solutionBoard, [7,8], 3)
);

runTest(
    "Incomplete solution path",
    false,
    isValidSolutionPath($solutionBoard, [7], 3)
);

runTest(
    "Solution path with illegal movement",
    false,
    isValidSolutionPath($solutionBoard, [8,7], 3)
);

runTest(
    "Empty solution path",
    false,
    isValidSolutionPath($solutionBoard, [], 3)
);

runTest(
    "Solution path containing strings",
    false,
    isValidSolutionPath($solutionBoard, ["7","8"], 3)
);

runTest(
    "Solution path with invalid index",
    false,
    isValidSolutionPath($solutionBoard, [7,99], 3)
);

runTest(
    "Reject already solved initial board",
    false,
    isValidSolutionPath(
        [1,2,3,4,5,6,7,8,0],
        [7,8],
        3
    )
);

// Solvability and boundary tests

runTest(
    "Reject unsolvable puzzle",
    false,
    isValidSolutionPath(
        [1,2,3,4,5,6,8,7,0],
        [7,8],
        3
    )
);

runTest(
    "Reject excessively long solution path",
    false,
    isValidSolutionPath(
        $solutionBoard,
        array_fill(0, 10001, 7),
        3
    )
);

runTest(
    "Reject invalid initial board",
    false,
    isValidSolutionPath(
        [1,2,3,4,5,6,7,7,0],
        [7,8],
        3
    )
);

$largeBoard = array_merge(range(1, 98), [0,99]);

runTest(
    "Valid 10x10 solution path",
    true,
    isValidSolutionPath($largeBoard, [99], 10)
);


echo PHP_EOL;
echo "============================" . PHP_EOL;
echo "Passed: " . $passed . PHP_EOL;
echo "Failed: " . $failed . PHP_EOL;
echo "Total: " . ($passed + $failed) . PHP_EOL;
echo "============================" . PHP_EOL;

exit($failed > 0 ? 1 : 0);