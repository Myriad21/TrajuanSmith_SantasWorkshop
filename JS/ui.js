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