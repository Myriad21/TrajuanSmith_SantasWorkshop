document.addEventListener("DOMContentLoaded", function () {
    const body = document.body;
    const scenes = Array.from(
        document.querySelectorAll(".home-scene[data-background]")
    );
    const entrance = document.getElementById("entrance");
    const noButton = document.getElementById("entrance-no");
    const countdown = document.getElementById("christmas-countdown");
    const countdownFields = {
        days: countdown?.querySelector('[data-countdown="days"]'),
        hours: countdown?.querySelector('[data-countdown="hours"]'),
        minutes: countdown?.querySelector('[data-countdown="minutes"]'),
        seconds: countdown?.querySelector('[data-countdown="seconds"]')
    };

    if (scenes.length === 0) {
        return;
    }

    const visibleScenes = new Map();

    const sceneObserver = new IntersectionObserver(
        function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    visibleScenes.set(entry.target, entry);
                } else {
                    visibleScenes.delete(entry.target);
                }
            });

            const viewportCenter = window.innerHeight / 2;
            const currentScene = Array.from(visibleScenes.values())
                .sort(function (first, second) {
                    const firstCenter =
                        first.boundingClientRect.top +
                        first.boundingClientRect.height / 2;
                    const secondCenter =
                        second.boundingClientRect.top +
                        second.boundingClientRect.height / 2;

                    return (
                        Math.abs(firstCenter - viewportCenter) -
                        Math.abs(secondCenter - viewportCenter)
                    );
                })[0];

            if (currentScene) {
                body.dataset.homeScene =
                    currentScene.target.dataset.background;
            }

            const entranceEntry = visibleScenes.get(entrance);
            if (
                !entranceEntry ||
                entranceEntry.intersectionRatio < 0.15
            ) {
                resetNoButton();
            }
        },
        {
            threshold: [0, 0.15, 0.35, 0.6, 0.85]
        }
    );

    scenes.forEach(function (scene) {
        sceneObserver.observe(scene);
    });

    const revealObserver = new IntersectionObserver(
        function (entries, observer) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add("is-visible");
                    observer.unobserve(entry.target);
                }
            });
        },
        {
            threshold: 0.2
        }
    );

    document.querySelectorAll(".reveal-on-scroll").forEach(function (element) {
        revealObserver.observe(element);
    });

    function updateCountdown() {
        if (!countdown) {
            return;
        }

        const christmas = new Date(2026, 11, 25, 0, 0, 0);
        const remaining = Math.max(0, christmas.getTime() - Date.now());
        const secondsRemaining = Math.floor(remaining / 1000);
        const days = Math.floor(secondsRemaining / 86400);
        const hours = Math.floor((secondsRemaining % 86400) / 3600);
        const minutes = Math.floor((secondsRemaining % 3600) / 60);
        const seconds = secondsRemaining % 60;

        countdownFields.days.textContent = String(days).padStart(2, "0");
        countdownFields.hours.textContent = String(hours).padStart(2, "0");
        countdownFields.minutes.textContent =
            String(minutes).padStart(2, "0");
        countdownFields.seconds.textContent =
            String(seconds).padStart(2, "0");

        if (remaining === 0) {
            countdown.setAttribute("aria-label", "Christmas is here!");
        } else {
            countdown.setAttribute(
                "aria-label",
                days + " days, " + hours + " hours, " +
                    minutes + " minutes, and " + seconds +
                    " seconds until Christmas"
            );
        }
    }

    updateCountdown();
    window.setInterval(updateCountdown, 1000);

    if (!entrance || !noButton) {
        return;
    }

    const buttonMessages = [
        "Really?",
        "Are you sure?",
        "You won't receive gift this year!",
        "Ok you win."
    ];
    let hoverCount = 0;
    let originalButtonText = noButton.textContent.trim();
    let isMoving = false;
    let canAdvanceOnPointerEnter = true;

    function resetNoButton() {
        if (!noButton || hoverCount === 0) {
            return;
        }

        hoverCount = 0;
        isMoving = false;
        canAdvanceOnPointerEnter = true;
        noButton.classList.remove("is-dodging", "is-moving");
        noButton.style.removeProperty("left");
        noButton.style.removeProperty("top");
        noButton.style.removeProperty("pointer-events");
        noButton.textContent = originalButtonText;
    }

    function pickSafePosition(
        buttonWidth,
        buttonHeight,
        pointerX,
        pointerY
    ) {
        const header = document.querySelector(".site-header");
        const footer = document.querySelector(".site-footer");
        const viewportWidth =
            document.documentElement.clientWidth || window.innerWidth;
        const viewportHeight =
            document.documentElement.clientHeight || window.innerHeight;
        const minimumTop = (header?.getBoundingClientRect().bottom || 0) + 18;
        const maximumTop = Math.max(
            minimumTop,
            viewportHeight -
                (footer?.getBoundingClientRect().height || 0) -
                buttonHeight -
                18
        );
        const maximumLeft = Math.max(16, viewportWidth - buttonWidth - 16);
        const currentRect = noButton.getBoundingClientRect();
        let bestPosition = {
            left: 16 + Math.random() * Math.max(0, maximumLeft - 16),
            top: minimumTop + Math.random() * Math.max(0, maximumTop - minimumTop)
        };
        let bestDistance = -1;

        for (let attempt = 0; attempt < 24; attempt += 1) {
            const candidate = {
                left: 16 + Math.random() * Math.max(0, maximumLeft - 16),
                top: minimumTop +
                    Math.random() * Math.max(0, maximumTop - minimumTop)
            };
            const distance = Math.hypot(
                candidate.left - currentRect.left,
                candidate.top - currentRect.top
            );
            const pointerIsNearCandidate =
                Number.isFinite(pointerX) &&
                Number.isFinite(pointerY) &&
                pointerX >= candidate.left - 24 &&
                pointerX <= candidate.left + buttonWidth + 24 &&
                pointerY >= candidate.top - 24 &&
                pointerY <= candidate.top + buttonHeight + 24;

            if (!pointerIsNearCandidate && distance > bestDistance) {
                bestPosition = candidate;
                bestDistance = distance;
            }
        }

        return bestPosition;
    }

    function moveNoButton(event) {
        if (isMoving || hoverCount >= 4) {
            return;
        }

        hoverCount += 1;
        noButton.textContent = buttonMessages[hoverCount - 1];

        if (hoverCount === 4) {
            noButton.classList.remove("is-dodging", "is-moving");
            noButton.style.removeProperty("left");
            noButton.style.removeProperty("top");
            noButton.style.removeProperty("pointer-events");
            return;
        }

        if (hoverCount === 1) {
            originalButtonText = "No";
            noButton.classList.add("is-dodging");
            const initialRect = noButton.getBoundingClientRect();
            noButton.style.left = initialRect.left + "px";
            noButton.style.top = initialRect.top + "px";
        }

        const buttonRect = noButton.getBoundingClientRect();
        const destination = pickSafePosition(
            buttonRect.width,
            buttonRect.height,
            event?.clientX,
            event?.clientY
        );

        isMoving = true;
        canAdvanceOnPointerEnter = false;
        noButton.classList.add("is-moving");
        noButton.style.left = destination.left + "px";
        noButton.style.top = destination.top + "px";

        window.setTimeout(function () {
            isMoving = false;
            noButton.classList.remove("is-moving");
        }, 460);
    }

    noButton.addEventListener("pointerenter", function (event) {
        if (
            event.pointerType === "mouse" &&
            canAdvanceOnPointerEnter
        ) {
            canAdvanceOnPointerEnter = false;
            moveNoButton(event);
        }
    });

    noButton.addEventListener("pointerleave", function (event) {
        if (event.pointerType === "mouse" && !isMoving) {
            canAdvanceOnPointerEnter = true;
        }
    });

    document.addEventListener("pointermove", function (event) {
        if (event.pointerType !== "mouse" || isMoving || hoverCount >= 4) {
            return;
        }

        const buttonRect = noButton.getBoundingClientRect();
        const pointerIsOutsideButton =
            event.clientX < buttonRect.left ||
            event.clientX > buttonRect.right ||
            event.clientY < buttonRect.top ||
            event.clientY > buttonRect.bottom;

        if (pointerIsOutsideButton) {
            canAdvanceOnPointerEnter = true;
        }
    });

    noButton.addEventListener("click", function (event) {
        if (hoverCount < 4) {
            moveNoButton(event);
            return;
        }

        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });
    });

    window.addEventListener("resize", function () {
        if (hoverCount > 0 && hoverCount < 4) {
            resetNoButton();
        }
    });
});
