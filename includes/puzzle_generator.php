<?php

require_once __DIR__ . "/puzzle_validation.php";

function generateSolvedBoard(int $size): array
{
    if (!isValidBoardSize($size)) {
        throw new InvalidArgumentException(
            "Unsupported board size."
        );
    }

    $board = range(1, ($size * $size) - 1);

    $board[] = 0;

    return $board;
}

function shuffleBoard(int $size, int $shuffleCount): array
{
    if (
        !isValidBoardSize($size) ||
        $shuffleCount < 1 ||
        $shuffleCount > 80
    ) {
        throw new InvalidArgumentException(
            "Invalid shuffle configuration."
        );
    }

    $board = generateSolvedBoard($size);

    $shuffleHistory = [];

    $previousDirection = null;

    for ($i = 0; $i < $shuffleCount; $i++) {

        $emptyIndex = array_search(0, $board, true);

        $row = intdiv($emptyIndex, $size);
        $col = $emptyIndex % $size;

        $directions = [
            [
                "step" => -1,
                "distance" => $col
            ],
            [
                "step" => 1,
                "distance" => $size - 1 - $col
            ],
            [
                "step" => -$size,
                "distance" => $row
            ],
            [
                "step" => $size,
                "distance" => $size - 1 - $row
            ]
        ];

        $availableDirections = [];

        foreach ($directions as $direction) {

            if (
                $direction["distance"] > 0 &&
                (
                    $previousDirection === null ||
                    $direction["step"] !== -$previousDirection
                )
            ) {
                $availableDirections[] = $direction;
            }
        }

        $direction = $availableDirections[
            random_int(0, count($availableDirections) - 1)
        ];

        $distance = random_int(
            1,
            $direction["distance"]
        );

        for ($j = 0; $j < $distance; $j++) {

            $nextIndex =
                $emptyIndex + $direction["step"];

            $board = moveTile(
                $board,
                $nextIndex,
                $size
            );

            $shuffleHistory[] = $emptyIndex;

            $emptyIndex = $nextIndex;
        }

        $previousDirection = $direction["step"];
    }

    // Prevent an already solved starting puzzle
    if (isBoardSolved($board, $size)) {

        $emptyIndex = array_search(0, $board, true);

        $board = moveTile(
            $board,
            $emptyIndex - 1,
            $size
        );

        $shuffleHistory[] = $emptyIndex;
    }

    return [
        "board" => $board,
        "solutionPath" => array_reverse($shuffleHistory)
    ];
}