<?php
session_start();

require_once __DIR__ . '/includes/auth_validation.php';
require_once __DIR__ . '/includes/database.php';

requireAuthentication('login.php');

$userId = (int) $_SESSION['user_id'];
$username = (string) ($_SESSION['username'] ?? '');
$csrfToken = createCsrfToken();
$profile = null;
$profileError = '';
$profileStatus = '';
$gameSessions = [];
$storyProgress = [
    1 => 'unlocked',
    2 => 'locked',
    3 => 'locked'
];
$storySessionIds = [];

try {
    $database = getDatabaseConnection();

    // Keep existing accounts compatible while profile support is deployed.
    $ensureProfile = $database->prepare(
        "INSERT IGNORE INTO sw_player_profiles (
            user_id,
            display_name,
            magic_stars,
            adaptive_difficulty
         ) VALUES (?, ?, 0, 'easy')"
    );
    $ensureProfile->execute([$userId, $username]);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validateCsrfToken($_POST['csrf_token'] ?? null)) {
            $profileError = 'Your session has expired. Refresh the page and try again.';
        } else {
            $displayName = sanitizeTextInput(
                (string) ($_POST['display_name'] ?? '')
            );

            if (
                strlen($displayName) < 1 ||
                strlen($displayName) > 50 ||
                !preg_match('/\A[A-Za-z0-9][A-Za-z0-9 _\'-]{0,49}\z/', $displayName)
            ) {
                $profileError =
                    'Use 1-50 letters, numbers, spaces, underscores, apostrophes, or hyphens.';
            } else {
                $updateProfile = $database->prepare(
                    'UPDATE sw_player_profiles
                     SET display_name = ?
                     WHERE user_id = ?'
                );
                $updateProfile->execute([$displayName, $userId]);
                $profileStatus = 'Display name saved.';
            }
        }
    }

    $profileStatement = $database->prepare(
        'SELECT display_name, magic_stars, adaptive_difficulty
         FROM sw_player_profiles
         WHERE user_id = ?
         LIMIT 1'
    );
    $profileStatement->execute([$userId]);
    $profile = $profileStatement->fetch();

    $gameSessions = [];
    $gameSessionStatement = $database->prepare(
        'SELECT
            gs.status,
            gs.elapsed_time,
            gs.started_at,
            gs.assistance_used,
            gs.hints_used,
            gs.previews_used,
            pc.puzzle_mode,
            pc.board_size,
            pc.difficulty
         FROM sw_game_sessions gs
         INNER JOIN sw_puzzle_configurations pc
            ON pc.puzzle_id = gs.puzzle_id
         WHERE gs.user_id = ?
         ORDER BY gs.started_at DESC, gs.session_id DESC'
    );
    $gameSessionStatement->execute([$userId]);

    foreach ($gameSessionStatement->fetchAll() as $gameSession) {
        $gameSessions[] = [
            'status' => (string) $gameSession['status'],
            'elapsed_time' => (int) $gameSession['elapsed_time'],
            'started_at' => (string) $gameSession['started_at'],
            'puzzle_mode' => (string) $gameSession['puzzle_mode'],
            'board_size' => (int) $gameSession['board_size'],
            'difficulty' => (string) $gameSession['difficulty'],
            'assistance_used' =>
                (bool) $gameSession['assistance_used'] ||
                (int) $gameSession['hints_used'] > 0 ||
                (int) $gameSession['previews_used'] > 0
        ];
    }

    $earnedGiftKeys = [];
    $giftInventoryAvailable = true;
    try {
        $giftStatement = $database->prepare(
            'SELECT gift_key
             FROM sw_gift_achievements
             WHERE user_id = ?
             ORDER BY gift_key, earned_at'
        );
        $giftStatement->execute([$userId]);

        foreach ($giftStatement->fetchAll() as $gift) {
            $earnedGiftKeys[(string) $gift['gift_key']] = true;
        }
    } catch (PDOException $exception) {
        // The inventory remains locked until the gift table is deployed.
        $earnedGiftKeys = [];
        $giftInventoryAvailable = false;

        error_log(
            "Gift inventory error: " . $exception->getMessage()
        );
    }

    $database->beginTransaction();

    try {
        $ensureStoryProgress = $database->prepare(
            "INSERT IGNORE INTO sw_story_progress (
                user_id,
                chapter_number,
                status,
                unlocked_at
             ) VALUES (?, ?, ?, IF(? = 'unlocked', CURRENT_TIMESTAMP, NULL))"
        );

        for ($chapter = 1; $chapter <= 3; $chapter++) {
            $initialStatus = $chapter === 1 ? 'unlocked' : 'locked';
            $ensureStoryProgress->execute([
                $userId,
                $chapter,
                $initialStatus,
                $initialStatus
            ]);
        }

        $progressStatement = $database->prepare(
            'SELECT
                chapter_number,
                status,
                game_session_id
             FROM sw_story_progress
             WHERE user_id = ?
             ORDER BY chapter_number'
        );

        $progressStatement->execute([$userId]);

        foreach ($progressStatement->fetchAll() as $progressRow) {
            $chapter = (int) $progressRow['chapter_number'];

            $storyProgress[$chapter] = (string) $progressRow['status'];

            $storySessionIds[$chapter] =
                $progressRow['game_session_id'] === null
                    ? null
                    : (int) $progressRow['game_session_id'];
        }

        $database->commit();
    } catch (PDOException $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }

        throw $exception;
    }
} catch (PDOException $exception) {
    $profileError = 'Profile information is currently unavailable.';
} catch (RuntimeException $exception) {
    $profileError = 'Profile information is currently unavailable.';
}

