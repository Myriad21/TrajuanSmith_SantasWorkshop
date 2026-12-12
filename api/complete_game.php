<?php

// Temporary private debugging configuration
ini_set("log_errors", "1");
ini_set("display_errors", "0");
ini_set(
    "error_log",
    "/home/tsmith413/santas_workshop_debug.log"
);

error_reporting(E_ALL);

require_once __DIR__ . "/../includes/api_helpers.php";
require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/../includes/puzzle_validation.php";
require_once __DIR__ . "/../includes/adaptive_repository.php";
require_once __DIR__ . "/../includes/magic_repository.php";
require_once __DIR__ . "/../includes/gift_repository.php";

requireRequestMethod("POST");

$userId = requireAuthenticatedUser();

requireCsrfToken();

$data = readJsonRequest();

$sessionId = $data["sessionId"] ?? null;
$resetCount = $data["resetCount"] ?? null;
$moveHistory = $data["moveHistory"] ?? null;

// Validate session ID
if (
    !is_int($sessionId) ||
    $sessionId < 1 ||
    $sessionId > 4294967295
) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_session_id",
        "message" => "Invalid game session ID."
    ]);
}

// Validate reset count
if (
    !is_int($resetCount) ||
    $resetCount < 0 ||
    $resetCount > 4294967295
) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_reset_count",
        "message" => "Invalid puzzle reset count."
    ]);
}

// Validate move history structure
if (
    !is_array($moveHistory) ||
    count($moveHistory) === 0 ||
    count($moveHistory) > 10000 ||
    array_keys($moveHistory) !==
        range(0, count($moveHistory) - 1)
) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_move_history",
        "message" => "Invalid puzzle move history."
    ]);
}

// Validate individual move indexes
foreach ($moveHistory as $tileIndex) {

    if (
        !is_int($tileIndex) ||
        $tileIndex < 0 ||
        $tileIndex > 99
    ) {

        sendJsonResponse(400, [
            "success" => false,
            "error" => "invalid_move_index",
            "message" => "Move history contains an invalid tile index."
        ]);
    }
}

$pdo = null;

