const audioState = {
    enabled: false,
    volume: 0.4,
    currentStage: null,
    fadeMultiplier: 0,
    transitionTimeout: null,
    playbackId: 0
};

const musicTracks = {
    calm: new Audio("assets/audio/christmas_calm.mp3"),
    medium: new Audio("assets/audio/christmas_Med.mp3"),
    rush: new Audio("assets/audio/christmas_Rush.mp3")
};

const musicOrder = ["calm", "medium", "rush"];

const audioConfig = {
    calmDuration: 120,
    fadeDuration: 3,
    silenceDuration: 2000
};

const victorySound = new Audio(
    "assets/audio/victory.mp3"
);

Object.values(musicTracks).forEach(function (track) {
    track.loop = false;
    track.volume = 0;
    track.preload = "metadata";
});

victorySound.volume = audioState.volume;
victorySound.preload = "none";


// Stop background music and cancel pending transitions

function stopBackgroundMusic() {
    audioState.playbackId++;

    clearTimeout(audioState.transitionTimeout);
    audioState.transitionTimeout = null;

    audioState.currentStage = null;
    audioState.fadeMultiplier = 0;

    Object.values(musicTracks).forEach(function (track) {
        track.pause();
        track.currentTime = 0;
        track.volume = 0;
    });
}


// Determine how long a track should play

function getTrackDuration(stage) {
    const track = musicTracks[stage];

    if (stage === "calm") {
        if (Number.isFinite(track.duration)) {
            return Math.min(
                audioConfig.calmDuration,
                track.duration
            );
        }

        return audioConfig.calmDuration;
    }

    return track.duration;
}


// Calculate fade-in and fade-out volume

function updateTrackFade(stage) {
    if (
        !audioState.enabled ||
        audioState.currentStage !== stage ||
        gameState.status !== "playing"
    ) {
        return;
    }

    const track = musicTracks[stage];

    const duration = getTrackDuration(stage);
    const currentTime = track.currentTime;

    const fadeIn = Math.min(
        currentTime / audioConfig.fadeDuration,
        1
    );

    let fadeOut = 1;

    if (Number.isFinite(duration)) {
        fadeOut = Math.max(
            0,
            Math.min(
                (duration - currentTime) /
                audioConfig.fadeDuration,
                1
            )
        );
    }

    audioState.fadeMultiplier = Math.min(
        fadeIn,
        fadeOut
    );

    track.volume =
        audioState.volume *
        audioState.fadeMultiplier;

    if (
        Number.isFinite(duration) &&
        currentTime >= duration
    ) {
        transitionToNextTrack(stage);
    }
}


// Transition to the next music track

function transitionToNextTrack(stage) {
    if (
        !audioState.enabled ||
        audioState.currentStage !== stage ||
        gameState.status !== "playing"
    ) {
        return;
    }

    const track = musicTracks[stage];

    audioState.currentStage = null;
    audioState.fadeMultiplier = 0;

    track.volume = 0;
    track.pause();
    track.currentTime = 0;

    const currentIndex = musicOrder.indexOf(stage);

    const nextIndex =
        (currentIndex + 1) % musicOrder.length;

    const nextStage = musicOrder[nextIndex];

    audioState.transitionTimeout = setTimeout(
        function () {
            audioState.transitionTimeout = null;

            if (
                audioState.enabled &&
                gameState.status === "playing"
            ) {
                playBackgroundMusic(nextStage);
            }
        },
        audioConfig.silenceDuration
    );
}


// Play a selected music track

function playBackgroundMusic(stage = "calm") {
    if (
        !audioState.enabled ||
        gameState.status !== "playing"
    ) {
        return;
    }

    stopBackgroundMusic();

    const track = musicTracks[stage];
    const playbackId = audioState.playbackId;

    audioState.currentStage = stage;

    track.currentTime = 0;
    track.volume = 0;

    track.play().catch(function (error) {
        if (
            audioState.enabled &&
            audioState.playbackId === playbackId &&
            audioState.currentStage === stage
        ) {
            stopBackgroundMusic();

            document.getElementById("audio-status")
                .textContent = "Unable to play music.";

            console.error(
                "Music playback failed:",
                error
            );
        }
    });
}


// Monitor track playback

Object.entries(musicTracks).forEach(
    function ([stage, track]) {

        track.addEventListener(
            "timeupdate",
            function () {
                updateTrackFade(stage);
            }
        );

        track.addEventListener(
            "ended",
            function () {
                transitionToNextTrack(stage);
            }
        );
    }
);


// Victory audio

function playVictorySound() {
    stopBackgroundMusic();

    if (!audioState.enabled) {
        return;
    }

    victorySound.currentTime = 0;

    victorySound.play().catch(function (error) {
        console.error("Victory audio failed:", error);
    });
}


// Stop all audio

function stopAllAudio() {
    stopBackgroundMusic();

    victorySound.pause();
    victorySound.currentTime = 0;
}


// Enable or disable audio

function toggleAudio() {
    audioState.enabled = !audioState.enabled;

    const audioButton =
        document.getElementById("audio-toggle");

    const audioStatus =
        document.getElementById("audio-status");

    audioButton.setAttribute(
        "aria-pressed",
        String(audioState.enabled)
    );

    if (audioState.enabled) {
        audioButton.textContent = "Disable Audio";
        audioStatus.textContent = "Audio enabled";

        if (gameState.status === "playing") {
            playBackgroundMusic("calm");
        }

    } else {
        stopAllAudio();

        audioButton.textContent = "Enable Audio";
        audioStatus.textContent = "Audio disabled";
    }
}


// Update volume

function updateAudioVolume(value) {
    audioState.volume = Number(value) / 100;

    if (audioState.currentStage !== null) {
        const track =
            musicTracks[audioState.currentStage];

        track.volume =
            audioState.volume *
            audioState.fadeMultiplier;
    }

    victorySound.volume = audioState.volume;

    document.getElementById("volume-value")
        .textContent = `${value}%`;
}


// Audio control event listeners

document.getElementById("audio-volume")
    .addEventListener("input", function (event) {
        updateAudioVolume(event.target.value);
    });

document.getElementById("audio-toggle")
    .addEventListener("click", toggleAudio);