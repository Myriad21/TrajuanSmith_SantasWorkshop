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

    function openStoryGame(chapter) {

        const parameters = new URLSearchParams({
            storyChapter: String(chapter)
        });

        window.location.assign(
            `game.php?${parameters.toString()}`
        );
    }

    storyButtons.forEach(button => {

        button.addEventListener("click", function () {

            if (button.disabled) {
                return;
            }

            const chapter = Number(
                button.dataset.storyChapter
            );

            if (
                !Number.isInteger(chapter) ||
                chapter < 1 ||
                chapter > 3
            ) {

                if (storyStatus) {

                    storyStatus.textContent =
                        "This story chapter could not be opened.";

                    storyStatus.classList.add("is-error");
                }

                return;
            }

            openStoryGame(chapter);
        });
    });

// Gift achievement tooltips

const giftTooltip = document.createElement("div");

giftTooltip.className = "gift-tooltip";
giftTooltip.hidden = true;
giftTooltip.setAttribute("aria-hidden", "true");

document.body.appendChild(giftTooltip);

function positionGiftTooltip(x, y) {

    const offset = 14;
    const margin = 8;

    const tooltipWidth = giftTooltip.offsetWidth;
    const tooltipHeight = giftTooltip.offsetHeight;

    let left = x + offset;
    let top = y + offset;

    // Prevent the tooltip from leaving the screen.

    if (left + tooltipWidth > window.innerWidth - margin) {
        left = window.innerWidth - tooltipWidth - margin;
    }

    if (top + tooltipHeight > window.innerHeight - margin) {
        top = y - tooltipHeight - offset;
    }

    giftTooltip.style.left = `${Math.max(margin, left)}px`;
    giftTooltip.style.top = `${Math.max(margin, top)}px`;
}

function showGiftTooltip(gift, x, y) {

    giftTooltip.textContent = gift.dataset.tooltip;

    giftTooltip.classList.toggle(
        "is-earned",
        gift.classList.contains("is-earned")
    );

    giftTooltip.hidden = false;

    positionGiftTooltip(x, y);
}

function hideGiftTooltip() {
    giftTooltip.hidden = true;
}

document.querySelectorAll(".gift-item[data-tooltip]")
    .forEach(gift => {

        gift.addEventListener("mouseenter", function (event) {

            showGiftTooltip(
                gift,
                event.clientX,
                event.clientY
            );
        });

        gift.addEventListener("mousemove", function (event) {

            positionGiftTooltip(
                event.clientX,
                event.clientY
            );
        });

        gift.addEventListener("mouseleave", hideGiftTooltip);

        // Keyboard accessibility.

        gift.addEventListener("focus", function () {

            const rect = gift.getBoundingClientRect();

            showGiftTooltip(
                gift,
                rect.left + rect.width / 2,
                rect.bottom
            );
        });

        gift.addEventListener("blur", hideGiftTooltip);

        gift.addEventListener("keydown", function (event) {

            if (event.key === "Escape") {
                hideGiftTooltip();
            }
        });
    });

window.addEventListener("scroll", hideGiftTooltip, true);
window.addEventListener("resize", hideGiftTooltip);

    const hour = new Date().getHours();
    const isNight = hour < 6 || hour >= 18;

    document.body.classList.toggle("profile-day", !isNight);
    document.body.classList.toggle("profile-night", isNight);
});