$displayName = $profile
    ? (string) $profile['display_name']
    : $username;
$magicStars = $profile
    ? (int) $profile['magic_stars']
    : 0;
$storyChapters = [
    [
        'number' => 1,
        'title' => 'The Missing Presents',
        'mode' => 'village',
        'story' => "It was Christmas Eve in the North Pole, and everything was almost ready for Santa's big journey around the world. The elves had finished wrapping thousands of presents, the reindeer were preparing for takeoff, and Santa was checking his famous Naughty and Nice List. But just as the final preparations were underway, disaster struck! A large number of Christmas presents had mysteriously disappeared from the storage area. Without the presents, Santa wouldn't be able to deliver gifts to children around the world. Santa asks for your help investigating the strange disappearance. Your journey begins in the beautiful Christmas Village, where clues may reveal what happened to the missing presents. Explore the snowy village and piece together the puzzle to uncover the mystery. Can you help Santa find the missing presents before Christmas Eve is ruined?"
    ],
    [
        'number' => 2,
        'title' => 'Trouble at the Workshop',
        'mode' => 'workshop',
        'story' => "With the missing presents finally recovered, Santa and the elves return to the workshop to prepare for Christmas. However, another problem quickly appears! The gift-making machines have suddenly stopped working, and some have even started producing strange and broken toys. The elves are worried because there isn't enough time to make all the remaining presents before Santa's departure. Something has caused the workshop machines to malfunction, and Christmas is running out of time. Santa asks you to step in once again and help the elves repair their machines. By completing the sliding puzzle, you will help restore the workshop and get the gift-making equipment working again. The elves are counting on you to bring the workshop back to life. With teamwork, determination, and a little Christmas magic, you might just get everything ready in time!"
    ],
    [
        'number' => 3,
        'title' => 'The Enchanted Forest',
        'mode' => 'forest',
        'story' => "With the workshop working again and the presents ready, Santa prepares his sleigh for the big journey. But suddenly, he discovers that the Christmas magic powering his sleigh is disappearing! Without this magic, the reindeer won't be able to fly, and Santa won't be able to deliver the presents. Santa learns that the missing magic can be found deep inside the Enchanted Forest, where glowing lights illuminate the snowy trees and a mysterious frozen stream flows through the woods. A friendly reindeer has been spotted wandering through the forest, and Santa believes it may know where the Christmas magic is hidden. Your final adventure begins as you enter the beautiful Enchanted Forest. Follow the glowing lights, find the magical energy, and help the reindeer recover the missing Christmas magic. Complete the puzzle to restore the forest's enchantment and bring the magic back to Santa's sleigh. This is your final challenge, and Christmas is depending on you!"
    ]
];
$storyEnding =
    'You did it! The missing presents have been recovered, the workshop machines are working again, and the Christmas magic has returned to the Enchanted Forest. The friendly reindeer is reunited with Santa, and the magical energy has restored the power of his sleigh. Back at the North Pole, the elves celebrate as they load the presents onto the sleigh. Everything is finally ready for Christmas Eve! Santa thanks you for your bravery and hard work. With the reindeer leading the way, Santa takes off into the beautiful night sky to deliver presents to children all around the world. The Christmas Village shines brightly, the workshop is filled with joy, and the Enchanted Forest glows with magic once again. Thanks to you, Christmas has been saved! Santa leaves you with one final message: "The greatest Christmas magic comes from helping others and bringing happiness to the world. Merry Christmas!"';
