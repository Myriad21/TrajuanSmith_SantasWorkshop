<?php

require_once __DIR__ . "/puzzle_validation.php";

function reconstructPuzzleState(
    array $initialBoard,
    array $moveHistory,
    int $boardSize
): ?array {

    // Validate the original puzzle

    if (
        !isValidBoardSize($boardSize) ||
        !isValidBoard($initialBoard, $boardSize) ||
        isBoardSolved($initialBoard, $boardSize)
    ) {

        return null;
    }

    // Validate move history structure

    if (
        count($moveHistory) > 10000 ||
        array_values($moveHistory) !== $moveHistory
    ) {

        return null;
    }

    $currentBoard = $initialBoard;

    // Replay every player move

    foreach ($moveHistory as $tileIndex) {

        if (!is_int($tileIndex)) {

            return null;
        }

        // Reject moves made after solving the puzzle

        if (isBoardSolved($currentBoard, $boardSize)) {

            return null;
        }

        // Validate and apply the move

        $nextBoard = moveTile(
            $currentBoard,
            $tileIndex,
            $boardSize
        );

        if ($nextBoard === null) {

            return null;
        }

        $currentBoard = $nextBoard;
    }

    return $currentBoard;
}

function adjustSolutionPath(
    array $initialBoard,
    array $solutionPath,
    array $moveHistory,
    int $boardSize
): ?array {

    // Validate the original solution path

    if (!isValidSolutionPath(
        $initialBoard,
        $solutionPath,
        $boardSize
    )) {

        return null;
    }

    // Validate and reconstruct the player's current board

    $reconstructedBoard = reconstructPuzzleState(
        $initialBoard,
        $moveHistory,
        $boardSize
    );

    if ($reconstructedBoard === null) {

        return null;
    }

    // A completed puzzle requires no further solution

    if (isBoardSolved($reconstructedBoard, $boardSize)) {

        return [
            "board" => $reconstructedBoard,
            "solutionPath" => []
        ];
    }

    $currentBoard = $initialBoard;

    $remainingPath = $solutionPath;

    // Replay the player's movements

    foreach ($moveHistory as $tileIndex) {

        $previousEmptyIndex = array_search(
            0,
            $currentBoard,
            true
        );

        // Check whether the player followed the solution

        if (
            !empty($remainingPath) &&
            $tileIndex === $remainingPath[0]
        ) {

            array_shift($remainingPath);

        } else {

            // Add the reverse movement

            array_unshift(
                $remainingPath,
                $previousEmptyIndex
            );
        }

        // Apply the player's movement

        $currentBoard = moveTile(
            $currentBoard,
            $tileIndex,
            $boardSize
        );
    }

    return [
        "board" => $currentBoard,
        "solutionPath" => $remainingPath
    ];
}

function generateMagicHint(
    array $initialBoard,
    array $solutionPath,
    array $moveHistory,
    int $boardSize
): ?array {

    $result = adjustSolutionPath(
        $initialBoard,
        $solutionPath,
        $moveHistory,
        $boardSize
    );

    if ($result === null) {

        return null;
    }

    $currentBoard = $result["board"];

    $remainingPath = $result["solutionPath"];

    // No hint is needed for a solved puzzle

    if (
        isBoardSolved($currentBoard, $boardSize) ||
        empty($remainingPath)
    ) {

        return null;
    }

    $tileIndex = $remainingPath[0];

    // Confirm that the recommended move is legal

    if (!isLegalMove(
        $currentBoard,
        $tileIndex,
        $boardSize
    )) {

        return null;
    }

    return [
        "tileIndex" => $tileIndex,
        "tileValue" => $currentBoard[$tileIndex],
        "emptyIndex" => array_search(
            0,
            $currentBoard,
            true
        )
    ];
}