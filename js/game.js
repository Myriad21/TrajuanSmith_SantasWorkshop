const gameState = {
    sessionId: null,
    connectionMode: "local",
    puzzleId: null,
    resetCount: 0,

    isStoryMode: false,
    storyChapter: null,
    storySessionId: null,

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
    isPreviewActive: false,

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

const storyChapters = {
    1: {
        title: "The Missing Presents",
        puzzleMode: "village"
    },

    2: {
        title: "Trouble at the Workshop",
        puzzleMode: "workshop"
    },

    3: {
        title: "The Enchanted Forest",
        puzzleMode: "forest"
    }
};

function initializeStoryMode() {
    const parameters = new URLSearchParams(
        window.location.search
    );

    const chapter = Number(
        parameters.get("storyChapter")
    );

    const sessionId = Number(
        parameters.get("sessionId")
    );

    if (
        !Number.isInteger(chapter) ||
        !Object.prototype.hasOwnProperty.call(
            storyChapters,
            chapter
        )
    ) {
        return;
    }

    gameState.isStoryMode = true;
    gameState.storyChapter = chapter;

    if (
        Number.isSafeInteger(sessionId) &&
        sessionId > 0
    ) {
        gameState.storySessionId = sessionId;
    }
}

function initializeGame() {
    if (
        gameState.status === "playing" ||
        gameState.status === "awaiting_completion" ||
        gameState.status === "connection_error" ||
        gameState.isRequestPending
    ) {
        return;
    }

    stopSnowfall();
    hideVictoryModal();
    stopAllAudio();

    gameState.boardSize = Number(
        document.getElementById("board-size").value
    );

    const puzzleModeSelect =
        document.getElementById("puzzle-mode");

    if (gameState.isStoryMode) {

        const chapter =
            storyChapters[gameState.storyChapter];

        gameState.puzzleMode = chapter.puzzleMode;

        puzzleModeSelect.value = chapter.puzzleMode;

    } else {

        gameState.puzzleMode = puzzleModeSelect.value;

    }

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
    gameState.themeRecord = null;
    setConnectionWarning(false);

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
        gameState.isStoryMode
            ? `Chapter ${gameState.storyChapter}: ${
                storyChapters[gameState.storyChapter].title
            }. Choose your settings before starting.`
            : "Study the puzzle before shuffling.";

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

    if (
        gameState.isRequestPending ||
        gameState.isPreviewActive
    ) {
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

    updateGameControls();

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

        updateGameControls();
    }

    if (isBoardSolved(
        gameState.board,
        gameState.boardSize
    )) {
        completeGame();
    }
}

function setConnectionWarning(visible) {

    const warning = document.getElementById(
        "connection-warning"
    );

    if (warning) {
        warning.hidden = !visible;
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

        if (gameState.isStoryMode) {

            document.getElementById("game-status").textContent =
                "Please log in to play Story Mode.";

            return;
        }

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
            gameState.difficulty,
            gameState.isStoryMode
                ? gameState.storyChapter
                : null
        );

        applyServerPuzzle(result);

    } catch (error) {

        console.error("Start game error:", error);

        if (isConnectionFailure(error)) {

            if (gameState.isStoryMode) {

                document.getElementById("game-status").textContent =
                    "Story Mode requires a database connection. Please try again later.";

                return;
            }

            startLocalPuzzle();

            setConnectionWarning(true);

            document.getElementById("game-status").textContent =
                "Visit-only puzzle started.";

            return;
        }

        document.getElementById("game-status").textContent =
            error.message || "Unable to start the puzzle.";

    } finally {

        gameState.isRequestPending = false;

        updateGameControls();
    }
}

// Record the festive theme selected at puzzle start.

