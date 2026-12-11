let victoryDismissAllowed = false;

let victoryDismissTimeout = null;

const puzzleImages = {
    village: "assets/images/puzzles/village.png",
    workshop: "assets/images/puzzles/workshop.png",
    forest: "assets/images/puzzles/reindeer.png"
};

function applyTileImage(tileElement, tile, size) {
    const imagePath = puzzleImages[gameState.puzzleMode];

    const originalIndex = tile - 1;

    const originalRow = Math.floor(originalIndex / size);
    const originalCol = originalIndex % size;

    const positionX = (originalCol / (size - 1)) * 100;
    const positionY = (originalRow / (size - 1)) * 100;

    tileElement.style.backgroundImage = `url("${imagePath}")`;

    tileElement.style.backgroundSize =
        `${size * 100}% ${size * 100}%`;

    tileElement.style.backgroundPosition =
        `${positionX}% ${positionY}%`;
}

function renderBoard(board, size) {
    const puzzleBoard = document.getElementById("puzzle-board");

    puzzleBoard.innerHTML = "";

    puzzleBoard.style.gridTemplateColumns = `repeat(${size}, minmax(0, 1fr))`;
    puzzleBoard.style.gridTemplateRows = `repeat(${size}, minmax(0, 1fr))`;

    const emptyIndex = board.indexOf(0);
    const isPlaying = gameState.status === "playing";
    
    board.forEach((tile, index) => {
        const tileElement = document.createElement("button");

        tileElement.type = "button";
        tileElement.classList.add("puzzle-tile");
        tileElement.dataset.index = index;
        tileElement.dataset.value = tile;

        if (tile === 0) {
            tileElement.classList.add("empty-tile");
            tileElement.disabled = true;
            tileElement.setAttribute("aria-label", "Empty space");
        } else {
            applyTileImage(tileElement, tile, size);

            const tileNumber = document.createElement("span");

            tileNumber.classList.add("tile-number");

            tileNumber.textContent = tile;

            tileElement.appendChild(tileNumber);

            const isMovable =
                isPlaying &&
                isLegalMove(index, emptyIndex, size);

            if (isMovable) {
                tileElement.classList.add("movable-tile");
            }

            tileElement.setAttribute(
                "aria-label",
                isMovable
                    ? `Tile ${tile}, movable`
                    : `Tile ${tile}`
            );
        }

        puzzleBoard.appendChild(tileElement);
    });
}

function updateMoveCounter(moves) {
    document.getElementById("move-count").textContent = moves;
}

function updateDifficultyDisplay(difficultyName) {
    document.getElementById("difficulty").textContent =
        difficultyName;
}

function updateGameControls() {
    const isPlaying =
        gameState.status === "playing";

    const isCompleted =
        gameState.status === "completed";

    document.getElementById("board-size").disabled =
        isPlaying || isCompleted;

    document.getElementById("puzzle-mode").disabled =
        isPlaying || isCompleted;

    document.getElementById("difficulty-mode").disabled =
        isPlaying || isCompleted;

    const shuffleButton =
        document.getElementById("shuffle-button");

    shuffleButton.disabled =
        gameState.status !== "ready" && !isCompleted;

    shuffleButton.textContent =
        isCompleted ? "Next Puzzle" : "Shuffle & Play";

    document.getElementById("reset-button").disabled =
        !isPlaying;

    document.getElementById("abandon-button").disabled =
        !isPlaying;

    document.getElementById("hint-button").disabled = true;

    document.getElementById("preview-button").disabled = true;

    updateMagicAssistanceDisplay();

    if (
        gameState.isRequestPending ||
        gameState.status === "awaiting_completion" ||
        gameState.status === "connection_error"
    ) {

        const controlIds = [
            "puzzle-mode",
            "board-size",
            "difficulty-mode",
            "shuffle-button",
            "reset-button",
            "abandon-button",
            "hint-button",
            "preview-button"
        ];

        controlIds.forEach(id => {

            const control = document.getElementById(id);

            if (control) {
                control.disabled = true;
            }
        });
    }
}

function updateTimerDisplay(seconds) {
    const minutes = Math.floor(seconds / 60);

    const remainingSeconds = seconds % 60;

    const formattedMinutes =
        String(minutes).padStart(2, "0");

    const formattedSeconds =
        String(remainingSeconds).padStart(2, "0");

    document.getElementById("timer").textContent =
        `${formattedMinutes}:${formattedSeconds}`;
}

function showVictoryModal(result) {
    const modal =
        document.getElementById("victory-modal");

    const dismissButton =
        document.getElementById("dismiss-victory");

    const puzzleNames = {
        village: "Christmas Village",
        workshop: "Santa's Workshop",
        forest: "Enchanted Forest"
    };

    if (modal.open) {
        return;
    }

    document.getElementById("victory-time").textContent =
        document.getElementById("timer").textContent;

    document.getElementById("victory-moves").textContent =
        result.moves;

    document.getElementById(
        "victory-difficulty"
    ).textContent =
        document.getElementById("difficulty").textContent;

    document.getElementById("victory-mode").textContent =
        `${puzzleNames[result.puzzleMode]} Restored!`;

    victoryDismissAllowed = false;

    dismissButton.disabled = true;

    dismissButton.textContent = "Congratulations!";

    modal.showModal();

    victoryDismissTimeout = setTimeout(function () {
        victoryDismissAllowed = true;

        dismissButton.disabled = false;

        dismissButton.textContent =
            "Click anywhere to dismiss";

    }, 2000);
}

