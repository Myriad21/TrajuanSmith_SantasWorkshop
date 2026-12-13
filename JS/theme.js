// Centralized festive day/night theme system.

function getFestiveTheme(date = new Date()) {

    const hour = date.getHours();

    return hour < 6 || hour >= 18
        ? "night"
        : "day";
}

function createFestiveThemeRecord(date = new Date()) {

    const theme = getFestiveTheme(date);

    return {
        theme: theme,

        themeName: theme === "day"
            ? "Winter Day"
            : "Winter Night",

        localTime: date.toLocaleString(),

        timestamp: date.toISOString(),

        timezone: Intl.DateTimeFormat()
            .resolvedOptions().timeZone,

        hour: date.getHours(),

        rule: "local_time_of_day"
    };
}

function applyFestiveTheme(date = new Date()) {

    const theme = getFestiveTheme(date);

    document.body.classList.toggle(
        "profile-day",
        theme === "day"
    );

    document.body.classList.toggle(
        "profile-night",
        theme === "night"
    );

    return theme;
}

document.addEventListener("DOMContentLoaded", function () {

    applyFestiveTheme();

    // Check for time-based theme transitions.
    setInterval(applyFestiveTheme, 60000);

    // Recheck when the player returns to the page.
    document.addEventListener("visibilitychange", function () {

        if (!document.hidden) {
            applyFestiveTheme();
        }
    });
});