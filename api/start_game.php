<?php

require_once __DIR__ . "/../includes/api_helpers.php";
require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/../includes/puzzle_validation.php";
require_once __DIR__ . "/../includes/difficulty_config.php";
require_once __DIR__ . "/../includes/puzzle_generator.php";

requireRequestMethod("POST");

$userId = requireAuthenticatedUser();

requireCsrfToken();

$data = readJsonRequest();

$puzzleMode = $data["puzzleMode"] ?? null;

$boardSize = $data["boardSize"] ?? null;

$difficultyMode = $data["difficultyMode"] ?? null;

$requestedDifficulty = $data["difficulty"] ?? null;

$storyChapter = $data["storyChapter"] ?? null;

$storyPuzzleModes = [
    1 => "village",
    2 => "workshop",
    3 => "forest"
];

$isStoryMode = $storyChapter !== null;

if ($isStoryMode) {

    if (
        !is_int($storyChapter) ||
        !isset($storyPuzzleModes[$storyChapter])
    ) {

        sendJsonResponse(400, [
            "success" => false,
            "error" => "invalid_story_chapter",
            "message" => "Unsupported story chapter."
        ]);
    }

    if ($puzzleMode !== $storyPuzzleModes[$storyChapter]) {

        sendJsonResponse(400, [
            "success" => false,
            "error" => "invalid_story_puzzle_mode",
            "message" => "The puzzle does not match this story chapter."
        ]);
    }
}

if (!isValidPuzzleMode($puzzleMode)) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_puzzle_mode",
        "message" => "Unsupported puzzle mode."
    ]);
}

if (!isValidBoardSize($boardSize)) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_board_size",
        "message" => "Unsupported board size."
    ]);
}

if (!isValidDifficultyMode($difficultyMode)) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_difficulty_mode",
        "message" => "Unsupported difficulty mode."
    ]);
}

if (
    $difficultyMode === "manual" &&
    !isValidDifficulty($requestedDifficulty)
) {

    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_difficulty",
        "message" => "Unsupported difficulty level."
    ]);
}

$pdo = null;

