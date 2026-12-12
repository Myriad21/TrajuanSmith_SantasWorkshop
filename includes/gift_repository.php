<?php

function evaluateGiftAchievements(array $context): array {
    $completedCount = (int) ($context["completedCount"] ?? 0);
    $completedModes = $context["completedModes"] ?? [];
    $completedStoryChapters = (int) (
        $context["completedStoryChapters"] ?? 0
    );
    $difficulty = (string) ($context["difficulty"] ?? "");
    $boardSize = (int) ($context["boardSize"] ?? 0);
    $assistanceUsed = (bool) ($context["assistanceUsed"] ?? false);

    $eligible = [];

    if ($completedCount >= 1) {
        $eligible[] = "candy";
    }

    $requiredModes = ["village", "workshop", "forest"];
    $completedModeSet = array_fill_keys(
        array_map("strval", $completedModes),
        true
    );

    if (
        count(array_intersect_key(
            $completedModeSet,
            array_fill_keys($requiredModes, true)
        )) === count($requiredModes)
    ) {
        $eligible[] = "christmas-tree";
    }

    if ($completedCount >= 10) {
        $eligible[] = "reindeer";
    }

    if ($completedStoryChapters >= 3) {
        $eligible[] = "sleigh";
    }

    if ($difficulty === "hard" && $boardSize >= 6) {
        $eligible[] = "grinch";
    }

    if (
        in_array($difficulty, ["normal", "hard"], true) &&
        !$assistanceUsed
    ) {
        $eligible[] = "scrooge";
    }

    return $eligible;
}

function awardGiftAchievements(
    PDO $pdo,
    int $userId,
    array $completionResult
): array {
    if (!$pdo->inTransaction()) {
        throw new RuntimeException(
            "Gift achievements require an active database transaction."
        );
    }

    $sessionId = (int) ($completionResult["sessionId"] ?? 0);

    $sessionStatement = $pdo->prepare("
        SELECT gs.status
        FROM sw_game_sessions gs
        WHERE gs.session_id = :session_id
          AND gs.user_id = :user_id
        FOR UPDATE
    ");
    $sessionStatement->execute([
        "session_id" => $sessionId,
        "user_id" => $userId
    ]);

    $gameSession = $sessionStatement->fetch();

    if (
        !$gameSession ||
        $gameSession["status"] !== "completed"
    ) {
        throw new RuntimeException(
            "Only validated completed sessions can earn gifts."
        );
    }

    $completedCountStatement = $pdo->prepare("
        SELECT COUNT(*)
        FROM sw_game_sessions
        WHERE user_id = :user_id
          AND status = 'completed'
    ");
    $completedCountStatement->execute([
        "user_id" => $userId
    ]);
    $completedCount = (int) $completedCountStatement->fetchColumn();

    $completedModesStatement = $pdo->prepare("
        SELECT DISTINCT pc.puzzle_mode
        FROM sw_game_sessions gs
        INNER JOIN sw_puzzle_configurations pc
            ON gs.puzzle_id = pc.puzzle_id
        WHERE gs.user_id = :user_id
          AND gs.status = 'completed'
    ");
    $completedModesStatement->execute([
        "user_id" => $userId
    ]);

    $completedModes = [];
    foreach ($completedModesStatement->fetchAll() as $completedMode) {
        $completedModes[] = (string) $completedMode["puzzle_mode"];
    }

    $storyCountStatement = $pdo->prepare("
        SELECT COUNT(*)
        FROM sw_story_progress
        WHERE user_id = :user_id
          AND status = 'completed'
    ");
    $storyCountStatement->execute([
        "user_id" => $userId
    ]);
    $completedStoryChapters =
        (int) $storyCountStatement->fetchColumn();

    $eligibleGiftKeys = evaluateGiftAchievements([
        "completedCount" => $completedCount,
        "completedModes" => $completedModes,
        "completedStoryChapters" => $completedStoryChapters,
        "difficulty" => (string) (
            $completionResult["difficulty"] ?? ""
        ),
        "boardSize" => (int) (
            $completionResult["boardSize"] ?? 0
        ),
        "assistanceUsed" => (bool) (
            $completionResult["assistanceUsed"] ?? false
        )
    ]);

    $insertStatement = $pdo->prepare("
        INSERT IGNORE INTO sw_gift_achievements (
            user_id,
            gift_key
        ) VALUES (
            :user_id,
            :gift_key
        )
    ");

    $newlyAwarded = [];

    foreach ($eligibleGiftKeys as $giftKey) {
        $insertStatement->execute([
            "user_id" => $userId,
            "gift_key" => $giftKey
        ]);

        if ($insertStatement->rowCount() === 1) {
            $newlyAwarded[] = $giftKey;
        }
    }

    $earnedStatement = $pdo->prepare("
        SELECT gift_key
        FROM sw_gift_achievements
        WHERE user_id = :user_id
        ORDER BY gift_key
    ");
    $earnedStatement->execute([
        "user_id" => $userId
    ]);

    $earnedGiftKeys = [];
    foreach ($earnedStatement->fetchAll() as $gift) {
        $earnedGiftKeys[] = (string) $gift["gift_key"];
    }

    return [
        "eligible" => $eligibleGiftKeys,
        "newlyAwarded" => $newlyAwarded,
        "earned" => $earnedGiftKeys
    ];
}
