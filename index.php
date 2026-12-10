<?php
session_start();

require_once __DIR__ . '/includes/auth_validation.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Santa's Workshop Adaptive Sliding Puzzle Game">
    <title>Santa's Workshop</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/home.css">
    <script src="JS/auth.js" defer></script>
    <script src="JS/home.js" defer></script>
</head>

<body class="home-page" data-home-scene="opening">
    <div class="home-background" aria-hidden="true">
        <div class="home-background-image home-background-crisis"></div>
        <div class="home-background-image home-background-poster"></div>
    </div>

    <header class="site-header">
        <nav class="site-nav" aria-label="Main navigation">
            <a href="index.php" class="site-logo">
                Santa's Workshop
            </a>

            <ul class="nav-links">
                <li>
                    <a href="index.php" aria-current="page">Home</a>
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

    <main>
        <section
            class="home-scene home-opening"
            data-background="opening"
            aria-labelledby="opening-title"
        >
            <div class="story-card reveal-on-scroll">
                <h1 id="opening-title">
                    It's the Most Wonderful Time of the Year.
                </h1>
            </div>
        </section>

        <section
            class="home-scene home-crisis"
            data-background="crisis"
            aria-labelledby="crisis-title"
        >
            <div class="story-card reveal-on-scroll">
                <h2 id="crisis-title">However, Disaster Strucked!</h2>
            </div>
        </section>

        <section
            class="home-scene home-crisis"
            data-background="crisis"
            aria-labelledby="danger-title"
        >
            <div class="story-card reveal-on-scroll">
                <h2 id="danger-title">Christmas is Now in Danger,</h2>
            </div>
        </section>

        <section
            class="home-scene home-crisis"
            data-background="crisis"
            aria-labelledby="save-title"
        >
            <div class="story-card reveal-on-scroll">
                <h2 id="save-title">And Only You can Save It.</h2>
            </div>
        </section>

        <section
            class="home-scene home-recruitment"
            data-background="recruitment"
            aria-label="Santa needs your help to save Christmas"
        ></section>

        <section
            class="home-scene home-entrance"
            id="entrance"
            data-background="entrance"
            aria-labelledby="entrance-title"
        >
            <div class="entrance-content reveal-on-scroll">
                <p class="countdown-label">Countdown to Christmas</p>
                <div
                    class="christmas-countdown"
                    id="christmas-countdown"
                    role="timer"
                    aria-live="off"
                    aria-label="Countdown to Christmas"
                >
                    <div class="countdown-unit">
                        <span class="countdown-value" data-countdown="days">00</span>
                        <span class="countdown-unit-label">Days</span>
                    </div>
                    <div class="countdown-unit">
                        <span class="countdown-value" data-countdown="hours">00</span>
                        <span class="countdown-unit-label">Hours</span>
                    </div>
                    <div class="countdown-unit">
                        <span class="countdown-value" data-countdown="minutes">00</span>
                        <span class="countdown-unit-label">Minutes</span>
                    </div>
                    <div class="countdown-unit">
                        <span class="countdown-value" data-countdown="seconds">00</span>
                        <span class="countdown-unit-label">Seconds</span>
                    </div>
                </div>

                <h2 id="entrance-title">Are You Read to Save Christmas?</h2>
                <p class="entrance-prompt">
                    Choose wisely. The fate of the holidays is in your hands.
                </p>

                <div class="entrance-actions">
                    <a class="button entrance-yes" href="register.php">
                        Yes
                    </a>
                    <button
                        class="button entrance-no"
                        id="entrance-no"
                        type="button"
                        aria-describedby="no-button-hint"
                    >
                        No
                    </button>
                </div>
                <p class="visually-hidden" id="no-button-hint">
                    This button will move a few times. After its final message,
                    activate it to return to the beginning.
                </p>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 Santa's Workshop. All rights reserved.</p>
    </footer>
</body>
</html>