try {

    $pdo = getDatabaseConnection();

    $pdo->beginTransaction();

    $profileStatement = $pdo->prepare(
        "SELECT user_id, adaptive_difficulty, magic_stars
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

    // Validate Story Mode progression
    if ($isStoryMode) {

        $storyStatement = $pdo->prepare(
            "SELECT chapter_number, status, game_session_id
            FROM sw_story_progress
            WHERE user_id = :user_id
            ORDER BY chapter_number
            FOR UPDATE"
        );

        $storyStatement->execute([
            "user_id" => $userId
        ]);

        $storyProgress = [];

        foreach ($storyStatement->fetchAll() as $chapter) {

            $storyProgress[
                (int) $chapter["chapter_number"]
            ] = $chapter;
        }

        $currentChapter =
            $storyProgress[$storyChapter] ?? null;

        if (!$currentChapter) {

            $pdo->rollBack();

            sendJsonResponse(404, [
                "success" => false,
                "error" => "story_progress_not_found",
                "message" => "Story progress could not be found."
            ]);
        }

        if (
            $currentChapter["status"] === "locked" ||
            (
                $storyChapter > 1 &&
                (
                    $storyProgress[$storyChapter - 1]["status"]
                    ?? null
                ) !== "completed"
            )
        ) {

            $pdo->rollBack();

            sendJsonResponse(403, [
                "success" => false,
                "error" => "story_chapter_locked",
                "message" => "Complete the previous chapter first."
            ]);
        }

        if ($currentChapter["status"] === "completed") {

            $pdo->rollBack();

            sendJsonResponse(409, [
                "success" => false,
                "error" => "story_chapter_completed",
                "message" => "This story chapter is already completed."
            ]);
        }

        // Handle a previously linked story session
        if ($currentChapter["game_session_id"] !== null) {

            $previousSessionId =
                (int) $currentChapter["game_session_id"];

            $previousSessionStatement = $pdo->prepare(
                "SELECT status
                FROM sw_game_sessions
                WHERE session_id = :session_id
                    AND user_id = :user_id
                FOR UPDATE"
            );

            $previousSessionStatement->execute([
                "session_id" => $previousSessionId,
                "user_id" => $userId
            ]);

            $previousStatus =
                $previousSessionStatement->fetchColumn();

            if ($previousStatus === false) {

                throw new RuntimeException(
                    "Invalid linked story session."
                );
            }

            if ($previousStatus === "completed") {

                $pdo->rollBack();

                sendJsonResponse(409, [
                    "success" => false,
                    "error" => "story_completion_pending",
                    "message" => "Return to your profile to update story progress."
                ]);
            }

            if ($previousStatus === "playing") {

                $abandonStatement = $pdo->prepare(
                    "UPDATE sw_game_sessions
                    SET
                        status = 'abandoned',
                        ended_at = CURRENT_TIMESTAMP
                    WHERE session_id = :session_id
                        AND user_id = :user_id
                        AND status = 'playing'"
                );

                $abandonStatement->execute([
                    "session_id" => $previousSessionId,
                    "user_id" => $userId
                ]);

                if ($abandonStatement->rowCount() !== 1) {

                    throw new RuntimeException(
                        "Unable to replace the previous story session."
                    );
                }
            }
        }
    }

    // Determine the player's actual difficulty
    if ($difficultyMode === "adaptive") {

        $difficulty = $profile["adaptive_difficulty"];

    } else {

        $difficulty = $requestedDifficulty;
    }

    $difficultyConfig = getDifficultyConfig($difficulty);

    if ($difficultyConfig === null) {

        throw new RuntimeException(
            "Invalid stored difficulty configuration."
        );
    }

    $shuffleCount = getShuffleCount(
        $boardSize,
        $difficulty
    );

    $hintLimit = $difficultyConfig["hintLimit"];

    $previewLimit = $difficultyConfig["previewLimit"];

    $magicStars = (int) $profile["magic_stars"];

    // Generate the authoritative puzzle configuration
    $puzzle = shuffleBoard(
        $boardSize,
        $shuffleCount
    );

    $initialBoard = $puzzle["board"];

    $solutionPath = $puzzle["solutionPath"];

    // Verify the generated puzzle before storing it
    if (
        !isValidSolutionPath(
            $initialBoard,
            $solutionPath,
            $boardSize
        )
    ) {
        throw new RuntimeException(
            "Generated puzzle failed validation."
        );
    }

    // Store the puzzle configuration
    $puzzleStatement = $pdo->prepare(
        "INSERT INTO sw_puzzle_configurations (
            puzzle_mode,
            board_size,
            difficulty,
            initial_board,
            solution_path,
            shuffle_count
        ) VALUES (
            :puzzle_mode,
            :board_size,
            :difficulty,
            :initial_board,
            :solution_path,
            :shuffle_count
        )"
    );

    $puzzleStatement->execute([
        "puzzle_mode" => $puzzleMode,
        "board_size" => $boardSize,
        "difficulty" => $difficulty,
        "initial_board" => json_encode(
            $initialBoard,
            JSON_THROW_ON_ERROR
        ),
        "solution_path" => json_encode(
            $solutionPath,
            JSON_THROW_ON_ERROR
        ),
        "shuffle_count" => $shuffleCount
    ]);

    $puzzleId = (int) $pdo->lastInsertId();

    // Create the associated game session
    $sessionStatement = $pdo->prepare(
        "INSERT INTO sw_game_sessions (
            user_id,
            puzzle_id,
            difficulty_mode,
            status,
            hint_limit,
            preview_limit
        ) VALUES (
            :user_id,
            :puzzle_id,
            :difficulty_mode,
            'playing',
            :hint_limit,
            :preview_limit
        )"
    );

    $sessionStatement->execute([
        "user_id" => $userId,
        "puzzle_id" => $puzzleId,
        "difficulty_mode" => $difficultyMode,
        "hint_limit" => $hintLimit,
        "preview_limit" => $previewLimit
    ]);

    $sessionId = (int) $pdo->lastInsertId();

    $sessionId = (int) $pdo->lastInsertId();

    // Link the new session to its story chapter
    if ($isStoryMode) {

        $linkStatement = $pdo->prepare(
            "UPDATE sw_story_progress
            SET
                status = 'in_progress',
                game_session_id = :session_id,
                unlocked_at = COALESCE(
                    unlocked_at,
                    CURRENT_TIMESTAMP
                )
            WHERE user_id = :user_id
                AND chapter_number = :chapter_number"
        );

        $linkStatement->execute([
            "session_id" => $sessionId,
            "user_id" => $userId,
            "chapter_number" => $storyChapter
        ]);

        if ($linkStatement->rowCount() !== 1) {

            throw new RuntimeException(
                "Unable to link the story puzzle session."
            );
        }
    }

    // Permanently save all database records
    $pdo->commit();

    // Return the newly created game session
    sendJsonResponse(201, [
        "success" => true,
        "message" => "Game session created successfully.",
        "data" => [
            "sessionId" => $sessionId,
            "puzzleId" => $puzzleId,
            "isStoryMode" => $isStoryMode,
            "storyChapter" => $storyChapter,
            "puzzleMode" => $puzzleMode,
            "boardSize" => $boardSize,
            "difficultyMode" => $difficultyMode,
            "difficulty" => $difficulty,
            "board" => $initialBoard,
            "shuffleCount" => $shuffleCount,
            "hintLimit" => $hintLimit,
            "previewLimit" => $previewLimit,
            "hintsUsed" => 0,
            "previewsUsed" => 0,
            "magicStars" => $magicStars,
            "status" => "playing"
        ]
    ]);

} catch (DatabaseUnavailableException $error) {

    error_log(
        "Database unavailable: " . $error->getMessage()
    );

    sendJsonResponse(503, [
        "success" => false,
        "error" => "database_unavailable",
        "message" => "Database connection is temporarily unavailable."
    ]);

} catch (Throwable $error) {

    if ($pdo !== null && $pdo->inTransaction()) {

        $pdo->rollBack();
    }

    error_log(
        "Start game error: " . $error->getMessage()
    );

    sendJsonResponse(500, [
        "success" => false,
        "error" => "start_game_failed",
        "message" => "Unable to start the puzzle. Please try again."
    ]);
}
