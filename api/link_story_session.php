<?php

require_once __DIR__ . "/../includes/api_helpers.php";
require_once __DIR__ . "/../includes/database.php";

requireRequestMethod("POST");

$userId = requireAuthenticatedUser();

requireCsrfToken();

$data = readJsonRequest();
$chapterNumber = $data["chapter"] ?? null;
$sessionId = $data["sessionId"] ?? null;

if (
    !is_int($chapterNumber) ||
    $chapterNumber < 1 ||
    $chapterNumber > 3
) {
    sendJsonResponse(400, [
        "success" => false,
        "error" => "invalid_story_chapter",
        "message" => "Unsupported story chapter."
    ]);
}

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

$puzzleModes = [
    1 => "village",
    2 => "workshop",
    3 => "forest"
];
$pdo = null;

try {
    $pdo = getDatabaseConnection();
    $pdo->beginTransaction();

    $progressStatement = $pdo->prepare(
        "SELECT status, game_session_id
         FROM sw_story_progress
         WHERE user_id = :user_id
            AND chapter_number = :chapter_number
         FOR UPDATE"
    );
    $progressStatement->execute([
        "user_id" => $userId,
        "chapter_number" => $chapterNumber
    ]);
    $progress = $progressStatement->fetch();

    if (!$progress) {
        $pdo->rollBack();

        sendJsonResponse(404, [
            "success" => false,
            "error" => "story_progress_not_found",
            "message" => "Story progress could not be found."
        ]);
    }

    if ($chapterNumber > 1) {
        $previousChapterStatement = $pdo->prepare(
            "SELECT status
             FROM sw_story_progress
             WHERE user_id = :user_id
                AND chapter_number = :chapter_number
             FOR UPDATE"
        );
        $previousChapterStatement->execute([
            "user_id" => $userId,
            "chapter_number" => $chapterNumber - 1
        ]);

        if ($previousChapterStatement->fetchColumn() !== "completed") {
            $pdo->rollBack();

            sendJsonResponse(403, [
                "success" => false,
                "error" => "story_chapter_locked",
                "message" => "Complete the previous chapter first."
            ]);
        }
    }

    if ($progress["status"] === "locked") {
        $pdo->rollBack();

        sendJsonResponse(403, [
            "success" => false,
            "error" => "story_chapter_locked",
            "message" => "Complete the previous chapter first."
        ]);
    }

    $sessionStatement = $pdo->prepare(
        "SELECT
            gs.status,
            gs.difficulty_mode,
            pc.puzzle_mode,
            pc.board_size
         FROM sw_game_sessions gs
         INNER JOIN sw_puzzle_configurations pc
            ON pc.puzzle_id = gs.puzzle_id
         WHERE gs.session_id = :session_id
            AND gs.user_id = :user_id
         FOR UPDATE"
    );
    $sessionStatement->execute([
        "session_id" => $sessionId,
        "user_id" => $userId
    ]);
    $session = $sessionStatement->fetch();

    if (!$session) {
        $pdo->rollBack();

        sendJsonResponse(404, [
            "success" => false,
            "error" => "session_not_found",
            "message" => "Game session could not be found."
        ]);
    }

    if (
        $session["status"] !== "playing" ||
        $session["puzzle_mode"] !== $puzzleModes[$chapterNumber] ||
        (int) $session["board_size"] !== 4 ||
        $session["difficulty_mode"] !== "adaptive"
    ) {
        $pdo->rollBack();

        sendJsonResponse(409, [
            "success" => false,
            "error" => "invalid_story_session",
            "message" => "The game session does not match this story chapter."
        ]);
    }

    if (
        $progress["status"] === "in_progress" &&
        (int) $progress["game_session_id"] !== $sessionId
    ) {
        $activeSessionStatement = $pdo->prepare(
            "SELECT status
             FROM sw_game_sessions
             WHERE session_id = :session_id
                AND user_id = :user_id"
        );
        $activeSessionStatement->execute([
            "session_id" => $progress["game_session_id"],
            "user_id" => $userId
        ]);

        if ($activeSessionStatement->fetchColumn() === "playing") {
            $pdo->rollBack();

            sendJsonResponse(409, [
                "success" => false,
                "error" => "story_session_in_progress",
                "message" => "Continue your current story puzzle before starting another."
            ]);
        }
    }

    $nextStatus = $progress["status"] === "completed"
        ? "completed"
        : "in_progress";
    $linkStatement = $pdo->prepare(
        "UPDATE sw_story_progress
         SET
            status = :status,
            game_session_id = :session_id,
            unlocked_at = COALESCE(unlocked_at, CURRENT_TIMESTAMP)
         WHERE user_id = :user_id
            AND chapter_number = :chapter_number"
    );
    $linkStatement->execute([
        "status" => $nextStatus,
        "session_id" => $sessionId,
        "user_id" => $userId,
        "chapter_number" => $chapterNumber
    ]);

    $pdo->commit();

    sendJsonResponse(200, [
        "success" => true,
        "message" => "Story puzzle linked successfully.",
        "data" => [
            "chapter" => $chapterNumber,
            "sessionId" => $sessionId,
            "status" => $nextStatus
        ]
    ]);
} catch (Throwable $error) {
    if ($pdo !== null && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Link story session error: " . $error->getMessage());

    sendJsonResponse(500, [
        "success" => false,
        "error" => "link_story_session_failed",
        "message" => "Unable to save story progress. Please try again."
    ]);
}