$storyComplete = $storyProgress[1] === 'completed'
    && $storyProgress[2] === 'completed'
    && $storyProgress[3] === 'completed';

$totalGameCount = count($gameSessions);
$completedGameCount = 0;
$abandonedGameCount = 0;
$endedElapsedTotal = 0;
$endedGameCount = 0;

foreach ($gameSessions as $gameSession) {
    if ($gameSession['status'] === 'completed') {
        $completedGameCount++;
    }
    if ($gameSession['status'] === 'abandoned') {
        $abandonedGameCount++;
    }

    if ($gameSession['status'] !== 'playing') {
        $endedElapsedTotal += $gameSession['elapsed_time'];
        $endedGameCount++;
    }
}

$completionRate = $totalGameCount > 0
    ? ($completedGameCount / $totalGameCount) * 100
    : 0;
$averageElapsedTime = $endedGameCount > 0
    ? (int) round($endedElapsedTotal / $endedGameCount)
    : null;

function formatProfileElapsedTime(int $elapsedSeconds): string
{
    $hours = intdiv($elapsedSeconds, 3600);
    $minutes = intdiv($elapsedSeconds % 3600, 60);
    $seconds = $elapsedSeconds % 60;

    if ($hours > 0) {
        return sprintf('%d:%02d:%02d', $hours, $minutes, $seconds);
    }

    return sprintf('%02d:%02d', $minutes, $seconds);
}

$rewardFiles = glob(
    __DIR__ . '/assets/images/rewards/*.{png,jpg,jpeg}',
    GLOB_BRACE
) ?: [];
sort($rewardFiles, SORT_STRING);

$giftRequirements = [
    'candy' =>
        'Complete your first puzzle.',

    'christmas-tree' =>
        'Complete a puzzle in all three puzzle modes.',

    'grinch' =>
        'Complete a Hard puzzle with a board size of 6x6 or larger.',

    'reindeer' =>
        'Successfully complete 10 puzzles.',

    'scrooge' =>
        'Complete a Normal or Hard puzzle without using Holiday Magic.',

    'sleigh' =>
        'Complete all three Story Mode chapters.'
];

$giftItems = [];
foreach ($rewardFiles as $rewardFile) {
    $filename = basename($rewardFile);
    $giftKey = pathinfo($filename, PATHINFO_FILENAME);

    if (strtolower($giftKey) === 'star') {
        continue;
    }

    $giftItems[] = [
        'key' => $giftKey,
        'label' => ucwords(str_replace('-', ' ', $giftKey)),
        'src' => 'assets/images/rewards/' . rawurlencode($filename)
    ];
}

$hour = (int) date('G');
$isNight = $hour < 6 || $hour >= 18;
$themeClass = $isNight ? 'profile-night' : 'profile-day';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Santa's Workshop player profile">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title>Profile - Santa's Workshop</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/profile.css">
    <script src="JS/auth.js" defer></script>
    <script src="JS/api.js" defer></script>
    <script src="JS/theme.js?v=2" defer></script>
    <script src="JS/profile.js?v=2" defer></script>
