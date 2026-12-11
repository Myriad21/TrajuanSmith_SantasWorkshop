document.addEventListener("DOMContentLoaded", function () {
    const performanceRows = Array.from(
        document.querySelectorAll(".performance-row")
    );
    const previousButton = document.getElementById("performance-prev");
    const nextButton = document.getElementById("performance-next");
    const pageStatus = document.getElementById("performance-page-status");
    const rowsPerPage = 10;
    let currentPage = 0;

    function renderPerformancePage() {
        if (performanceRows.length === 0) {
            if (pageStatus) {
                pageStatus.textContent = "No games";
            }
            return;
        }

        const pageCount = Math.ceil(performanceRows.length / rowsPerPage);
        currentPage = Math.min(currentPage, pageCount - 1);
        const startIndex = currentPage * rowsPerPage;
        const endIndex = startIndex + rowsPerPage;

        performanceRows.forEach((row, index) => {
            row.hidden = index < startIndex || index >= endIndex;
        });

        if (pageStatus) {
            pageStatus.textContent =
                `Page ${currentPage + 1} of ${pageCount}`;
        }

        if (previousButton) {
            previousButton.disabled = currentPage === 0;
        }

        if (nextButton) {
            nextButton.disabled = currentPage >= pageCount - 1;
        }
    }

    if (previousButton) {
        previousButton.addEventListener("click", function () {
            if (currentPage > 0) {
                currentPage--;
                renderPerformancePage();
            }
        });
    }

    if (nextButton) {
        nextButton.addEventListener("click", function () {
            const pageCount = Math.ceil(
                performanceRows.length / rowsPerPage
            );

            if (currentPage < pageCount - 1) {
                currentPage++;
                renderPerformancePage();
            }
        });
    }

    renderPerformancePage();

    const form =
        document.getElementById("display-name-form");

    const input =
        document.getElementById("display-name-input");

    const button =
        document.getElementById("display-name-button");

    const headingName =
        document.getElementById("profile-display-name");

    const status =
        document.getElementById("profile-status");

    if (form && input && button && headingName) {
        let isEditing = false;

        form.addEventListener("submit", function (event) {
            if (!isEditing) {
                event.preventDefault();

                isEditing = true;
                input.disabled = false;
                button.textContent = "Save name";
                button.setAttribute("aria-pressed", "true");

                input.focus();
                input.select();
                return;
            }

            if (!form.checkValidity()) {
                event.preventDefault();

                if (status) {
                    status.textContent =
                        "Use 1-50 safe letters, numbers, spaces, underscores, apostrophes, or hyphens.";
                    status.classList.add("is-error");
                }

                input.focus();
                return;
            }

            headingName.textContent = input.value.trim();
        });
    }

    const storyStatus = document.getElementById("story-status");
    const storyButtons = document.querySelectorAll(
        "[data-story-chapter][data-puzzle-mode]"
    );

    function openStoryGame(chapter, sessionId) {
        const parameters = new URLSearchParams({
            storyChapter: String(chapter),
            sessionId: String(sessionId)
        });

        window.location.assign(`game.php?${parameters.toString()}`);
    }

    storyButtons.forEach(button => {
        button.addEventListener("click", async function () {
            if (button.disabled) {
                return;
            }

            const chapter = Number(button.dataset.storyChapter);
            const puzzleMode = button.dataset.puzzleMode;
            const existingSessionId = Number(button.dataset.sessionId);
            const originalButtonText = button.textContent.trim();

            if (!Number.isInteger(chapter) || chapter < 1 || chapter > 3) {
                if (storyStatus) {
                    storyStatus.textContent =
                        "This story chapter could not be opened.";
                    storyStatus.classList.add("is-error");
                }
                return;
            }

            if (existingSessionId > 0) {
                openStoryGame(chapter, existingSessionId);
                return;
            }

            button.disabled = true;
            button.textContent = "Preparing puzzle...";

            if (storyStatus) {
                storyStatus.textContent =
                    `Preparing Chapter ${chapter}...`;
                storyStatus.classList.remove("is-error");
            }

            try {
                const game = await startGameRequest(
                    puzzleMode,
                    4,
                    "adaptive"
                );

                if (
                    !game ||
                    !Number.isInteger(game.sessionId) ||
                    game.sessionId < 1 ||
                    game.puzzleMode !== puzzleMode ||
                    game.boardSize !== 4 ||
                    game.difficultyMode !== "adaptive" ||
                    game.status !== "playing"
                ) {
                    throw new ApiError(
                        "The server returned an invalid story puzzle.",
                        "invalid_story_game_response"
                    );
                }

                await sendApiRequest("link_story_session.php", {
                    chapter,
                    sessionId: game.sessionId
                });

                openStoryGame(chapter, game.sessionId);
            } catch (error) {
                console.error("Start story chapter error:", error);

                button.disabled = false;
                button.textContent = originalButtonText;

                if (storyStatus) {
                    storyStatus.textContent =
                        error.message || "Unable to start this story puzzle.";
                    storyStatus.classList.add("is-error");
                }
            }
        });
    });

    const hour = new Date().getHours();
    const isNight = hour < 6 || hour >= 18;

    document.body.classList.toggle("profile-day", !isNight);
    document.body.classList.toggle("profile-night", isNight);
});
