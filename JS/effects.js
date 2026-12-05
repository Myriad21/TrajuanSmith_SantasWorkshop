let confettiTimeout = null;

const motionPreference = window.matchMedia(
    "(prefers-reduced-motion: reduce)"
);

function startSnowfall() {
    stopSnowfall();

    if (motionPreference.matches) {
        return;
    }

    const container =
        document.getElementById("snow-container");

    for (let i = 0; i < 40; i++) {
        const snowflake =
            document.createElement("span");

        snowflake.classList.add("snowflake");

        const size = 2 + Math.random() * 5;
        const duration = 6 + Math.random() * 9;

        snowflake.style.left =
            `${Math.random() * 100}%`;

        snowflake.style.width = `${size}px`;
        snowflake.style.height = `${size}px`;

        snowflake.style.animationDuration =
            `${duration}s`;

        snowflake.style.animationDelay =
            `${-Math.random() * duration}s`;

        snowflake.style.opacity =
            0.3 + Math.random() * 0.6;

        container.appendChild(snowflake);
    }
}

function stopSnowfall() {
    document.getElementById(
        "snow-container"
    ).replaceChildren();
}

function playVictoryConfetti() {
    clearConfetti();

    if (motionPreference.matches) {
        return;
    }

    const container =
        document.getElementById("confetti-container");

    const colors = [
        "#A62C2B",
        "#34794E",
        "#E6C36A",
        "#FFFFFF"
    ];

    for (let i = 0; i < 80; i++) {
        const piece =
            document.createElement("span");

        piece.classList.add("confetti-piece");

        piece.style.left =
            `${Math.random() * 100}%`;

        piece.style.backgroundColor =
            colors[i % colors.length];

        piece.style.animationDuration =
            `${2 + Math.random() * 2}s`;

        piece.style.animationDelay =
            `${Math.random()}s`;

        piece.style.setProperty(
            "--rotation",
            `${360 + Math.random() * 720}deg`
        );

        piece.style.setProperty(
            "--drift",
            `${Math.random() * 200 - 100}px`
        );

        container.appendChild(piece);
    }

    confettiTimeout = setTimeout(
        clearConfetti,
        5500
    );
}

function clearConfetti() {
    if (confettiTimeout !== null) {
        clearTimeout(confettiTimeout);
        confettiTimeout = null;
    }

    document.getElementById(
        "confetti-container"
    ).replaceChildren();
}

async function animateTileMovement(tileElement, oldPosition) {
    if (!tileElement || motionPreference.matches) {
        return;
    }

    const newPosition =
        tileElement.getBoundingClientRect();

    const differenceX =
        oldPosition.left - newPosition.left;

    const differenceY =
        oldPosition.top - newPosition.top;

    const animation = tileElement.animate(
        [
            {
                transform: `translate(${differenceX}px, ${differenceY}px)`,
                zIndex: 5
            },
            {
                transform: "translate(0, 0)",
                zIndex: 5
            }
        ],
        {
            duration: 180,
            easing: "ease-out"
        }
    );

    try {
        await animation.finished;
    } catch {
        // Animation was interrupted.
    }
}

motionPreference.addEventListener(
    "change",
    function (event) {
        if (event.matches) {
            stopSnowfall();
            clearConfetti();

        } else if (gameState.status === "playing") {
            startSnowfall();
        }
    }
);
