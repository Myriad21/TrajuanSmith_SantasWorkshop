<?php
session_start();

require_once __DIR__ . '/includes/auth_validation.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/leaderboard_repository.php';

$initialRows = [];
$initialError = '';

try {
    $database = getDatabaseConnection();
    $initialRows = getLeaderboardRows($database);
} catch (PDOException $exception) {
    error_log('Leaderboard database error: ' . $exception->getMessage());
    $initialError = 'The leaderboard is temporarily unavailable.';
} catch (RuntimeException $exception) {
    error_log('Leaderboard configuration error: ' . $exception->getMessage());
    $initialError = 'The leaderboard is temporarily unavailable.';
}

function formatLeaderboardTime(int $totalSeconds): string
{
    $hours = intdiv($totalSeconds, 3600);
    $minutes = intdiv($totalSeconds % 3600, 60);
    $seconds = $totalSeconds % 60;

    if ($hours > 0) {
        return sprintf('%d:%02d:%02d', $hours, $minutes, $seconds);
    }

    return sprintf('%02d:%02d', $minutes, $seconds);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Santa's Workshop public Nice List leaderboard">
    <title>Nice List - Santa's Workshop</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/leaderboard.css">
    <script src="JS/auth.js" defer></script>
    <script src="JS/leaderboard.js" defer></script>
</head>
<body class="leaderboard-page">
    <header class="site-header">
        <nav class="site-nav" aria-label="Main navigation">
            <a href="index.php" class="site-logo">Santa's Workshop</a>

            <ul class="nav-links">
                <li><a href="game.php">Game</a></li>
                <li><a href="leaderboard.php" aria-current="page">Leaderboard</a></li>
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
                    <?php if (isAuthenticated()): ?>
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

    <main class="leaderboard-main">
        <section class="leaderboard-panel" aria-labelledby="leaderboard-heading">
            <div class="leaderboard-heading-row">
                <div>
                    <p class="leaderboard-eyebrow">Official North Pole rankings</p>
                    <h1 id="leaderboard-heading">Nice List</h1>
                </div>

                <div class="leaderboard-filters" aria-label="Leaderboard filters">
                    <label class="leaderboard-filter" for="board-size-filter">
                        Board size
                        <select id="board-size-filter" name="boardSize">
                            <option value="all">All board sizes</option>
                            <option value="3">3x3</option>
                            <option value="4">4x4</option>
                            <option value="6">6x6</option>
                            <option value="8">8x8</option>
                            <option value="10">10x10</option>
                        </select>
                    </label>

                    <label class="leaderboard-filter" for="difficulty-filter">
                        Difficulty
                        <select id="difficulty-filter" name="difficulty">
                            <option value="all">All difficulties</option>
                            <option value="easy">Easy</option>
                            <option value="normal">Normal</option>
                            <option value="hard">Hard</option>
                        </select>
                    </label>

                    <label class="leaderboard-filter" for="assistance-filter">
                        Assistance
                        <select id="assistance-filter" name="assistance">
                            <option value="all">All results</option>
                            <option value="assisted">Assisted</option>
                            <option value="unassisted">Unassisted</option>
                        </select>
                    </label>
                </div>
            </div>

            <p
                class="leaderboard-status"
                id="leaderboard-status"
                role="status"
                aria-live="polite"
            >
                <?= htmlspecialchars(
                    $initialError !== ''
                        ? $initialError
                        : (count($initialRows) === 1
                            ? '1 player ranked.'
                            : count($initialRows) . ' players ranked.'),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

            <div class="leaderboard-table-wrap">
                <table class="leaderboard-table">
                    <thead>
                        <tr>
                            <th scope="col">Rank</th>
                            <th scope="col">Player</th>
                            <th scope="col">Fastest time</th>
                            <th scope="col">Fewest moves</th>
                            <th scope="col">Games played</th>
                        </tr>
                    </thead>
                    <tbody id="leaderboard-table-body">
                        <?php if ($initialError !== ''): ?>
                            <tr class="leaderboard-empty-row">
                                <td colspan="5"><?= htmlspecialchars($initialError, ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php elseif ($initialRows === []): ?>
                            <tr class="leaderboard-empty-row">
                                <td colspan="5">No completed puzzles yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($initialRows as $index => $row): ?>
                                <?php $rank = $index + 1; ?>
                                <tr class="<?= $rank <= 3 ? 'leaderboard-top-three' : '' ?>">
                                    <td>
                                        <span class="leaderboard-rank"><?= $rank ?></span>
                                        <?php if ($rank === 1): ?>
                                            <span class="leaderboard-medal" aria-label="Gold medal">&#129351;</span>
                                        <?php elseif ($rank === 2): ?>
                                            <span class="leaderboard-medal" aria-label="Silver medal">&#129352;</span>
                                        <?php elseif ($rank === 3): ?>
                                            <span class="leaderboard-medal" aria-label="Bronze medal">&#129353;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['displayName'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= formatLeaderboardTime($row['fastestElapsedTime']) ?></td>
                                    <td><?= $row['fastestMoves'] ?></td>
                                    <td><?= $row['gamesPlayed'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 Santa's Workshop. All rights reserved.</p>
    </footer>
</body>
</html>
