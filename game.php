<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$isAuthenticated = filter_var(
    $_SESSION["user_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
) !== false;

if ($isAuthenticated && empty($_SESSION["csrf_token"])) {

    $_SESSION["csrf_token"] = bin2hex(
        random_bytes(32)
    );
}

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="authenticated"
    content="<?= $isAuthenticated ? 'true' : 'false' ?>">

    <meta name="csrf-token"
        content="<?= htmlspecialchars(
            $_SESSION["csrf_token"] ?? "",
            ENT_QUOTES,
            "UTF-8"
    ) ?>">

    <title>Santa's Workshop | Play</title>

    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/game.css">
    <link rel="stylesheet" href="css/animations.css">

    <script src="JS/puzzle.js" defer></script>
    <script src="JS/ui.js" defer></script>
    <script src="JS/timer.js" defer></script>
    <script src="JS/effects.js" defer></script>
    <script src="JS/audio.js" defer></script>
    <script src="JS/api.js" defer></script>
    <script src="JS/game.js" defer></script>
</head>

<body>

    <div id="snow-container" aria-hidden="true"></div>


    <header class="game-header">
        <h1>Santa's Workshop</h1>
        <p>Restore the magic of Christmas, one tile at a time.</p>
    </header>

    <main class="game-container">

        <section class="game-settings">
            <h2>Puzzle Settings</h2>

            <label for="puzzle-mode">Puzzle Mode</label>
            <select id="puzzle-mode">
                <option value="village">Christmas Village</option>
                <option value="workshop">Santa's Workshop</option>
                <option value="forest">Enchanted Forest</option>
            </select>

            <label for="board-size">Board Size</label>
            <select id="board-size">
                <option value="3">3 x 3</option>
                <option value="4" selected>4 x 4</option>
                <option value="6">6 x 6</option>
                <option value="8">8 x 8</option>
                <option value="10">10 x 10</option>
            </select>

            <label for="difficulty-mode">Difficulty Mode</label>
            <select id="difficulty-mode">
                <option value="easy">Easy</option>
                <option value="normal">Normal</option>
                <option value="hard">Hard</option>
                <option value="adaptive" selected>Adaptive</option>
            </select>

            <button id="shuffle-button">Shuffle & Play</button>

            <button id="reset-button" disabled>Reset Puzzle</button>

            <button id="abandon-button" disabled>Abandon Puzzle</button>

            <div class="audio-controls">

                <h3>Game Audio</h3>

                <button id="audio-toggle"
                        type="button"
                        aria-pressed="false">
                    Enable Audio
                </button>

                <label for="audio-volume">
                    Volume: <span id="volume-value">40%</span>
                </label>

                <input type="range"
                    id="audio-volume"
                    min="0"
                    max="100"
                    value="40">

                <p id="audio-status" role="status">
                    Audio disabled
                </p>

            </div>
        </section>

        <section class="game-area">
            <h2>Sliding Puzzle</h2>

            <div class="game-stats">
                <div>
                    <span>Time</span>
                    <strong id="timer">00:00</strong>
                </div>

                <div>
                    <span>Moves</span>
                    <strong id="move-count">0</strong>
                </div>

                <div>
                    <span>Difficulty</span>
                    <strong id="difficulty">Easy</strong>
                </div>
            </div>

            <div id="puzzle-board"></div>

            <p id="game-status" role="status">
                Select your settings and study the puzzle before shuffling.
            </p>
        </section>

        <section class="game-assistance">
            <h2>Holiday Magic</h2>

            <p>Magic Stars: <span id="magic-points">0</span></p>

            <button id="hint-button" disabled>Hint</button>
            <button id="preview-button" disabled>Preview Image</button>
        </section>

    </main>

    <dialog id="victory-modal"
            aria-labelledby="victory-title"
            aria-describedby="victory-description">

        <div id="confetti-container" aria-hidden="true"></div>

        <div class="victory-content">

            <div class="victory-icon" aria-hidden="true">
                🏆
            </div>

            <h2 id="victory-title">
                Puzzle Complete!
            </h2>

            <p id="victory-description">
                You've restored a little more Christmas magic!
            </p>

            <div class="victory-stats">

                <div>
                    <span>Completion Time</span>
                    <strong id="victory-time">00:00</strong>
                </div>

                <div>
                    <span>Total Moves</span>
                    <strong id="victory-moves">0</strong>
                </div>

                <div>
                    <span>Difficulty</span>
                    <strong id="victory-difficulty">Easy</strong>
                </div>

            </div>

            <h3 id="victory-mode"></h3>

            <div id="victory-rewards" hidden>

                <p id="victory-magic-reward"></p>

                <p id="victory-magic-balance"></p>

                <p id="victory-performance"></p>

                <p id="victory-adaptation"></p>

                <p id="victory-streak"></p>

            </div>

            <button id="dismiss-victory" type="button" disabled>
                Congratulations!
            </button>

        </div>

    </dialog>

</body>
</html>