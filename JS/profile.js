document.addEventListener("DOMContentLoaded", function () {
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

    const hour = new Date().getHours();
    const isNight = hour < 6 || hour >= 18;

    document.body.classList.toggle("profile-day", !isNight);
    document.body.classList.toggle("profile-night", isNight);
});
