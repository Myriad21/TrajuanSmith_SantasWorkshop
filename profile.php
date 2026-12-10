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

    $earnedGiftKeys = [];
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

$rewardFiles = glob(
    __DIR__ . '/assets/images/rewards/*.{png,jpg,jpeg}',
    GLOB_BRACE
) ?: [];
sort($rewardFiles, SORT_STRING);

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
    <title>Profile - Santa's Workshop</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/profile.css">
    <script src="js/auth.js" defer></script>
    <script src="js/profile.js" defer></script>
</head>
<body class="profile-page <?= $themeClass ?>">
    <header class="site-header">
        <nav class="site-nav" aria-label="Main navigation">
            <a href="index.php" class="site-logo">
                Santa's Workshop
            </a>

            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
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
                <div class="story-placeholder"></div>
            </section>

            <section class="profile-panel gift-panel" aria-labelledby="gift-heading">
                <h2 id="gift-heading">Gift Collection</h2>
                <div class="gift-grid">
                    <?php foreach ($giftItems as $gift): ?>
                        <?php
                        $isEarned = isset($earnedGiftKeys[$gift['key']]);
                        ?>
                        <div class="gift-item <?= $isEarned ? 'is-earned' : 'is-locked' ?>"
                             title="<?= $isEarned ? 'Achieved' : 'Not yet achieved' ?>">
                            <img
                                src="<?= htmlspecialchars($gift['src'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= $isEarned ? htmlspecialchars($gift['label'], ENT_QUOTES, 'UTF-8') . ' gift achieved' : htmlspecialchars($gift['label'], ENT_QUOTES, 'UTF-8') . ' gift not yet achieved' ?>"
                            >
                            <span><?= htmlspecialchars($gift['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 Santa's Workshop. All rights reserved.</p>
    </footer>
</body>
</html>
