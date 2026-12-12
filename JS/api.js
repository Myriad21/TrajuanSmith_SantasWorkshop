const API_BASE_URL = "api/";

const API_TIMEOUT = 10000;

class ApiError extends Error {

    constructor(message, code, status = 0) {

        super(message);

        this.name = "ApiError";

        this.code = code;

        this.status = status;
    }
}

function isConnectionFailure(error) {

    if (!(error instanceof ApiError)) {

        return false;
    }

    const connectionErrorCodes = [
        "network_error",
        "request_timeout",
        "database_unavailable",
        "service_unavailable"
    ];

    return (
        connectionErrorCodes.includes(error.code) ||
        [502, 503, 504].includes(error.status)
    );
}

function getCsrfToken() {

    const tokenElement = document.querySelector(
        'meta[name="csrf-token"]'
    );

    return tokenElement?.content || "";
}

function isAuthenticatedPlayer() {

    const authElement = document.querySelector(
        'meta[name="authenticated"]'
    );

    return authElement?.content === "true";
}

async function sendApiRequest(endpoint, payload = {}) {

    const controller = new AbortController();

    const timeoutId = setTimeout(() => {

        controller.abort();

    }, API_TIMEOUT);

    try {

        const response = await fetch(
            API_BASE_URL + endpoint,
            {
                method: "POST",

                credentials: "same-origin",

                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-Token": getCsrfToken()
                },

                body: JSON.stringify(payload),

                signal: controller.signal,

                cache: "no-store"
            }
        );

        let result;

        try {

            result = await response.json();

        } catch (error) {

            if (error.name === "AbortError") {

                throw error;
            }

            throw new ApiError(
                "The server returned an invalid response.",
                "invalid_server_response",
                response.status
            );
        }

        if (
            !response.ok ||
            result?.success !== true
        ) {

            throw new ApiError(
                result?.message || "The request failed.",
                result?.error || "request_failed",
                response.status
            );
        }

        return result.data;

    } catch (error) {

        if (error.name === "AbortError") {

            throw new ApiError(
                "The server took too long to respond.",
                "request_timeout"
            );
        }

        if (error instanceof ApiError) {

            throw error;
        }

        throw new ApiError(
            "Unable to communicate with the server.",
            "network_error"
        );

    } finally {

        clearTimeout(timeoutId);
    }
}

function startGameRequest(
    puzzleMode,
    boardSize,
    difficultyMode,
    difficulty,
    storyChapter = null
) {

    return sendApiRequest("start_game.php", {

        puzzleMode,
        boardSize,
        difficultyMode,
        difficulty,
        storyChapter

    });
}

function resetGameRequest(sessionId) {

    return sendApiRequest("reset_game.php", {

        sessionId

    });
}

function abandonGameRequest(
    sessionId,
    moves,
    elapsedTime
) {

    return sendApiRequest("abandon_game.php", {

        sessionId,
        moves,
        elapsedTime

    });
}

function completeGameRequest(
    sessionId,
    resetCount,
    moveHistory
) {

    return sendApiRequest("complete_game.php", {

        sessionId,
        resetCount,
        moveHistory

    });
}

function previewRequest(
    sessionId,
    resetCount,
    requestId
) {

    return sendApiRequest("preview.php", {

        sessionId,
        resetCount,
        requestId

    });
}

function hintRequest(
    sessionId,
    resetCount,
    requestId,
    moveHistory) 
{
    return sendApiRequest("hint.php", {

        sessionId,
        resetCount,
        requestId,
        moveHistory

    });
}

