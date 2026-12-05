let timerInterval = null;

let timerStartedAt = null;

function startTimer() {
    stopTimer();

    gameState.elapsedTime = 0;

    timerStartedAt = performance.now();

    updateTimerDisplay(gameState.elapsedTime);

    timerInterval = setInterval(function () {
        updateElapsedTime();
    }, 250);
}

function updateElapsedTime() {
    if (timerStartedAt === null) {
        return;
    }

    gameState.elapsedTime = Math.floor(
        (performance.now() - timerStartedAt) / 1000
    );

    updateTimerDisplay(gameState.elapsedTime);
}

function stopTimer() {
    if (timerStartedAt !== null) {
        updateElapsedTime();
    }

    if (timerInterval !== null) {
        clearInterval(timerInterval);
    }

    timerInterval = null;
    timerStartedAt = null;
}

function resetTimer() {
    stopTimer();

    gameState.elapsedTime = 0;

    updateTimerDisplay(0);
}