</head>
<body class="profile-page <?= $themeClass ?>">
    <header class="site-header">
        <nav class="site-nav" aria-label="Main navigation">
            <a href="index.php" class="site-logo">
                Santa's Workshop
            </a>

            <ul class="nav-links">
                <li><a href="game.php">Game</a></li>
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
                    <a href="profile.php" aria-current="page">Profile</a>
                    <a href="logout.php">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="profile-main">
        <div class="profile-grid">
            <section class="profile-panel welcome-panel" aria-labelledby="welcome-heading">
                <div class="welcome-heading-row">
                    <h1 id="welcome-heading">
                        Welcome to the North Pole,
                        <span id="profile-display-name"><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></span>
                    </h1>

                    <form
                        class="display-name-form"
                        id="display-name-form"
                        action="profile.php"
                        method="post"
                        novalidate
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <input
                            class="display-name-input"
                            id="display-name-input"
                            name="display_name"
                            type="text"
                            value="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>"
                            minlength="1"
                            maxlength="50"
                            pattern="[A-Za-z0-9][A-Za-z0-9 _'\-]{0,49}"
                            autocomplete="nickname"
                            disabled
                        >
                        <button
                            type="submit"
                            id="display-name-button"
                            aria-pressed="false"
                        >
                            Change name
                        </button>
                    </form>
                </div>

                <p
                    class="profile-status<?= $profileError !== '' ? ' is-error' : '' ?>"
                    id="profile-status"
                    role="status"
                    aria-live="polite"
                >
                    <?= htmlspecialchars(
                        $profileError !== '' ? $profileError : $profileStatus,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>
            </section>

            <section class="profile-panel magic-panel" aria-labelledby="magic-heading">
                <h2 id="magic-heading">Magic Stars</h2>
                <div class="magic-star-count">
                    <img
                        src="assets/images/rewards/star.png"
                        alt="Magic Star"
                        width="52"
                        height="52"
                    >
                    <span><?= $magicStars ?></span>
                </div>
            </section>

            <section class="profile-panel story-panel" aria-label="Story mode and performance summary">
                <section class="story-section" aria-labelledby="story-heading">
                    <div class="story-heading">
                        <div>
                            <p class="story-eyebrow">A North Pole adventure</p>
                            <h2 id="story-heading">Saving Christmas</h2>
                        </div>
                        <p class="story-progress">
                            <?= count(array_filter($storyProgress, function ($status) {
                                return $status === 'completed';
                            })) ?> of 3 chapters complete
                        </p>
                    </div>

                    <div class="story-chapters">
                        <?php foreach ($storyChapters as $chapter): ?>
                            <?php
                            $chapterNumber = $chapter['number'];
                            $chapterStatus = $storyProgress[$chapterNumber];
                            $chapterClass = 'story-chapter is-' . $chapterStatus;
                            $existingSessionId = $storySessionIds[$chapterNumber] ?? null;
                            ?>
                            <?php if ($chapterStatus === 'locked'): ?>
                                <div class="<?= htmlspecialchars($chapterClass, ENT_QUOTES, 'UTF-8') ?>">
                                    <h3 class="story-chapter-locked">
                                        <span aria-hidden="true">&#128274;</span>
                                        <span>Chapter <?= $chapterNumber ?> — <?= htmlspecialchars($chapter['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </h3>
                                </div>
                            <?php else: ?>
                                <details
                                    class="<?= htmlspecialchars($chapterClass, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $chapterNumber === 1 && $chapterStatus === 'unlocked' ? 'open' : '' ?>
                                >
                                    <summary>
                                        <span class="story-chapter-icon" aria-hidden="true">
                                            <?= $chapterStatus === 'completed' ? '&#10003;' : '&#128275;' ?>
                                        </span>
                                        <span>Chapter <?= $chapterNumber ?> — <?= htmlspecialchars($chapter['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="story-chapter-status">
                                            <?= $chapterStatus === 'completed'
                                                ? 'Completed'
                                                : ($chapterStatus === 'in_progress' ? 'In progress' : 'Unlocked') ?>
                                        </span>
                                    </summary>
                                    <div class="story-chapter-content">
                                        <p><?= htmlspecialchars($chapter['story'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <?php if ($chapterStatus !== 'completed'): ?>
                                            <button
                                                type="button"
                                                class="story-continue-button"
                                                data-story-chapter="<?= $chapterNumber ?>"
                                                data-puzzle-mode="<?= htmlspecialchars($chapter['mode'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-session-id="<?= $chapterStatus === 'in_progress' && $existingSessionId !== null ? (int) $existingSessionId : '' ?>"
                                            >
                                                Continue
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <?php if ($storyComplete): ?>
                            <details class="story-chapter is-completed story-ending">
                                <summary>
                                    <span class="story-chapter-icon" aria-hidden="true">&#10003;</span>
                                    <span>Final Ending — Christmas Is Saved!</span>
                                    <span class="story-chapter-status">Unlocked</span>
                                </summary>
                                <div class="story-chapter-content">
                                    <p><?= htmlspecialchars($storyEnding, ENT_QUOTES, 'UTF-8') ?></p>
                                    <a class="story-continue-button" href="leaderboard.php">
                                        View Leaderboard
                                    </a>
                                </div>
                            </details>
                        <?php else: ?>
                            <div class="story-chapter is-locked">
                                <h3 class="story-chapter-locked">
                                    <span aria-hidden="true">&#128274;</span>
                                    <span>Final Ending — Christmas Is Saved!</span>
                                </h3>
                            </div>
                        <?php endif; ?>
                    </div>
                    <p class="story-status" id="story-status" role="status" aria-live="polite"></p>
                </section>

                <section class="performance-section" aria-labelledby="performance-heading">
                    <h2 id="performance-heading">Performance</h2>
                    <div class="performance-summary" aria-label="Performance summary">
                        <div class="performance-count-stat">
                            <strong class="performance-count-total">
                                Total <?= $totalGameCount ?>
                            </strong>
                            <span class="performance-count-breakdown">
                                (<span class="performance-count-completed"><?= $completedGameCount ?> Completed</span>
                                /
                                <span class="performance-count-abandoned"><?= $abandonedGameCount ?> Abandoned</span>)
                            </span>
                        </div>
                        <div class="performance-stat">
                            <span>Average elapsed time</span>
                            <strong id="average-elapsed-time">
                                <?= $averageElapsedTime === null
                                    ? 'No finished games'
                                    : formatProfileElapsedTime($averageElapsedTime) ?>
                            </strong>
                        </div>
                        <div class="performance-stat">
                            <span>Completion rate</span>
                            <strong id="completion-rate">
                                <?= number_format($completionRate, 1) ?>%
                            </strong>
                        </div>
                    </div>

                    <div class="performance-table-wrap">
                        <table class="performance-table">
                            <caption class="visually-hidden">
                                Game history, with ten sessions per page
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="performance-filter-heading">
                                        <span class="performance-column-heading">
                                            <span>Status</span>
                                            <button
                                                type="button"
                                                id="performance-status-filter"
                                                class="performance-filter"
                                                data-filter-column="status"
                                                data-options="all:All statuses|playing:Playing|completed:Completed|abandoned:Abandoned"
                                                aria-label="Filter game history by status"
                                                aria-haspopup="menu"
                                                aria-expanded="false"
                                            ><span aria-hidden="true">&#9660;</span></button>
                                        </span>
                                    </th>
                                    <th scope="col">Elapsed time</th>
                                    <th scope="col" class="performance-filter-heading">
                                        <span class="performance-column-heading">
                                            <span>Puzzle mode</span>
                                            <button
                                                type="button"
                                                id="performance-mode-filter"
                                                class="performance-filter"
                                                data-filter-column="puzzleMode"
                                                data-options="all:All modes|village:Christmas Village|workshop:Santa&apos;s Workshop|forest:Enchanted Forest"
                                                aria-label="Filter game history by puzzle mode"
                                                aria-haspopup="menu"
                                                aria-expanded="false"
                                            ><span aria-hidden="true">&#9660;</span></button>
                                        </span>
                                    </th>
                                    <th scope="col" class="performance-filter-heading">
                                        <span class="performance-column-heading">
                                            <span>Board size</span>
                                            <button
                                                type="button"
                                                id="performance-board-filter"
                                                class="performance-filter"
                                                data-filter-column="boardSize"
                                                data-options="all:All sizes|3:3x3|4:4x4|6:6x6|8:8x8|10:10x10"
                                                aria-label="Filter game history by board size"
                                                aria-haspopup="menu"
                                                aria-expanded="false"
                                            ><span aria-hidden="true">&#9660;</span></button>
                                        </span>
                                    </th>
                                    <th scope="col" class="performance-filter-heading">
                                        <span class="performance-column-heading">
                                            <span>Difficulty</span>
                                            <button
                                                type="button"
                                                id="performance-difficulty-filter"
                                                class="performance-filter"
                                                data-filter-column="difficulty"
                                                data-options="all:All difficulties|easy:Easy|normal:Normal|hard:Hard"
                                                aria-label="Filter game history by difficulty"
                                                aria-haspopup="menu"
                                                aria-expanded="false"
                                            ><span aria-hidden="true">&#9660;</span></button>
                                        </span>
                                    </th>
                                    <th scope="col" class="performance-filter-heading">
                                        <span class="performance-column-heading">
                                            <span>Assistance</span>
                                            <button
                                                type="button"
                                                id="performance-assistance-filter"
                                                class="performance-filter"
                                                data-filter-column="assistance"
                                                data-options="all:All results|assisted:Assisted|unassisted:Unassisted"
                                                aria-label="Filter game history by assistance"
                                                aria-haspopup="menu"
                                                aria-expanded="false"
                                            ><span aria-hidden="true">&#9660;</span></button>
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="performance-table-body">
                                <?php if ($gameSessions === []): ?>
                                    <tr class="performance-empty-row">
                                        <td colspan="6">No puzzles played yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($gameSessions as $gameSession): ?>
                                        <?php
                                        $status = $gameSession['status'];
                                        $modeLabels = [
                                            'village' => "Christmas Village",
                                            'workshop' => "Santa's Workshop",
                                            'forest' => 'Enchanted Forest'
                                        ];
                                        $modeLabel = $modeLabels[$gameSession['puzzle_mode']] ?? 'Unknown';
                                        $statusLabel = ucfirst($status);
                                        $assistanceLabel = $gameSession['assistance_used']
                                            ? 'Assisted'
                                            : 'Unassisted';
                                        ?>
                                        <tr
                                            class="performance-row"
                                            data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                                            data-puzzle-mode="<?= htmlspecialchars($gameSession['puzzle_mode'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-board-size="<?= (int) $gameSession['board_size'] ?>"
                                            data-difficulty="<?= htmlspecialchars($gameSession['difficulty'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-assistance="<?= $gameSession['assistance_used'] ? 'assisted' : 'unassisted' ?>"
                                        >
                                            <td>
                                                <span class="game-status game-status-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= $status === 'playing'
                                                    ? 'Ongoing'
                                                    : formatProfileElapsedTime($gameSession['elapsed_time']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($modeLabel, ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= (int) $gameSession['board_size'] ?>x<?= (int) $gameSession['board_size'] ?></td>
                                            <td><?= htmlspecialchars(ucfirst($gameSession['difficulty']), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($assistanceLabel, ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="performance-pagination" aria-label="Game history pagination">
                        <button type="button" id="performance-prev" disabled>
                            <span aria-hidden="true">&larr;</span> Back
                        </button>
                        <span id="performance-page-status" aria-live="polite">
                            <?= $totalGameCount > 0 ? 'Page 1 of ' . (int) ceil($totalGameCount / 10) : 'No games' ?>
                        </span>
                        <button type="button" id="performance-next" disabled>
                            Next <span aria-hidden="true">&rarr;</span>
                        </button>
                    </div>
                </section>
            </section>

            <section class="profile-panel gift-panel" aria-labelledby="gift-heading">
                <h2 id="gift-heading">Gift Collection</h2>

                <?php if (!$giftInventoryAvailable): ?>

                    <div class="gift-inventory-warning" role="status">

                        <strong>Gift Collection Unavailable</strong>

                        <p>
                            Your gift collection could not be loaded.
                            Please try again later.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="gift-grid">
                        <?php foreach ($giftItems as $gift): ?>
                            <?php
                            $isEarned = isset($earnedGiftKeys[$gift['key']]);

                            $requirement = $giftRequirements[$gift['key']]
                                ?? 'Complete the achievement requirements.';

                            $tooltipText = $isEarned
                                ? 'Achieved! ' . $requirement
                                : $requirement;
                            ?>

                            <div class="gift-item <?= $isEarned ? 'is-earned' : 'is-locked' ?>"
                                data-tooltip="<?= htmlspecialchars($tooltipText, ENT_QUOTES, 'UTF-8') ?>"
                                tabindex="0"
                                aria-label="<?= htmlspecialchars($gift['label'] . ': ' . $tooltipText, ENT_QUOTES, 'UTF-8') ?>">
                                <img
                                    src="<?= htmlspecialchars($gift['src'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= $isEarned ? htmlspecialchars($gift['label'], ENT_QUOTES, 'UTF-8') . ' gift achieved' : htmlspecialchars($gift['label'], ENT_QUOTES, 'UTF-8') . ' gift not yet achieved' ?>"
                                >
                                <span><?= htmlspecialchars($gift['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php endif; ?>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 Santa's Workshop. All rights reserved.</p>
    </footer>
</body>
</html>
