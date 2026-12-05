function generateSolvedBoard(size) {
    const board = [];
    const totalTiles = size * size;

    for (let i = 1; i < totalTiles; i++) {
        board.push(i);
    }

    board.push(0);

    return board;
}

function validateBoardState(board, size) {
    const supportedSizes = [3, 4, 6, 8, 10];

    if (!supportedSizes.includes(size)) {
        return false;
    }

    const totalTiles = size * size;

    if (!Array.isArray(board) || board.length !== totalTiles) {
        return false;
    }

    const seenTiles = new Set();

    for (const tile of board) {
        if (!Number.isInteger(tile) || tile < 0 || tile >= totalTiles) {
            return false;
        }

        if (seenTiles.has(tile)) {
            return false;
        }

        seenTiles.add(tile);
    }

    return seenTiles.size === totalTiles;
}

function isLegalMove(tileIndex, emptyIndex, size) {
    const totalTiles = size * size;

    if (
        !Number.isInteger(tileIndex) ||
        !Number.isInteger(emptyIndex) ||
        tileIndex < 0 ||
        tileIndex >= totalTiles ||
        emptyIndex < 0 ||
        emptyIndex >= totalTiles
    ) {
        return false;
    }

    const tileRow = Math.floor(tileIndex / size);
    const tileCol = tileIndex % size;

    const emptyRow = Math.floor(emptyIndex / size);
    const emptyCol = emptyIndex % size;

    const rowDifference = Math.abs(tileRow - emptyRow);
    const colDifference = Math.abs(tileCol - emptyCol);

    return rowDifference + colDifference === 1;
}

function moveTile(board, tileIndex, size) {
    if (!validateBoardState(board, size)) {
        return null;
    }

    const emptyIndex = board.indexOf(0);

    if (!isLegalMove(tileIndex, emptyIndex, size)) {
        return null;
    }

    const updatedBoard = [...board];

    updatedBoard[emptyIndex] = updatedBoard[tileIndex];
    updatedBoard[tileIndex] = 0;

    return updatedBoard;
}

function isSolved(board, size) {
    if (!validateBoardState(board, size)) {
        return false;
    }

    for (let i = 0; i < board.length - 1; i++) {
        if (board[i] !== i + 1) {
            return false;
        }
    }

    return board[board.length - 1] === 0;
}

function shuffleBoard(size, shuffleCount = size * size * 3) {
    if (
        ![3, 4, 6, 8, 10].includes(size) ||
        !Number.isInteger(shuffleCount) ||
        shuffleCount < 1
    ) {
        throw new Error("Invalid shuffle configuration.");
    }

    let board = generateSolvedBoard(size);

    const shuffleHistory = [];

    let previousDirection = null;

    for (let i = 0; i < shuffleCount; i++) {
        let emptyIndex = board.indexOf(0);

        const row = Math.floor(emptyIndex / size);
        const col = emptyIndex % size;

        const directions = [
            { step: -1, distance: col },
            { step: 1, distance: size - 1 - col },
            { step: -size, distance: row },
            { step: size, distance: size - 1 - row }
        ];

        const availableDirections = directions.filter(
            direction =>
                direction.distance > 0 &&
                direction.step !== -previousDirection
        );

        const direction = availableDirections[
            Math.floor(Math.random() * availableDirections.length)
        ];

        const distance =
            Math.floor(Math.random() * direction.distance) + 1;

        for (let j = 0; j < distance; j++) {
            const nextIndex = emptyIndex + direction.step;

            board = moveTile(board, nextIndex, size);

            shuffleHistory.push(emptyIndex);

            emptyIndex = nextIndex;
        }

        previousDirection = direction.step;
    }

    if (isSolved(board, size)) {
        const emptyIndex = board.indexOf(0);

        board = moveTile(board, emptyIndex - 1, size);

        shuffleHistory.push(emptyIndex);
    }

    return {
        board: board,
        solutionPath: [...shuffleHistory].reverse()
    };
}

function isBoardSolved(board, size) {
    if (!validateBoardState(board, size)) {
        return false;
    }

    for (let i = 0; i < board.length - 1; i++) {
        if (board[i] !== i + 1) {
            return false;
        }
    }

    return board[board.length - 1] === 0;
}