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

    if (
        gameState.isRequestPending ||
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