function recordGameTheme() {

    const date = new Date();

    applyFestiveTheme(date);

    gameState.themeRecord = createFestiveThemeRecord(date);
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

    // Verify that the server created the requested game mode
    if (
        result.isStoryMode !== gameState.isStoryMode ||
        result.storyChapter !== (
            gameState.isStoryMode
                ? gameState.storyChapter
                : null
        )
    ) {

        throw new ApiError(
            "The server returned an incorrect story session.",
            "invalid_story_response"
        );
    }

    gameState.connectionMode = "server";
    setConnectionWarning(false);

    gameState.sessionId = result.sessionId;
    gameState.puzzleId = result.puzzleId;

    gameState.storySessionId =
        gameState.isStoryMode
            ? result.sessionId
            : null;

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
    updateMagicStarDisplay();

    gameState.hintLimit = result.hintLimit;
    gameState.previewLimit = result.previewLimit;

    gameState.hintsUsed = result.hintsUsed;
    gameState.previewsUsed = result.previewsUsed;

    gameState.assistanceUsed = false;

    gameState.completionResult = null;

    gameState.status = "playing";

    recordGameTheme();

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
        gameState.isStoryMode
            ? `Chapter ${gameState.storyChapter}: ${
                storyChapters[gameState.storyChapter].title
            }. Restore the Christmas picture!`
            : "Connected puzzle started! Restore the Christmas picture.";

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

    recordGameTheme();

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

async function completeGame() {

    if (
        gameState.status !== "playing" ||
        gameState.isRequestPending ||
        !isBoardSolved(
            gameState.board,
            gameState.boardSize
        )
    ) {
        return;
    }

    if (gameState.connectionMode === "local") {

        completeLocalGame();

        showCompletionRewards(
            gameState.completionResult
        );

        return;
    }

    gameState.isRequestPending = true;

    gameState.status = "awaiting_completion";

    stopTimer();
    stopSnowfall();
    stopAllAudio();

    renderBoard(
        gameState.board,
        gameState.boardSize
    );

    updateGameControls();

    document.getElementById("game-status").textContent =
        "Puzzle solved! Verifying your completion...";

    try {

        const result = await completeGameRequest(
            gameState.sessionId,
            gameState.resetCount,
            [...gameState.moveHistory]
        );

        applyServerCompletion(result);

    } catch (error) {

        console.error("Completion error:", error);

        gameState.status = "connection_error";

        document.getElementById("game-status").textContent =
            "Puzzle solved, but your saved completion could not be confirmed. "
            + (error.message || "Reload the page before continuing.");

    } finally {

        gameState.isRequestPending = false;

        updateGameControls();
    }
}

// Display newly unlocked gift achievements.

function showAchievementNotifications(result) {

    const newlyAwarded = result?.gifts?.newlyAwarded;

    if (
        !Array.isArray(newlyAwarded) ||
        newlyAwarded.length === 0
    ) {
        return;
    }

    const container = document.getElementById(
        "achievement-notifications"
    );

    if (!container) {
        return;
    }

    const giftNames = {
        "candy": "Candy",
        "christmas-tree": "Christmas Tree",
        "grinch": "Grinch",
        "reindeer": "Reindeer",
        "scrooge": "Scrooge",
        "sleigh": "Sleigh"
    };

    newlyAwarded.forEach(giftKey => {

        if (!Object.hasOwn(giftNames, giftKey)) {
            return;
        }

        const notification = document.createElement("div");

        notification.className = "achievement-notification";

        const image = document.createElement("img");

        image.src = `assets/images/rewards/${giftKey}.png`;
        image.alt = "";

        const content = document.createElement("div");

        const title = document.createElement("strong");

        title.textContent = "Achievement Unlocked!";

        const message = document.createElement("p");

        message.textContent =
            `You unlocked ${giftNames[giftKey]}!`;

        content.append(title, message);

        notification.append(image, content);

        container.appendChild(notification);

        // Automatically dismiss after eight seconds.

        setTimeout(() => {

            notification.classList.add("is-dismissing");

            setTimeout(() => {
                notification.remove();
            }, 400);

        }, 8000);
    });
}

function applyServerCompletion(result) {

    if (
        !result ||
        result.sessionId !== gameState.sessionId ||
        result.puzzleId !== gameState.puzzleId ||
        result.resetCount !== gameState.resetCount ||
        result.status !== "completed" ||
        result.moves !== gameState.moveHistory.length ||
        !Number.isInteger(result.elapsedTime) ||
        result.elapsedTime < 0 ||
        !result.adaptation ||
        !result.magicReward ||
        !Object.hasOwn(
            difficultyLevels,
            result.adaptation.recommendedDifficulty
        ) ||
        !Number.isInteger(result.magicReward.magicStars) ||
        result.magicReward.magicStars < 0
    ) {

        throw new ApiError(
            "The server returned an invalid completion response.",
            "invalid_completion_response"
        );
    }

    gameState.moves = result.moves;
    gameState.elapsedTime = result.elapsedTime;

    gameState.hintsUsed = result.hintsUsed;
    gameState.previewsUsed = result.previewsUsed;
    gameState.assistanceUsed = result.assistanceUsed;

    gameState.magicStars =
        result.magicReward.magicStars;

    gameState.adaptiveDifficulty =
        result.adaptation.recommendedDifficulty;

    gameState.completionResult = result;

    gameState.status = "completed";

    renderBoard(
        gameState.board,
        gameState.boardSize
    );

    updateMoveCounter(gameState.moves);

    updateCompletionTimer(
        gameState.elapsedTime
    );

    updateMagicStarDisplay();

    updateGameControls();

    document.getElementById("game-status").textContent =
        "Congratulations! Your puzzle completion has been saved.";

    showVictoryModal(gameState.completionResult);

    showCompletionRewards(gameState.completionResult);

    showAchievementNotifications(gameState.completionResult);

    playVictoryConfetti();
    playVictorySound();
}

function completeLocalGame() {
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
        "Puzzle completed in visit-only mode. Progress was not saved.";

    showVictoryModal(gameState.completionResult);
    playVictoryConfetti();
    playVictorySound();
}

function canUseMagicAssistance(powerUp) {

    if (
        !isAuthenticatedPlayer() ||
        gameState.connectionMode !== "server" ||
        gameState.status !== "playing" ||
        gameState.isAnimating ||
        gameState.isRequestPending ||
        gameState.isPreviewActive
    ) {
        return false;
    }

    if (powerUp === "preview") {

        return (
            gameState.magicStars >= 1 &&
            gameState.previewsUsed < gameState.previewLimit
        );
    }

    if (powerUp === "hint") {

        return (
            gameState.magicStars >= 2 &&
            gameState.hintsUsed < gameState.hintLimit &&
            magicHintTimeout === null
        );
    }

    return false;
}

function validateAssistanceResponse(result, powerUp) {

    const isPreview = powerUp === "preview";

    const expectedCost = isPreview ? 1 : 2;

    const currentUsed = isPreview
        ? gameState.previewsUsed
        : gameState.hintsUsed;

    const expectedLimit = isPreview
        ? gameState.previewLimit
        : gameState.hintLimit;

    if (
        !result ||
        result.success !== true ||
        result.sessionId !== gameState.sessionId ||
        result.resetCount !== gameState.resetCount ||
        result.powerUp !== powerUp ||
        result.starsSpent !== expectedCost ||
        !Number.isInteger(result.magicStars) ||
        result.magicStars < 0 ||
        result.duration !== 5 ||
        result.used !== currentUsed + 1 ||
        result.limit !== expectedLimit ||
        result.used > result.limit ||
        result.remaining !== result.limit - result.used ||
        result.assistanceUsed !== true ||
        !Number.isInteger(result.transactionId) ||
        result.transactionId < 1
    ) {

        throw new ApiError(
            "The server returned an invalid assistance response.",
            "invalid_assistance_response"
        );
    }
}

async function requestPicturePreview() {

    if (!canUseMagicAssistance("preview")) {
        return;
    }

    gameState.isRequestPending = true;

    updateGameControls();

    const magicStatus =
        document.getElementById("magic-status");

    magicStatus.textContent =
        "Activating Picture Preview...";

    let feedback = "";

    try {

        const requestId =
            `assist_${crypto.randomUUID()}`;

        const result = await previewRequest(
            gameState.sessionId,
            gameState.resetCount,
            requestId
        );

        validateAssistanceResponse(
            result,
            "preview"
        );

        gameState.magicStars = result.magicStars;

        gameState.previewsUsed = result.used;

        gameState.assistanceUsed =
            result.assistanceUsed;

        showPicturePreview(result.duration);

        feedback =
            "Picture Preview activated! 1 Magic Star spent.";

    } catch (error) {

        console.error("Picture Preview error:", error);

        handleSessionOperationError(error);

        feedback = gameState.status === "connection_error"
            ? "Purchase could not be verified. Reload before continuing."
            : error.message || "Unable to activate Picture Preview.";

    } finally {

        gameState.isRequestPending = false;

        updateGameControls();

        magicStatus.textContent = feedback;
    }
}

function validateMagicHint(hint) {

    if (
        !hint ||
        !Number.isInteger(hint.tileIndex) ||
        hint.tileIndex < 0 ||
        hint.tileIndex >= gameState.board.length ||
        !Number.isInteger(hint.tileValue) ||
        hint.tileValue <= 0 ||
        hint.emptyIndex !== gameState.emptyIndex ||
        gameState.board[hint.tileIndex] !== hint.tileValue ||
        !isLegalMove(
            hint.tileIndex,
            gameState.emptyIndex,
            gameState.boardSize
        )
    ) {

        throw new ApiError(
            "The server returned an invalid recommended move.",
            "invalid_assistance_response"
        );
    }
}

async function requestMagicHint() {

    if (!canUseMagicAssistance("hint")) {
        return;
    }

    gameState.isRequestPending = true;

    updateGameControls();

    const magicStatus =
        document.getElementById("magic-status");

    magicStatus.textContent =
        "Finding your next move...";

    let feedback = "";

    try {

        const requestId =
            `assist_${crypto.randomUUID()}`;

        const result = await hintRequest(
            gameState.sessionId,
            gameState.resetCount,
            requestId,
            [...gameState.moveHistory]
        );

        validateAssistanceResponse(
            result,
            "hint"
        );

        validateMagicHint(result.hint);

        gameState.magicStars = result.magicStars;

        gameState.hintsUsed = result.used;

        gameState.assistanceUsed =
            result.assistanceUsed;

        const hintDisplayed = showMagicHint(
            result.hint,
            result.duration
        );

        if (!hintDisplayed) {

            throw new ApiError(
                "The recommended tile could not be displayed.",
                "invalid_assistance_response"
            );
        }

        feedback =
            "Magic Hint activated! 2 Magic Stars spent.";

    } catch (error) {

        console.error("Magic Hint error:", error);

        handleSessionOperationError(error);

        feedback = gameState.status === "connection_error"
            ? "Purchase could not be verified. Reload before continuing."
            : error.message || "Unable to activate Magic Hint.";

    } finally {

        gameState.isRequestPending = false;

        updateGameControls();

        magicStatus.textContent = feedback;
    }
}

function handleSessionOperationError(error) {

    const uncertainErrors = [
        "request_timeout",
        "network_error",
        "invalid_server_response",
        "invalid_reset_response",
        "invalid_abandon_response",
        "invalid_assistance_response",
        "stale_game_attempt",
        "session_not_active",
        "insufficient_magic_stars",
        "assistance_limit_reached"
    ];

    if (
        uncertainErrors.includes(error.code) ||
        [401, 403, 404].includes(error.status) ||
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

            if (gameState.completionResult?.story) {

                window.location.href = "profile.php";

                return;
            }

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

document.getElementById("preview-button").addEventListener(
        "click",
        requestPicturePreview
);

document.getElementById("hint-button").addEventListener(
        "click",
        requestMagicHint
);

initializeStoryMode();
initializeGame();