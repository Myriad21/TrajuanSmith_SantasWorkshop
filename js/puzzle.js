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