try {

    $pdo = getDatabaseConnection();

    $pdo->beginTransaction();

    // Lock the player profile
    $profileStatement = $pdo->prepare(
        "SELECT user_id, magic_stars, adaptive_difficulty
         FROM sw_player_profiles
         WHERE user_id = :user_id
         FOR UPDATE"
    );

    $profileStatement->execute([
        "user_id" => $userId
    ]);

    $profile = $profileStatement->fetch();

    if (!$profile) {

        $pdo->rollBack();

        sendJsonResponse(404, [
            "success" => false,
            "error" => "profile_not_found",
            "message" => "Player profile could not be found."
        ]);
    }

    // Retrieve and lock the player's story progress
    $storyStatement = $pdo->prepare(
        "SELECT
            chapter_number,
            status,
            game_session_id
        FROM sw_story_progress
        WHERE user_id = :user_id
        ORDER BY chapter_number
        FOR UPDATE"
    );

    $storyStatement->execute([
        "user_id" => $userId
    ]);

    $storyProgress = [];
    $completedStoryChapter = null;

    foreach ($storyStatement->fetchAll() as $chapter) {

        $chapterNumber = (int) $chapter["chapter_number"];

        $storyProgress[$chapterNumber] = $chapter;

        if (
            $chapter["game_session_id"] !== null &&
            (int) $chapter["game_session_id"] === $sessionId
        ) {

            $completedStoryChapter = $chapterNumber;
        }
    }

    // Retrieve the game session and original puzzle
    $sessionStatement = $pdo->prepare(
        "SELECT
            gs.session_id,
            gs.puzzle_id,
            gs.status,
            gs.difficulty_mode,
            gs.reset_count,
            gs.assistance_used,
            gs.hints_used,
            gs.previews_used,
            gs.started_at,
            pc.puzzle_mode,
            pc.board_size,
            pc.difficulty,
            pc.initial_board
        FROM sw_game_sessions gs
        INNER JOIN sw_puzzle_configurations pc
            ON gs.puzzle_id = pc.puzzle_id
        WHERE gs.session_id = :session_id
            AND gs.user_id = :user_id
        FOR UPDATE"
    );

    $sessionStatement->execute([
        "session_id" => $sessionId,
        "user_id" => $userId
    ]);

    $gameSession = $sessionStatement->fetch();

    if (!$gameSession) {

        $pdo->rollBack();

        sendJsonResponse(404, [
            "success" => false,
            "error" => "session_not_found",
            "message" => "Game session could not be found."
        ]);
    }

    // Only active puzzles can be completed
    if ($gameSession["status"] !== "playing") {

        $pdo->rollBack();

        sendJsonResponse(409, [
            "success" => false,
            "error" => "invalid_session_status",
            "message" => "Only active puzzles can be completed."
        ]);
    }

    // Validate the linked story chapter
    if ($completedStoryChapter !== null) {

        $storyPuzzleModes = [
            1 => "village",
            2 => "workshop",
            3 => "forest"
        ];

        $currentChapter =
            $storyProgress[$completedStoryChapter];

        if (
            !isset($storyPuzzleModes[$completedStoryChapter]) ||
            $currentChapter["status"] !== "in_progress" ||
            $gameSession["puzzle_mode"] !==
                $storyPuzzleModes[$completedStoryChapter] ||
            (
                $completedStoryChapter > 1 &&
                (
                    $storyProgress[
                        $completedStoryChapter - 1
                    ]["status"] ?? null
                ) !== "completed"
            )
        ) {

            $pdo->rollBack();

            sendJsonResponse(409, [
                "success" => false,
                "error" => "invalid_story_progress",
                "message" => "This story chapter cannot be completed."
            ]);
        }
    }

    // Reject completion requests from previous attempts
    if ((int) $gameSession["reset_count"] !== $resetCount) {

        $pdo->rollBack();

        sendJsonResponse(409, [
            "success" => false,
            "error" => "stale_game_attempt",
            "message" => "This request belongs to a previous puzzle attempt."
        ]);
    }

    // Retrieve the original puzzle configuration
    $boardSize = (int) $gameSession["board_size"];

    $initialBoard = json_decode(
        $gameSession["initial_board"],
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    // Validate the stored puzzle configuration
    if (
        !isValidBoardSize($boardSize) ||
        !isValidBoard($initialBoard, $boardSize) ||
        isBoardSolved($initialBoard, $boardSize)
    ) {

        throw new RuntimeException(
            "Invalid stored puzzle configuration."
        );
    }

    // Replay and verify the player's submitted moves
    if (
        !isValidSolutionPath(
            $initialBoard,
            $moveHistory,
            $boardSize
        )
    ) {

        $pdo->rollBack();

        sendJsonResponse(422, [
            "success" => false,
            "error" => "invalid_solution",
            "message" => "The submitted moves do not solve the puzzle."
        ]);
    }

    // Calculate the verified move count
    $moves = count($moveHistory);

    // Calculate elapsed time using the database clock
    $timeStatement = $pdo->prepare(
        "SELECT TIMESTAMPDIFF(
            SECOND,
            started_at,
            CURRENT_TIMESTAMP
        ) AS elapsed_time
        FROM sw_game_sessions
        WHERE session_id = :session_id"
    );

    $timeStatement->execute([
        "session_id" => $sessionId
    ]);

    $elapsedTime = (int) $timeStatement->fetchColumn();

    if ($elapsedTime < 0 || $elapsedTime > 4294967295) {

        throw new RuntimeException(
            "Invalid game session duration."
        );
    }

    // Save verified puzzle completion
    $completeStatement = $pdo->prepare(
        "UPDATE sw_game_sessions
        SET
            status = 'completed',
            moves = :moves,
            elapsed_time = :elapsed_time,
            ended_at = CURRENT_TIMESTAMP
        WHERE session_id = :session_id
            AND user_id = :user_id
            AND reset_count = :reset_count
            AND status = 'playing'"
    );

    $completeStatement->execute([
        "moves" => $moves,
        "elapsed_time" => $elapsedTime,
        "session_id" => $sessionId,
        "user_id" => $userId,
        "reset_count" => $resetCount
    ]);

    if ($completeStatement->rowCount() !== 1) {

        throw new RuntimeException(
            "Game session could not be completed."
        );
    }

    // Prepare verified completion information
    $completionResult = [
        "sessionId" => $sessionId,
        "puzzleId" => (int) $gameSession["puzzle_id"],
        "puzzleMode" => $gameSession["puzzle_mode"],
        "boardSize" => $boardSize,
        "difficultyMode" => $gameSession["difficulty_mode"],
        "difficulty" => $gameSession["difficulty"],
        "moves" => $moves,
        "elapsedTime" => $elapsedTime,
        "hintsUsed" => (int) $gameSession["hints_used"],
        "previewsUsed" => (int) $gameSession["previews_used"],
        "assistanceUsed" => (bool) $gameSession["assistance_used"],
        "resetCount" => $resetCount,
        "status" => "completed"
    ];

    // Evaluate and persist adaptive difficulty
    $adaptationResult = processAdaptiveDifficulty(
        $pdo,
        $userId,
        $profile["adaptive_difficulty"],
        $completionResult
    );

    // Include adaptation details in the completion result
    $completionResult["adaptation"] = $adaptationResult;

    // Award Magic Stars for the validated completion
    $magicReward = awardCompletionMagicStars(
        $pdo,
        $userId,
        $sessionId
    );

    // Include reward information in the completion result
    $completionResult["magicReward"] = $magicReward;

    // Process Story Mode progression
    $storyResult = null;

    if ($completedStoryChapter !== null) {

        // Mark the current chapter as completed
        $completeChapterStatement = $pdo->prepare(
            "UPDATE sw_story_progress
            SET
                status = 'completed',
                completed_at = CURRENT_TIMESTAMP
            WHERE user_id = :user_id
                AND chapter_number = :chapter_number
                AND game_session_id = :session_id
                AND status = 'in_progress'"
        );

        $completeChapterStatement->execute([
            "user_id" => $userId,
            "chapter_number" => $completedStoryChapter,
            "session_id" => $sessionId
        ]);

        if ($completeChapterStatement->rowCount() !== 1) {

            throw new RuntimeException(
                "Unable to complete the story chapter."
            );
        }

        $nextChapter = null;

        // Unlock the next chapter if one exists
        if ($completedStoryChapter < 3) {

            $nextChapter = $completedStoryChapter + 1;

            $unlockStatement = $pdo->prepare(
                "UPDATE sw_story_progress
                SET
                    status = 'unlocked',
                    unlocked_at = COALESCE(
                        unlocked_at,
                        CURRENT_TIMESTAMP
                    )
                WHERE user_id = :user_id
                    AND chapter_number = :chapter_number
                    AND status = 'locked'"
            );

            $unlockStatement->execute([
                "user_id" => $userId,
                "chapter_number" => $nextChapter
            ]);

            if ($unlockStatement->rowCount() !== 1) {

                throw new RuntimeException(
                    "Unable to unlock the next story chapter."
                );
            }
        }

        $storyResult = [
            "completedChapter" => $completedStoryChapter,
            "nextChapter" => $nextChapter,
            "storyCompleted" => $completedStoryChapter === 3
        ];
    }

    // Include Story Mode progression in the response
    $completionResult["story"] = $storyResult;

    // Award account-bound gifts after all completion records are validated
    $giftResult = awardGiftAchievements(
        $pdo,
        $userId,
        $completionResult
    );

    $completionResult["gifts"] = $giftResult;

    // Permanently save the completed game and rewards
    $pdo->commit();

    // Return the successful completion result
    sendJsonResponse(200, [
        "success" => true,
        "message" => "Puzzle completed successfully.",
        "data" => $completionResult
    ]);

} catch (Throwable $error) {

    if ($pdo !== null && $pdo->inTransaction()) {

        $pdo->rollBack();
    }

    error_log(
        "Complete game error: " . $error->getMessage()
    );

    sendJsonResponse(500, [
        "success" => false,
        "error" => "complete_game_failed",
        "message" => "Unable to save puzzle completion. Please try again."
    ]);

    error_log(
    "Completion API Error: " .
    $error->getMessage() .
    " | File: " . $error->getFile() .
    " | Line: " . $error->getLine()
);
}
