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

function hasMagicRequest(
    PDO $pdo,
    string $requestId
): bool {

    $statement = $pdo->prepare("
        SELECT transaction_id

        FROM sw_magic_transactions

        WHERE request_id = :request_id

        LIMIT 1
    ");

    $statement->execute([
        "request_id" => $requestId
    ]);

    return $statement->fetchColumn() !== false;
}


function getAssistanceUsage(
    array $gameSession,
    string $powerUp
): array {

    switch ($powerUp) {

        case "hint":

            $used = (int) $gameSession["hints_used"];
            $limit = (int) $gameSession["hint_limit"];

            break;

        case "preview":

            $used = (int) $gameSession["previews_used"];
            $limit = (int) $gameSession["preview_limit"];

            break;

        default:

            throw new InvalidArgumentException(
                "Invalid assistance type."
            );
    }

    return [
        "used" => $used,
        "limit" => $limit,
        "remaining" => max(0, $limit - $used)
    ];
}

function validateMagicAssistance(
    array $gameSession,
    int $magicStars,
    string $powerUp,
    int $resetCount
): array {

    $config = getMagicPowerUpConfig($powerUp);

    if ($config === null) {

        return [
            "allowed" => false,
            "error" => "invalid_assistance_type",
            "message" => "Invalid assistance type."
        ];
    }

    if ($gameSession["status"] !== "playing") {

        return [
            "allowed" => false,
            "error" => "session_not_active",
            "message" => "The puzzle session is not active."
        ];
    }

    if ((int) $gameSession["reset_count"] !== $resetCount) {

        return [
            "allowed" => false,
            "error" => "stale_game_attempt",
            "message" => "The puzzle has been reset."
        ];
    }

    $usage = getAssistanceUsage(
        $gameSession,
        $powerUp
    );

    if ($usage["remaining"] <= 0) {

        return [
            "allowed" => false,
            "error" => "assistance_limit_reached",
            "message" => "No remaining uses for this power-up."
        ];
    }

    if ($magicStars < $config["cost"]) {

        return [
            "allowed" => false,
            "error" => "insufficient_magic_stars",
            "message" => "You do not have enough Magic Stars."
        ];
    }

    return [
        "allowed" => true,
        "cost" => $config["cost"],
        "duration" => $config["duration"],
        "used" => $usage["used"],
        "limit" => $usage["limit"],
        "remaining" => $usage["remaining"]
    ];
}

function updateAssistanceUsage(
    PDO $pdo,
    int $sessionId,
    int $userId,
    string $powerUp,
    int $resetCount
): void {

    if (!$pdo->inTransaction()) {

        throw new RuntimeException(
            "Assistance updates require an active transaction."
        );
    }

    switch ($powerUp) {

        case "hint":

            $usageColumn = "hints_used";
            $limitColumn = "hint_limit";

            break;

        case "preview":

            $usageColumn = "previews_used";
            $limitColumn = "preview_limit";

            break;

        default:

            throw new InvalidArgumentException(
                "Invalid assistance type."
            );
    }

    $statement = $pdo->prepare("
        UPDATE sw_game_sessions

        SET
            $usageColumn = $usageColumn + 1,
            assistance_used = TRUE

        WHERE session_id = :session_id
          AND user_id = :user_id
          AND status = 'playing'
          AND reset_count = :reset_count
          AND $usageColumn < $limitColumn
    ");

    $statement->execute([
        "session_id" => $sessionId,
        "user_id" => $userId,
        "reset_count" => $resetCount
    ]);

    if ($statement->rowCount() !== 1) {

        throw new RuntimeException(
            "Unable to update assistance usage."
        );
    }
}

function spendMagicStars(
    PDO $pdo,
    int $userId,
    int $sessionId,
    string $powerUp,
    int $resetCount,
    string $requestId
): array {

    if (!$pdo->inTransaction()) {

        throw new RuntimeException(
            "Magic Star spending requires an active transaction."
        );
    }

    if (!preg_match(
        '/\Aassist_[a-zA-Z0-9_-]{1,57}\z/',
        $requestId
    )) {

        return [
            "success" => false,
            "error" => "invalid_request_id",
            "message" => "Invalid assistance request ID."
        ];
    }

    // Lock the player's profile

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

        return [
            "success" => false,
            "error" => "profile_not_found",
            "message" => "Player profile not found."
        ];
    }

    $currentBalance = (int) $profile["magic_stars"];

    // Lock the player's game session

    $sessionStatement = $pdo->prepare("
        SELECT
            session_id,
            status,
            reset_count,
            hint_limit,
            preview_limit,
            hints_used,
            previews_used,
            assistance_used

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

        return [
            "success" => false,
            "error" => "session_not_found",
            "message" => "Game session not found."
        ];
    }

    // Prevent duplicate assistance purchases

    if (hasMagicRequest($pdo, $requestId)) {

        return [
            "success" => false,
            "error" => "duplicate_request",
            "message" => "This assistance request was already processed."
        ];
    }

    // Validate assistance eligibility

    $validation = validateMagicAssistance(
        $gameSession,
        $currentBalance,
        $powerUp,
        $resetCount
    );

    if (!$validation["allowed"]) {

        return [
            "success" => false,
            "error" => $validation["error"],
            "message" => $validation["message"]
        ];
    }

    // Calculate the new balance

    $cost = $validation["cost"];

    $newBalance = $currentBalance - $cost;

    // Deduct Magic Stars

    updateMagicStarBalance(
        $pdo,
        $userId,
        $currentBalance,
        $newBalance
    );

    // Update assistance usage

    updateAssistanceUsage(
        $pdo,
        $sessionId,
        $userId,
        $powerUp,
        $resetCount
    );

    // Record the expenditure

    $transactionId = recordMagicTransaction(
        $pdo,
        $sessionId,
        $powerUp,
        -$cost,
        $newBalance,
        $requestId
    );

    // Return the updated assistance information

    return [
        "success" => true,
        "sessionId" => $sessionId,
        "powerUp" => $powerUp,
        "starsSpent" => $cost,
        "magicStars" => $newBalance,
        "duration" => $validation["duration"],
        "used" => $validation["used"] + 1,
        "limit" => $validation["limit"],
        "remaining" => $validation["remaining"] - 1,
        "assistanceUsed" => true,
        "transactionId" => $transactionId,
        "resetCount" => $resetCount
    ];
}