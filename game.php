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
    <link rel="stylesheet" href="css/game.css?v=<?= filemtime(__DIR__ . '/css/game.css') ?>">
    <link rel="stylesheet" href="css/animations.css">

    <script src="JS/theme.js?v=2" defer></script>
    <script src="JS/puzzle.js" defer></script>
    <script src="JS/ui.js?v=story-victory-1" defer></script>
    <script src="JS/timer.js" defer></script>
    <script src="JS/effects.js" defer></script>
    <script src="JS/audio.js" defer></script>
    <script src="JS/api.js?v=2" defer></script>
    <script src="JS/auth.js" defer></script>
    <script src="JS/game.js?v=festive-theme-2" defer></script>
</head>

<body class="game-page">

    <div id="snow-container" aria-hidden="true"></div>


    <header class="site-header">
        <nav class="site-nav" aria-label="Main navigation">
            <a href="index.php" class="site-logo">
                Santa's Workshop
            </a>

            <ul class="nav-links">
                <li>
                    <a href="game.php" aria-current="page">Game</a>
                </li>
                <li><a href="leaderboard.php">Leaderboard</a></li>
            </ul>

            <div class="profile-menu">
                <button
                    type="button"
                    class="profile-menu-button"
                    id="profile-menu-button"
                    aria-expanded="false"
                    aria-controls="profile-menu-dropdown"
                    aria-label="Open account menu"
                >
                    <img
                        src="assets/images/profile.png"
                        alt=""
                        width="44"
                        height="44"
                    >
                </button>

                <div
                    class="profile-menu-dropdown"
                    id="profile-menu-dropdown"
                    hidden
                >
                    <?php if ($isAuthenticated): ?>
                        <a href="profile.php">Profile</a>
                        <a href="logout.php">Logout</a>
                    <?php else: ?>
                        <a href="register.php">Register</a>
                        <a href="login.php">Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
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

            <div id="connection-warning" role="status" hidden>
                <strong>Visit-Only Mode</strong>
                <p>
                    Database connection unavailable.
                    Progress, rewards and scores will not be saved.
                </p>
            </div>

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

            <div class="puzzle-board-wrapper">

                <div id="puzzle-board"></div>

                <div id="picture-preview-overlay" hidden>

                    <img id="picture-preview-image"
                        alt="Completed puzzle picture">

                    <div class="picture-preview-info">

                        <strong>Picture Preview</strong>

                        <p>
                            Returning to puzzle in
                            <span id="preview-countdown">5</span>
                            seconds
                        </p>

                        <div class="preview-progress-track">
                            <div id="preview-progress-bar"></div>
                        </div>

                    </div>

                </div>

            </div>

            <p id="game-status" role="status">
                Select your settings and study the puzzle before shuffling.
            </p>
        </section>

        <section class="game-assistance">
            <h2>Holiday Magic</h2>

            <div class="magic-balance">
                <span class="magic-balance-label">
                    Your Magic Stars
                </span>

                <div class="magic-balance-value">
                    <span class="magic-star-icon" aria-hidden="true">⭐</span>

                    <strong id="magic-points" aria-live="polite">0</strong>
                </div>

                <p>Earn 2 stars per completed puzzle.</p>
            </div>

            <div class="magic-power-up">

                <button id="hint-button"
                        class="magic-button"
                        type="button"
                        aria-describedby="hint-description hint-remaining"
                        disabled>

                    <svg class="magic-button-icon"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true">

                        <path d="M9 18h6"/>
                        <path d="M10 22h4"/>
                        <path d="M12 2a7 7 0 0 0-4 13c1 .8 1 1.5 1 2h6c0-.5 0-1.2 1-2a7 7 0 0 0-4-13z"/>

                    </svg>

                    <span class="magic-button-content">
                        <strong>Magic Hint</strong>
                        <span class="magic-cost">⭐ 2 Stars</span>
                    </span>

                </button>

                <p id="hint-description" class="magic-description">
                    Highlight the recommended tile for 5 seconds.
                </p>

                <div class="magic-allowance">
                    <span>Hints remaining</span>
                    <strong id="hint-remaining">0 / 0</strong>
                </div>

                <div id="hint-allowance-bar"
                    class="magic-allowance-bar"
                    aria-hidden="true">
                </div>

            </div>

            <div class="magic-power-up">

                <button id="preview-button"
                        class="magic-button"
                        type="button"
                        aria-describedby="preview-description preview-remaining"
                        disabled>

                    <svg class="magic-button-icon"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true">

                        <rect x="3" y="3" width="18" height="18" rx="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <path d="m21 15-5-5L5 21"/>

                    </svg>

                    <span class="magic-button-content">
                        <strong>Picture Preview</strong>
                        <span class="magic-cost">⭐ 1 Star</span>
                    </span>

                </button>

                <p id="preview-description" class="magic-description">
                    View the completed picture for 5 seconds.
                </p>

                <div class="magic-allowance">
                    <span>Previews remaining</span>
                    <strong id="preview-remaining">0 / 0</strong>
                </div>

                <div id="preview-allowance-bar"
                    class="magic-allowance-bar"
                    aria-hidden="true">
                </div>

            </div>

            <p id="magic-status" role="status">
                Start a puzzle to use your Christmas magic.
            </p>

        </section>

    </main>

    <dialog id="victory-modal"
            aria-labelledby="victory-title"
            aria-describedby="victory-description">

        <div id="confetti-container" aria-hidden="true"></div>

        <!-- Gift achievement notifications -->
        <div id="achievement-notifications"
            role="status"
            aria-live="polite"
            aria-atomic="false">
        </div>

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

    <footer class="site-footer">
        <p>&copy; 2026 Santa's Workshop. All rights reserved.</p>
    </footer>

</body>
</html>