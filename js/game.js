const gameState = {
    sessionId: null,
    connectionMode: "local",
    puzzleId: null,
    resetCount: 0,

    boardSize: 4,
    board: [],
    initialBoard: [],
    solutionPath: [],
    moveHistory: [],
    emptyIndex: null,

    moves: 0,
    elapsedTime: 0,

    difficultyMode: "adaptive",
    difficulty: "easy",
    adaptiveDifficulty: "easy",

    puzzleMode: "village",

    magicStars: 0,
    hintLimit: 0,
    previewLimit: 0,
    hintsUsed: 0,
    previewsUsed: 0,
    assistanceUsed: false,

    completionResult: null,

    isAnimating: false,
    isRequestPending: false,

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
    if (gameState.status === "playing" ||
    gameState.isRequestPending) {
        return;
    }

    stopSnowfall();
    hideVictoryModal();
    stopAllAudio();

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

    gameState.sessionId = null;
    gameState.connectionMode = "local";
    gameState.puzzleId = null;
    gameState.resetCount = 0;

    gameState.initialBoard = [];
    gameState.solutionPath = [];
    gameState.moveHistory = [];

    gameState.hintLimit = 0;
    gameState.previewLimit = 0;
    gameState.hintsUsed = 0;
    gameState.previewsUsed = 0;
    gameState.assistanceUsed = false;

    gameState.completionResult = null;
    gameState.isAnimating = false;
    gameState.isRequestPending = false;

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

async function handleTileClick(tileIndex) {
    if (gameState.status !== "playing") {
        document.getElementById("game-status").textContent =
            "Shuffle the puzzle to begin playing.";

        return;
    }

    if (gameState.isAnimating) {
        return;
    }

    if (gameState.isRequestPending) {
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

    gameState.moveHistory.push(tileIndex);

    gameState.moves = gameState.moveHistory.length;

    const originalTile = document.querySelector(
        `#puzzle-board [data-index="${tileIndex}"]`
    );

    const oldPosition =
        originalTile.getBoundingClientRect();

    gameState.isAnimating = true;

    renderBoard(gameState.board, gameState.boardSize);

    updateMoveCounter(gameState.moves);

    document.getElementById("game-status").textContent =
        "Tile moved successfully.";

    const movedTile = document.querySelector(
        `#puzzle-board [data-value="${selectedTile}"]`
    );

    try {
        await animateTileMovement(
            movedTile,
            oldPosition
        );

        if (movedTile) {
            movedTile.focus({
                preventScroll: true
            });
        }
    } finally {
        gameState.isAnimating = false;
    }

    if (isBoardSolved(
        gameState.board,
        gameState.boardSize
    )) {
        completeGame();
    }
}

async function shuffleAndPlay() {

    if (
        gameState.status !== "ready" ||
        gameState.isRequestPending
    ) {
        return;
    }

    // Unauthenticated visitors use local gameplay

    if (!isAuthenticatedPlayer()) {

        startLocalPuzzle();

        return;
    }

    gameState.isRequestPending = true;

    const controls = [
        "board-size",
        "puzzle-mode",
        "difficulty-mode",
        "shuffle-button"
    ].map(id => document.getElementById(id));

    controls.forEach(control => {
        control.disabled = true;
    });

    document.getElementById("game-status").textContent =
        "Connecting to Santa's Workshop...";

    try {

        const difficultyMode =
            gameState.difficultyMode === "adaptive"
                ? "adaptive"
                : "manual";

        const result = await startGameRequest(
            gameState.puzzleMode,
            gameState.boardSize,
            difficultyMode,
            gameState.difficulty
        );

        applyServerPuzzle(result);

    } catch (error) {

        console.error("Start game error:", error);

        document.getElementById("game-status").textContent =
            error.message || "Unable to start the puzzle.";

    } finally {

        gameState.isRequestPending = false;

        updateGameControls();
    }
}

function applyServerPuzzle(result) {

    if (
        !result ||
        !Number.isInteger(result.sessionId) ||
        result.sessionId < 1 ||
        result.boardSize !== gameState.boardSize ||
        result.puzzleMode !== gameState.puzzleMode ||
        !Object.hasOwn(difficultyLevels, result.difficulty) ||
        !validateBoardState(
            result.board,
            result.boardSize
        ) ||
        isBoardSolved(
            result.board,
            result.boardSize
        ) ||
        result.status !== "playing"
    ) {

        throw new ApiError(
            "The server returned an invalid puzzle.",
            "invalid_puzzle_response"
        );
    }

    gameState.connectionMode = "server";

    gameState.sessionId = result.sessionId;
    gameState.puzzleId = result.puzzleId;

    gameState.boardSize = result.boardSize;
    gameState.puzzleMode = result.puzzleMode;

    gameState.difficulty = result.difficulty;

    if (gameState.difficultyMode === "adaptive") {

        gameState.adaptiveDifficulty =
            result.difficulty;
    }

    gameState.board = [...result.board];
    gameState.initialBoard = [...result.board];

    gameState.solutionPath = [];
    gameState.moveHistory = [];

    gameState.emptyIndex =
        gameState.board.indexOf(0);

    gameState.moves = 0;
    gameState.elapsedTime = 0;
    gameState.resetCount = 0;

    gameState.magicStars = result.magicStars;

    gameState.hintLimit = result.hintLimit;
    gameState.previewLimit = result.previewLimit;

    gameState.hintsUsed = result.hintsUsed;
    gameState.previewsUsed = result.previewsUsed;

    gameState.assistanceUsed = false;

    gameState.completionResult = null;

    gameState.status = "playing";

    renderBoard(
        gameState.board,
        gameState.boardSize
    );

    updateMoveCounter(0);

    updateDifficultyDisplay(
        difficultyLevels[gameState.difficulty].name
    );

    startTimer();
    startSnowfall();
    playBackgroundMusic("calm");

    document.getElementById("game-status").textContent =
        "Connected puzzle started! Restore the Christmas picture.";

    updateGameControls();
}

function startLocalPuzzle() {
    if (gameState.status !== "ready") {
        return;
    }

    gameState.connectionMode = "local";

    gameState.sessionId = null;
    gameState.puzzleId = null;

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

    gameState.moveHistory = [];

    gameState.resetCount = 0;

    gameState.hintLimit = difficultyConfig.hintLimit;
    gameState.previewLimit = difficultyConfig.previewLimit;

    gameState.hintsUsed = 0;
    gameState.previewsUsed = 0;
    gameState.assistanceUsed = false;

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
    playBackgroundMusic("calm");

    document.getElementById("game-status").textContent =
        "Testing/Visit-only mode: Puzzle started. Progress will not be saved.";

    updateGameControls();
}

async function resetPuzzle() {

    if (
        gameState.status !== "playing" ||
        gameState.isAnimating ||
        gameState.isRequestPending
    ) {
        return;
    }

    if (gameState.connectionMode === "local") {

        resetLocalPuzzle();

        return;
    }

    gameState.isRequestPending = true;

    updateGameControls();

    document.getElementById("game-status").textContent =
        "Resetting your puzzle...";

    try {

        const result = await resetGameRequest(
            gameState.sessionId
        );

        applyServerReset(result);

    } catch (error) {

        console.error("Reset game error:", error);

        handleSessionOperationError(error);

    } finally {

        gameState.isRequestPending = false;

        updateGameControls();
    }
}

function applyServerReset(result) {

    if (
        !result ||
        result.sessionId !== gameState.sessionId ||
        result.boardSize !== gameState.boardSize ||
        result.resetCount !== gameState.resetCount + 1 ||
        result.status !== "playing" ||
        !validateBoardState(
            result.board,
            gameState.boardSize
        ) ||
        isBoardSolved(
            result.board,
            gameState.boardSize
        ) ||
        !result.board.every(
            (value, index) =>
                value === gameState.initialBoard[index]
        )
    ) {

        throw new ApiError(
            "The server returned an invalid reset response.",
            "invalid_reset_response"
        );
    }

    gameState.board = [...result.board];

    gameState.emptyIndex =
        gameState.board.indexOf(0);

    gameState.moveHistory = [];

    gameState.moves = 0;
    gameState.elapsedTime = 0;

    gameState.resetCount = result.resetCount;

    gameState.hintLimit = result.hintLimit;
    gameState.previewLimit = result.previewLimit;

    gameState.hintsUsed = result.hintsUsed;
    gameState.previewsUsed = result.previewsUsed;

    gameState.assistanceUsed =
        result.assistanceUsed;

    gameState.completionResult = null;

    renderBoard(
        gameState.board,
        gameState.boardSize
    );

    updateMoveCounter(0);

    stopBackgroundMusic();

    startTimer();

    playBackgroundMusic("calm");

    document.getElementById("game-status").textContent =
        "Puzzle reset! Your original shuffled board has been restored.";

    updateGameControls();
}

function resetLocalPuzzle() {
    if (gameState.status !== "playing" || gameState.isAnimating) {
        return;
    }

    gameState.board = [...gameState.initialBoard];

    gameState.emptyIndex =
        gameState.board.indexOf(0);

    gameState.moves = 0;
    gameState.moveHistory = [];

    gameState.resetCount++;

    gameState.hintsUsed = 0;
    gameState.previewsUsed = 0;

    renderBoard(
        gameState.board,
        gameState.boardSize
    );

    updateMoveCounter(0);
    stopBackgroundMusic();

    startTimer();
    playBackgroundMusic("calm");

    document.getElementById("game-status").textContent =
        "Puzzle reset to its original shuffled state.";
}

async function abandonPuzzle() {

    if (
        gameState.status !== "playing" ||
        gameState.isAnimating ||
        gameState.isRequestPending
    ) {
        return;
    }

    if (gameState.connectionMode === "local") {

        abandonLocalPuzzle();

        return;
    }

    const confirmed = window.confirm(
        "Are you sure you want to abandon this puzzle?"
    );

    if (!confirmed) {
        return;
    }

    gameState.isRequestPending = true;

    updateGameControls();

    document.getElementById("game-status").textContent =
        "Abandoning your puzzle...";

    try {

        const result = await abandonGameRequest(
            gameState.sessionId,
            gameState.moves,
            gameState.elapsedTime
        );

        if (
            !result ||
            result.sessionId !== gameState.sessionId ||
            result.status !== "abandoned"
        ) {

            throw new ApiError(
                "The server returned an invalid abandonment response.",
                "invalid_abandon_response"
            );
        }

        gameState.status = "abandoned";

        gameState.isRequestPending = false;

        initializeGame();

        document.getElementById("game-status").textContent =
            "Puzzle abandoned. Select your settings to start again.";

    } catch (error) {

        console.error("Abandon game error:", error);

        handleSessionOperationError(error);

    } finally {

        gameState.isRequestPending = false;

        updateGameControls();
    }
}

function abandonLocalPuzzle() {
    if (gameState.status !== "playing" || gameState.isAnimating) {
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

    if (gameState.connectionMode === "server") {

        stopTimer();
        stopSnowfall();
        stopAllAudio();

        gameState.status = "awaiting_completion";

        renderBoard(
            gameState.board,
            gameState.boardSize
        );

        updateGameControls();

        document.getElementById("game-status").textContent =
            "Puzzle solved. Server completion integration is pending.";

        return;
    }

    gameState.status = "completed";

    stopTimer();
    stopSnowfall();

    gameState.completionResult = {
        sessionId: gameState.sessionId,
        puzzleId: gameState.puzzleId,

        puzzleMode: gameState.puzzleMode,
        boardSize: gameState.boardSize,

        difficultyMode: gameState.difficultyMode,
        difficulty: gameState.difficulty,

        moves: gameState.moves,
        elapsedTime: gameState.elapsedTime,
        moveHistory: [...gameState.moveHistory],

        resetCount: gameState.resetCount,

        hintsUsed: gameState.hintsUsed,
        previewsUsed: gameState.previewsUsed,
        assistanceUsed: gameState.assistanceUsed,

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
    playVictorySound();
}

function handleSessionOperationError(error) {

    const uncertainErrors = [
        "request_timeout",
        "network_error",
        "invalid_server_response",
        "invalid_reset_response",
        "invalid_abandon_response"
    ];

    if (
        uncertainErrors.includes(error.code) ||
        error.status >= 500
    ) {

        gameState.status = "connection_error";

        stopTimer();
        stopSnowfall();
        stopAllAudio();

        document.getElementById("game-status").textContent =
            "The session could not be verified. Reload the page before continuing.";

        return;
    }

    document.getElementById("game-status").textContent =
        error.message || "The operation could not be completed.";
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