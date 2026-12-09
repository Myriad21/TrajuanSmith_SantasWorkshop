<?php

// Validate supported board sizes
function isValidBoardSize($size): bool
{
    return is_int($size)
        && in_array($size, [3, 4, 6, 8, 10], true);
}


// Validate supported puzzle modes
function isValidPuzzleMode($mode): bool
{
    return is_string($mode)
        && in_array(
            $mode,
            ["village", "workshop", "forest"],
            true
        );
}


// Validate supported difficulty levels
function isValidDifficulty($difficulty): bool
{
    return is_string($difficulty)
        && in_array(
            $difficulty,
            ["easy", "normal", "hard"],
            true
        );
}


// Validate difficulty selection mode
function isValidDifficultyMode($mode): bool
{
    return is_string($mode)
        && in_array(
            $mode,
            ["manual", "adaptive"],
            true
        );
}

// Validate the structure and contents of a puzzle board
function isValidBoard($board, $size): bool
{
    if (!isValidBoardSize($size)) {
        return false;
    }

    if (!is_array($board)) {
        return false;
    }

    $tileCount = $size * $size;

    if (count($board) !== $tileCount) {
        return false;
    }

    // Ensure the board uses sequential array indexes
    if (array_keys($board) !== range(0, $tileCount - 1)) {
        return false;
    }

    $seenTiles = [];

    foreach ($board as $tile) {

        if (!is_int($tile)) {
            return false;
        }

        if ($tile < 0 || $tile >= $tileCount) {
            return false;
        }

        if (isset($seenTiles[$tile])) {
            return false;
        }

        $seenTiles[$tile] = true;
    }

    return true;
}

// Check whether a puzzle is solved
function isBoardSolved(array $board, int $size): bool
{
    if (!isValidBoard($board, $size)) {
        return false;
    }

    $tileCount = $size * $size;

    for ($i = 0; $i < $tileCount - 1; $i++) {

        if ($board[$i] !== $i + 1) {
            return false;
        }
    }

    return $board[$tileCount - 1] === 0;
}

// Check whether a selected tile can legally move
function isLegalMove(
    array $board,
    int $tileIndex,
    int $size
): bool {
    if (!isValidBoard($board, $size)) {
        return false;
    }

    $tileCount = $size * $size;

    if ($tileIndex < 0 || $tileIndex >= $tileCount) {
        return false;
    }

    $emptyIndex = array_search(0, $board, true);

    if ($tileIndex === $emptyIndex) {
        return false;
    }

    $tileRow = intdiv($tileIndex, $size);
    $tileColumn = $tileIndex % $size;

    $emptyRow = intdiv($emptyIndex, $size);
    $emptyColumn = $emptyIndex % $size;

    $distance =
        abs($tileRow - $emptyRow)
        + abs($tileColumn - $emptyColumn);

    return $distance === 1;
}

// Execute a legal tile movement
function moveTile(
    array $board,
    int $tileIndex,
    int $size
): ?array {
    if (!isLegalMove($board, $tileIndex, $size)) {
        return null;
    }

    $emptyIndex = array_search(0, $board, true);

    $board[$emptyIndex] = $board[$tileIndex];

    $board[$tileIndex] = 0;

    return $board;
}

// Verify that a solution path legally solves a puzzle
function isValidSolutionPath(
    $board,
    $solutionPath,
    $size
): bool {
    if (!isValidBoard($board, $size)) {
        return false;
    }

    if (isBoardSolved($board, $size)) {
        return false;
    }

    if (!is_array($solutionPath)) {
        return false;
    }

    $pathLength = count($solutionPath);

    if ($pathLength === 0 || $pathLength > 10000) {
        return false;
    }

    if (
        array_keys($solutionPath)
        !== range(0, $pathLength - 1)
    ) {
        return false;
    }

    $currentBoard = $board;

    foreach ($solutionPath as $tileIndex) {

        if (!is_int($tileIndex)) {
            return false;
        }

        $updatedBoard = moveTile(
            $currentBoard,
            $tileIndex,
            $size
        );

        if ($updatedBoard === null) {
            return false;
        }

        $currentBoard = $updatedBoard;
    }

    return isBoardSolved($currentBoard, $size);
}