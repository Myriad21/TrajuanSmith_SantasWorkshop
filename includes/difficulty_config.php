<?php

function getDifficultyConfig(string $difficulty): ?array
{
    $difficultyLevels = [
        "easy" => [
            "shuffleMultiplier" => 2,
            "hintLimit" => 5,
            "previewLimit" => 3
        ],

        "normal" => [
            "shuffleMultiplier" => 4,
            "hintLimit" => 3,
            "previewLimit" => 2
        ],

        "hard" => [
            "shuffleMultiplier" => 8,
            "hintLimit" => 1,
            "previewLimit" => 1
        ]
    ];

    return $difficultyLevels[$difficulty] ?? null;
}

function getShuffleCount(int $boardSize, string $difficulty): ?int
{
    if (!in_array($boardSize, [3, 4, 6, 8, 10], true)) {
        return null;
    }

    $config = getDifficultyConfig($difficulty);

    if ($config === null) {
        return null;
    }

    return $boardSize * $config["shuffleMultiplier"];
}