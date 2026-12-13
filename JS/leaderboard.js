document.addEventListener("DOMContentLoaded", function () {
    const boardSizeSelect = document.getElementById("board-size-filter");
    const difficultySelect = document.getElementById("difficulty-filter");
    const assistanceSelect = document.getElementById("assistance-filter");
    const tableBody = document.getElementById("leaderboard-table-body");
    const statusElement = document.getElementById("leaderboard-status");

    function formatElapsedTime(totalSeconds) {
        const hours = Math.floor(totalSeconds / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        if (hours > 0) {
            return `${hours}:${String(minutes).padStart(2, "0")}:${String(seconds).padStart(2, "0")}`;
        }

        return `${String(minutes).padStart(2, "0")}:${String(seconds).padStart(2, "0")}`;
    }

    function getMedal(rank) {
        if (rank === 1) {
            return '<span class="leaderboard-medal" aria-label="Gold medal">&#129351;</span>';
        }
        if (rank === 2) {
            return '<span class="leaderboard-medal" aria-label="Silver medal">&#129352;</span>';
        }
        if (rank === 3) {
            return '<span class="leaderboard-medal" aria-label="Bronze medal">&#129353;</span>';
        }
        return "";
    }

    function escapeHtml(value) {
        const element = document.createElement("span");
        element.textContent = String(value);
        return element.innerHTML;
    }

    async function loadLeaderboard() {
        if (!tableBody) {
            return;
        }

        const boardSize = boardSizeSelect?.value || "all";
        const difficulty = difficultySelect?.value || "all";
        const assistance = assistanceSelect?.value || "all";
        const parameters = new URLSearchParams({
            boardSize,
            difficulty,
            assistance
        });

        if (statusElement) {
            statusElement.textContent = "Loading the Nice List...";
        }
        tableBody.innerHTML =
            '<tr class="leaderboard-empty-row"><td colspan="5">Loading...</td></tr>';

        try {
            const response = await fetch(
                `api/leaderboard.php?${parameters.toString()}`,
                {
                    credentials: "same-origin",
                    headers: {
                        "Accept": "application/json"
                    },
                    cache: "no-store"
                }
            );
            const result = await response.json();

            if (!response.ok || result.success !== true) {
                throw new Error(
                    result.message ||
                    "The leaderboard could not be loaded."
                );
            }

            if (result.rows.length === 0) {
                tableBody.innerHTML =
                    '<tr class="leaderboard-empty-row"><td colspan="5">No completed puzzles match these filters.</td></tr>';
                if (statusElement) {
                    statusElement.textContent =
                        "No completed puzzle results found.";
                }
                return;
            }

            tableBody.innerHTML = result.rows.map(function (row, index) {
                const rank = index + 1;
                return `
                    <tr class="${rank <= 3 ? "leaderboard-top-three" : ""}">
                        <td><span class="leaderboard-rank">${rank}</span>${getMedal(rank)}</td>
                        <td>${escapeHtml(row.displayName)}</td>
                        <td>${formatElapsedTime(row.fastestElapsedTime)}</td>
                        <td>${row.fastestMoves}</td>
                        <td>${row.gamesPlayed}</td>
                    </tr>
                `;
            }).join("");

            if (statusElement) {
                statusElement.textContent =
                    `${result.rows.length} player${result.rows.length === 1 ? "" : "s"} ranked.`;
            }
        } catch (error) {
            tableBody.innerHTML =
                '<tr class="leaderboard-empty-row"><td colspan="5">Unable to load the leaderboard.</td></tr>';
            if (statusElement) {
                statusElement.textContent =
                    error.message || "Unable to load the leaderboard.";
            }
        }
    }

    boardSizeSelect?.addEventListener("change", loadLeaderboard);
    difficultySelect?.addEventListener("change", loadLeaderboard);
    assistanceSelect?.addEventListener("change", loadLeaderboard);
    loadLeaderboard();
});
