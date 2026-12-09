<?php

require_once __DIR__ . "/magic_config.php";

function recordMagicTransaction(
    PDO $pdo,
    int $sessionId,
    string $transactionType,
    int $amount,
    int $balanceAfter,
    string $requestId
): int {

    if (!$pdo->inTransaction()) {
        throw new RuntimeException(
            "Magic Star transactions require an active database transaction."
        );
    }

    $statement = $pdo->prepare("
        INSERT INTO sw_magic_transactions (
            session_id,
            transaction_type,
            amount,
            balance_after,
            request_id
        )

        VALUES (
            :session_id,
            :transaction_type,
            :amount,
            :balance_after,
            :request_id
        )
    ");

    $statement->execute([
        "session_id" => $sessionId,
        "transaction_type" => $transactionType,
        "amount" => $amount,
        "balance_after" => $balanceAfter,
        "request_id" => $requestId
    ]);

    return (int) $pdo->lastInsertId();
}

function hasReceivedCompletionReward(
    PDO $pdo,
    int $sessionId
): bool {

    $statement = $pdo->prepare("
        SELECT transaction_id

        FROM sw_magic_transactions

        WHERE session_id = :session_id
          AND transaction_type = 'completion_reward'

        LIMIT 1
    ");

    $statement->execute([
        "session_id" => $sessionId
    ]);

    return $statement->fetchColumn() !== false;
}

function updateMagicStarBalance(
    PDO $pdo,
    int $userId,
    int $previousBalance,
    int $newBalance
): void {

    if (!$pdo->inTransaction()) {
        throw new RuntimeException(
            "Balance updates require an active database transaction."
        );
    }

    if (
        $previousBalance < 0 ||
        $newBalance < 0 ||
        $newBalance > 4294967295
    ) {
        throw new InvalidArgumentException(
            "Invalid Magic Star balance."
        );
    }

    $statement = $pdo->prepare("
        UPDATE sw_player_profiles

        SET magic_stars = :new_balance

        WHERE user_id = :user_id
          AND magic_stars = :previous_balance
    ");

    $statement->execute([
        "new_balance" => $newBalance,
        "user_id" => $userId,
        "previous_balance" => $previousBalance
    ]);

    if ($statement->rowCount() !== 1) {
        throw new RuntimeException(
            "Unable to update Magic Star balance."
        );
    }
}

function awardCompletionMagicStars(
    PDO $pdo,
    int $userId,
    int $sessionId
): array {

    if (!$pdo->inTransaction()) {
        throw new RuntimeException(
            "Completion rewards require an active database transaction."
        );
    }

    // Lock and retrieve the player's profile
    $profileStatement = $pdo->prepare("
        SELECT magic_stars

        FROM sw_player_profiles

        WHERE user_id = :user_id

        FOR UPDATE
    ");

    $profileStatement->execute([
        "user_id" => $userId
    ]);

    $profile = $profileStatement->fetch();

    if (!$profile) {
        throw new RuntimeException(
            "Player profile not found."
        );
    }

    $currentBalance = (int) $profile["magic_stars"];

    // Lock and validate the game session
    $sessionStatement = $pdo->prepare("
        SELECT status

        FROM sw_game_sessions

        WHERE session_id = :session_id
          AND user_id = :user_id

        FOR UPDATE
    ");

    $sessionStatement->execute([
        "session_id" => $sessionId,
        "user_id" => $userId
    ]);

    $gameSession = $sessionStatement->fetch();

    if (!$gameSession) {
        throw new RuntimeException(
            "Game session not found."
        );
    }

    if ($gameSession["status"] !== "completed") {
        throw new RuntimeException(
            "Only completed puzzles can receive Magic Stars."
        );
    }

    // Prevent duplicate completion rewards
    if (hasReceivedCompletionReward($pdo, $sessionId)) {

        return [
            "rewardAwarded" => false,
            "starsEarned" => 0,
            "magicStars" => $currentBalance,
            "transactionId" => null
        ];
    }

    // Calculate the new balance
    $newBalance = $currentBalance + MAGIC_COMPLETION_REWARD;

    // Update the player's balance
    updateMagicStarBalance(
        $pdo,
        $userId,
        $currentBalance,
        $newBalance
    );

    // Record the reward transaction
    $transactionId = recordMagicTransaction(
        $pdo,
        $sessionId,
        "completion_reward",
        MAGIC_COMPLETION_REWARD,
        $newBalance,
        "completion_" . $sessionId
    );

    return [
        "rewardAwarded" => true,
        "starsEarned" => MAGIC_COMPLETION_REWARD,
        "magicStars" => $newBalance,
        "transactionId" => $transactionId
    ];
}