function hideVictoryModal() {
    const modal =
        document.getElementById("victory-modal");

    if (victoryDismissTimeout !== null) {
        clearTimeout(victoryDismissTimeout);

        victoryDismissTimeout = null;
    }

    victoryDismissAllowed = false;

    if (modal.open) {
        modal.close();
    }

    clearConfetti();
}

function updateCompletionTimer(seconds) {

    const minutes = Math.floor(seconds / 60);

    const remainingSeconds = seconds % 60;

    document.getElementById("timer").textContent =
        String(minutes).padStart(2, "0") +
        ":" +
        String(remainingSeconds).padStart(2, "0");
}

function updateMagicStarDisplay() {

    document.getElementById("magic-points").textContent =
        gameState.magicStars;
}

function renderMagicAllowance(barId, limit, used) {

    const bar = document.getElementById(barId);

    bar.replaceChildren();

    const remaining = Math.max(0, limit - used);

    for (let i = 0; i < limit; i++) {

        const segment = document.createElement("span");

        segment.classList.add("magic-allowance-segment");

        if (i < remaining) {

            segment.classList.add("available");
        }

        bar.appendChild(segment);
    }
}

function updateMagicAssistanceDisplay() {

    updateMagicStarDisplay();

    const hintsRemaining = Math.max(
        0,
        gameState.hintLimit - gameState.hintsUsed
    );

    const previewsRemaining = Math.max(
        0,
        gameState.previewLimit - gameState.previewsUsed
    );

    document.getElementById("hint-remaining").textContent =
        `${hintsRemaining} / ${gameState.hintLimit}`;

    document.getElementById("preview-remaining").textContent =
        `${previewsRemaining} / ${gameState.previewLimit}`;

    renderMagicAllowance(
        "hint-allowance-bar",
        gameState.hintLimit,
        gameState.hintsUsed
    );

    renderMagicAllowance(
        "preview-allowance-bar",
        gameState.previewLimit,
        gameState.previewsUsed
    );

    const magicStatus = document.getElementById("magic-status");

    if (!isAuthenticatedPlayer()) {

        magicStatus.textContent =
            "Log in to earn and spend Magic Stars.";

    } else if (gameState.status !== "playing") {

        magicStatus.textContent =
            "Start a puzzle to use your Christmas magic.";

    } else if (gameState.connectionMode !== "server") {

        magicStatus.textContent =
            "Holiday Magic is unavailable in visit-only mode.";

    } else {

        magicStatus.textContent =
            "Use your Christmas magic wisely!";
    }
}

function showCompletionRewards(result) {

    const rewards =
        document.getElementById("victory-rewards");

    const magicReward =
        document.getElementById("victory-magic-reward");

    const magicBalance =
        document.getElementById("victory-magic-balance");

    const performance =
        document.getElementById("victory-performance");

    const adaptation =
        document.getElementById("victory-adaptation");

    const streak =
        document.getElementById("victory-streak");

    rewards.hidden = false;

    magicReward.textContent = "";
    magicBalance.textContent = "";
    performance.textContent = "";
    adaptation.textContent = "";
    streak.textContent = "";

    // Visit-only completion

    if (!result.magicReward || !result.adaptation) {

        magicReward.textContent =
            "Visit-only completion";

        magicBalance.textContent =
            "Rewards and progress are not saved.";

        return;
    }

    // Persistent Magic Star rewards

    magicReward.textContent =
        `⭐ Magic Stars earned: +${result.magicReward.starsEarned}`;

    magicBalance.textContent =
        `Total Magic Stars: ${result.magicReward.magicStars}`;

    const adaptiveResult = result.adaptation;

    // Check adaptation eligibility

    if (!adaptiveResult.eligible) {

        adaptation.textContent =
            "This run does not affect your adaptive difficulty.";

        return;
    }

    // Display performance classification

    const rating = adaptiveResult.performanceRating;

    performance.textContent =
        `Performance: ${rating.charAt(0).toUpperCase()}${rating.slice(1)}`;

    const previousDifficulty =
        difficultyLevels[
            adaptiveResult.previousDifficulty
        ].name;

    const recommendedDifficulty =
        difficultyLevels[
            adaptiveResult.recommendedDifficulty
        ].name;

    // Display difficulty transition

    if (adaptiveResult.difficultyChanged) {

        adaptation.textContent =
            `Adaptive difficulty: ${previousDifficulty} → ${recommendedDifficulty}`;

    } else {

        adaptation.textContent =
            `Next adaptive difficulty: ${recommendedDifficulty}`;
    }

    // Display performance streak

    if (adaptiveResult.strongStreak > 0) {

        streak.textContent =
            `Strong performance streak: ${adaptiveResult.strongStreak}/3`;

    } else if (adaptiveResult.weakStreak > 0) {

        streak.textContent =
            `Weak performance streak: ${adaptiveResult.weakStreak}/3`;

    } else {

        streak.textContent =
            "Performance streak: 0/3";
    }
}

document.getElementById("victory-modal")
    .addEventListener("click", function () {

        if (victoryDismissAllowed) {
            hideVictoryModal();
        }

    });

document.getElementById("victory-modal")
    .addEventListener("cancel", function (event) {

        event.preventDefault();

        if (victoryDismissAllowed) {
            hideVictoryModal();
        }

    });