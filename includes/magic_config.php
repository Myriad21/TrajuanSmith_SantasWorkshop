<?php

const MAGIC_COMPLETION_REWARD = 2;

const MAGIC_PREVIEW_COST = 1;
const MAGIC_HINT_COST = 2;

const MAGIC_PREVIEW_DURATION = 5;
const MAGIC_HINT_DURATION = 5;

function getMagicPowerUpConfig(string $powerUp): ?array {

    $powerUps = [

        "preview" => [
            "name" => "Picture Preview",
            "cost" => MAGIC_PREVIEW_COST,
            "duration" => MAGIC_PREVIEW_DURATION
        ],

        "hint" => [
            "name" => "Magic Hint",
            "cost" => MAGIC_HINT_COST,
            "duration" => MAGIC_HINT_DURATION
        ]
    ];

    return $powerUps[$powerUp] ?? null;
}