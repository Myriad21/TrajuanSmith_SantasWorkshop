const gameState = {
    boardSize: 4,
    board: [],
    initialBoard: [],
    emptyIndex: null,
    moves: 0,
    elapsedTime: 0,
    difficulty: 2,
    puzzleMode: "village",
    status: "idle"
};

const difficultyLevels = {
    1: { boardSize: 3, name: "Beginner" },
    2: { boardSize: 4, name: "Easy" },
    3: { boardSize: 6, name: "Medium" },
    4: { boardSize: 8, name: "Hard" },
    5: { boardSize: 10, name: "Expert" }
};

function initializeGame() {
    const board = generateSolvedBoard(gameState.boardSize);

    if (!validateBoardState(board, gameState.boardSize)) {
        console.error("Invalid puzzle board generated.");

        document.getElementById("game-status").textContent =
            "Unable to initialize puzzle.";

        return;
    }

    gameState.board = board;

    gameState.emptyIndex = gameState.board.indexOf(0);

    renderBoard(gameState.board, gameState.boardSize);

    console.log("Game initialized:", gameState);
    console.log("Board validation passed.");
}

initializeGame();