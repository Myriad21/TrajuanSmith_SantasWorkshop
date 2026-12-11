<?php

require_once __DIR__ . "/../includes/api_helpers.php";

requireRequestMethod("POST");

requireAuthenticatedUser();

requireCsrfToken();

sendJsonResponse(410, [
    "success" => false,
    "error" => "deprecated_story_endpoint",
    "message" => "Story sessions are now created through start_game.php."
]);