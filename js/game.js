const gameState = {
    boardSize: 4,
    board: [],
    initialBoard: [],
    solutionPath: [],
    emptyIndex: null,
    moves: 0,
    elapsedTime: 0,
    difficultyMode: "adaptive",
    difficulty: "easy",
    adaptiveDifficulty: "easy",
    puzzleMode: "village",
    completionResult: null,
    status: "ready"
};

const difficultyLevels = {
    easy: {
        name: "Easy",
        shuffleMultiplier: 2,
        hintLimit: 5,
        previewLimit: 3
    },

    normal: {
        name: "Normal",
        shuffleMultiplier: 4,
        hintLimit: 3,
        previewLimit: 2
    },

    hard: {
        name: "Hard",
        shuffleMultiplier: 8,
        hintLimit: 1,
        previewLimit: 1
    }
};

function initializeGame() {
    if (gameState.status === "playing") {
        return;
    }

    stopSnowfall();
    hideVictoryModal();

    gameState.boardSize = Number(
        document.getElementById("board-size").value
    );

    gameState.puzzleMode =
        document.getElementById("puzzle-mode").value;

    gameState.difficultyMode =
        document.getElementById("difficulty-mode").value;

    gameState.difficulty = getSelectedDifficulty();

    gameState.board = generateSolvedBoard(
        gameState.boardSize
    );

    gameState.initialBoard = [];
    gameState.solutionPath = [];
    gameState.completionResult = null;

    gameState.emptyIndex = gameState.board.indexOf(0);

    gameState.moves = 0;
    gameState.elapsedTime = 0;

    gameState.status = "ready";

    renderBoard(
        gameState.board,
        gameState.boardSize
    );

    updateMoveCounter(0);

    updateDifficultyDisplay(
        difficultyLevels[gameState.difficulty].name
    );

    resetTimer();

    document.getElementById("game-status").textContent =
        "Study the puzzle before shuffling.";

    updateGameControls();
}

function getSelectedDifficulty() {
    const selectedMode =
        document.getElementById("difficulty-mode").value;

    if (selectedMode === "adaptive") {
        return gameState.adaptiveDifficulty;
    }

    return selectedMode;
}

function handleTileClick(tileIndex) {
    if (gameState.status !== "playing") {
        document.getElementById("game-status").textContent =
            "Shuffle the puzzle to begin playing.";

        return;
    }

    const selectedTile = gameState.board[tileIndex];

    const updatedBoard = moveTile(
        gameState.board,
        tileIndex,
        gameState.boardSize
    );

    if (updatedBoard === null) {
        document.getElementById("game-status").textContent =
            "Invalid move. Select a tile next to the empty space.";

        return;
    }

    gameState.board = updatedBoard;

    gameState.emptyIndex = updatedBoard.indexOf(0);

    gameState.moves++;

    renderBoard(gameState.board, gameState.boardSize);

    updateMoveCounter(gameState.moves);

    document.getElementById("game-status").textContent =
        "Tile moved successfully.";

    const movedTile = document.querySelector(
        `#puzzle-board [data-value="${selectedTile}"]`
    );

    if (movedTile) {
        movedTile.focus();
    }

    if (isBoardSolved(
        gameState.board,
        gameState.boardSize
    )) {
        completeGame();
    }
}

function shuffleAndPlay() {
    if (gameState.status !== "ready") {
        return;
    }

    const difficultyConfig =
        difficultyLevels[gameState.difficulty];

    const shuffleCount =
        gameState.boardSize *
        difficultyConfig.shuffleMultiplier;

    const result = shuffleBoard(
        gameState.boardSize,
        shuffleCount
    );

    gameState.board = [...result.board];
    gameState.initialBoard = [...result.board];
    gameState.solutionPath = [...result.solutionPath];

    gameState.emptyIndex = gameState.board.indexOf(0);

    gameState.moves = 0;
    gameState.elapsedTime = 0;

    gameState.status = "playing";

    renderBoard(
        gameState.board,
        gameState.boardSize
    );

    updateMoveCounter(0);

    startTimer();
    startSnowfall();

    document.getElementById("game-status").textContent =
        "Puzzle started! Slide the tiles into their correct positions.";

    updateGameControls();
}

function resetPuzzle() {
    if (gameState.status !== "playing") {
        return;
    }

    gameState.board = [...gameState.initialBoard];

    gameState.emptyIndex =
        gameState.board.indexOf(0);

    gameState.moves = 0;

    renderBoard(
        gameState.board,
        gameState.boardSize
    );

    updateMoveCounter(0);

    startTimer();

    document.getElementById("game-status").textContent =
        "Puzzle reset to its original shuffled state.";
}

function abandonPuzzle() {
    if (gameState.status !== "playing") {
        return;
    }

    const confirmed = window.confirm(
        "Abandon your current puzzle?"
    );

    if (!confirmed) {
        return;
    }

    gameState.status = "abandoned";

    initializeGame();
}

function completeGame() {
    if (gameState.status !== "playing") {
        return;
    }

    if (!isBoardSolved(
        gameState.board,
        gameState.boardSize
    )) {
        return;
    }

    gameState.status = "completed";

    stopTimer();
    stopSnowfall();

    gameState.completionResult = {
        puzzleMode: gameState.puzzleMode,
        boardSize: gameState.boardSize,
        difficultyMode: gameState.difficultyMode,
        difficulty: gameState.difficulty,
        moves: gameState.moves,
        elapsedTime: gameState.elapsedTime,
        status: "completed"
    };

    renderBoard(
        gameState.board,
        gameState.boardSize
    );

    updateGameControls();

    document.getElementById("game-status").textContent =
        "Congratulations! You completed the puzzle!";

    showVictoryModal(gameState.completionResult);
    playVictoryConfetti();
}

document.getElementById("puzzle-board").addEventListener(
    "click",
    function (event) {
        const tile = event.target.closest(".puzzle-tile");

        if (!tile || tile.disabled) {
            return;
        }

        const tileIndex = Number(tile.dataset.index);

        handleTileClick(tileIndex);
    }
);

document.getElementById("board-size").addEventListener(
    "change",
    initializeGame
);

document.getElementById("puzzle-mode").addEventListener(
    "change",
    initializeGame
);

document.getElementById("difficulty-mode").addEventListener(
    "change",
    initializeGame
);

document.getElementById("shuffle-button").addEventListener(
    "click",
    function () {
        if (gameState.status === "completed") {
            initializeGame();
        } else {
            shuffleAndPlay();
        }
    }
);

document.getElementById("reset-button").addEventListener(
    "click",
    resetPuzzle
);

document.getElementById("abandon-button").addEventListener(
    "click",
    abandonPuzzle
);

initializeGame();