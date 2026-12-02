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