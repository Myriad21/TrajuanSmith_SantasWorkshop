## December 2, 2026
**Developer:** Trajuan Smith
Revised the gameplay architecture after reviewing the Santa's Workshop assignment requirements and provided demonstration. The original proposal associated difficulty levels with board sizes. The revised implementation separates board dimensions from difficulty, allowing difficulty to control shuffle intensity and assistance allowances independently.

Introduced Easy, Normal, and Hard difficulty configurations, with Adaptive mode initially assigning Easy. Updated the gameplay lifecycle to display a solved puzzle before shuffling, immediately respond to board-size selection, and prevent configuration changes during active gameplay. Added preliminary reset and abandonment functionality.

This design provides greater player control and supports future performance-based difficulty adjustment without automatically changing board dimensions.


## December 4, 2026
**Developer:** Trajuan Smith
Implemented elapsed-time tracking using a timestamp-based timer to maintain accurate gameplay duration. Integrated timer start, stop and reset behavior with the gameplay lifecycle.

Added solved-board validation and centralized completion handling. Successful completion stops the timer, prevents further movements and captures the player's final statistics. Added protection against repeated local completion processing and implemented a Next Puzzle transition that restores the configuration stage.

The completion function establishes the integration boundary for future database records, adaptive difficulty calculations, rewards, story progression and celebratory effects.

Implemented Christmas-themed visual effects, including continuous snowfall during active gameplay and festive confetti upon successful puzzle completion.

Created a centered victory modal displaying completion time, total moves, difficulty and the restored puzzle location. Added a two-second dismissal restriction to prevent accidental closure. Dismissing the modal preserves the completed board, final statistics and Next Puzzle functionality.

Integrated visual effects with the existing gameplay lifecycle and implemented reduced-motion support for accessibility. Confirmed that the implemented functionality works through manual testing.

## Dec 8, 2026
**Developer:** Trajuan Smith

Implemented smooth sliding tile animations while preserving legal movement validation, move tracking, keyboard interaction and victory detection.

Developed a dynamic festive audio system featuring three background music tracks with increasing intensity. Music progresses through calm, medium and rush stages before repeating the cycle. Implemented gradual fade-in and fade-out transitions with short silence intervals between tracks.

Added user-controlled audio activation, volume adjustment and immediate audio termination. Integrated background music and victory sounds with the gameplay lifecycle, including puzzle resets, abandonment and successful completion.

Manually tested tile animations, music progression, audio transitions and victory sound playback.


### — MySQL Database Connection
**Developer:** Trajuan Smith

- Implemented a reusable PDO database connection function.
- Separated database credentials from the GitHub repository.
- Resolved incorrect configuration directory paths on CODD.
- Diagnosed file permission restrictions affecting PHP access.
- Verified PDO and MySQL driver availability.
- Successfully executed a prepared SQL statement on CODD.
- Identified secure configuration permissions as a remaining deployment task.

### — Database Design and Initialization

**Developer:** Trajuan Smith

**Completed Tasks:**

- Established a reusable PDO database connection to CODD's MariaDB 10.3.39 server.
- Designed and implemented six database tables supporting puzzle configurations, player profiles, game sessions, adaptive difficulty, Magic Star transactions, and analytics.
- Implemented primary keys, foreign keys, indexes, CHECK constraints, and unique constraints.
- Added duplicate completion reward protection using a generated column.
- Added persistent assistance tracking to distinguish assisted and unassisted gameplay sessions.
- Successfully deployed all six tables to CODD.

**Testing:**

- Verified all six tables exist and use InnoDB.
- Verified game session columns and transaction constraint definitions.
- Confirmed invalid board sizes are rejected.
- Successfully inserted and retrieved puzzle configuration data.
- Confirmed foreign key enforcement.
- Confirmed duplicate completion rewards are rejected.
- Successfully rolled back temporary testing records.

**Challenges and Resolutions:**

- Resolved database configuration path and PHP file accessibility issues.
- Corrected an outdated CODD deployment that initially caused an HTTP 403 response during database setup.
- Used the MariaDB command-line interface to simplify database verification and constraint testing.

**Outstanding Considerations:**

- Review database credential permissions before final submission.
- Coordinate authentication and profile integration with Hien.
- Implement PHP APIs, adaptive difficulty evaluation, and Holiday Magic functionality.

### — PHP API Foundation and Puzzle Validation

**Developer:** Trajuan Smith

**Completed Tasks:**

- Established a reusable PHP API foundation with standardized JSON responses, HTTP method validation, JSON request parsing, and session-based authentication checks.
- Implemented server-side validation for supported board sizes, puzzle modes, difficulty levels, and difficulty selection modes.
- Implemented board structure validation to reject missing tiles, duplicate tiles, invalid values, and incorrect board dimensions.
- Implemented solved-state detection and legal movement validation using Manhattan distance.
- Implemented server-side tile movement and solution path replay to verify puzzle solvability.
- Created a reusable command-line PHP testing suite.

**Testing:**

- Executed 42 unit tests covering puzzle settings, board structure, solved states, legal and illegal movements, tile execution, solution paths, and boundary conditions.
- All 42 tests passed with zero failures.
- Verified validation behavior for both 3×3 and 10×10 puzzle configurations.

**Next Steps:**

- Verify compatibility between JavaScript-generated solution paths and PHP validation.
- Implement authenticated gameplay API endpoints.
- Connect JavaScript gameplay state to persistent MariaDB records.
- Implement adaptive difficulty and Holiday Magic functionality.

### — Reset and Abandon Game APIs

- Implemented the Reset Game API to restore the original
  puzzle and reset gameplay counters and assistance limits.
- Preserved previously spent Magic Stars and assistance
  history when resetting a puzzle.
- Implemented the Abandon Game API to record unfinished
  attempts without affecting adaptive difficulty or rewards.
- Added account ownership checks, session status validation,
  prepared statements, and database transaction handling.
- Verified that both endpoints reject incorrect HTTP methods
  and unauthenticated requests.
- Deferred authenticated integration testing until the
  account system is completed.


### — Adaptive Difficulty Algorithm and Unit Testing

**Developer:** Trajuan Smith

**Work Completed:**

- Implemented adaptive difficulty using puzzle completion times, move counts, board sizes, and difficulty-specific performance thresholds.
- Established strong, average, and weak performance classifications.
- Implemented eligibility rules to exclude abandoned, incomplete, manually configured, assisted, reset, and outdated-difficulty sessions from adaptation.
- Developed consecutive performance streak tracking and gradual difficulty transitions between Easy, Normal, and Hard.
- Implemented minimum and maximum difficulty boundaries.
- Created 128 automated assertions covering performance thresholds, classification, eligibility, streak calculations, difficulty transitions, and the architecture anchor scenario.

**Design Decisions:**

Difficulty is independent of board size, allowing players to select their preferred puzzle dimensions while the adaptive system adjusts puzzle challenge and assistance allowances. Three consecutive strong or weak eligible performances trigger a difficulty transition, subject to the supported difficulty boundaries.

**Next Steps:**

Connect the adaptive difficulty algorithm to MySQL, retrieve persistent skill history, store updated recommendations, and integrate the algorithm into the authenticated puzzle completion endpoint.

### — Adaptive Difficulty Database Integration

**Developer:** Trajuan Smith

- Implemented a reusable adaptive difficulty repository using PHP PDO and prepared SQL statements.
- Integrated player skill history retrieval, performance evaluation storage, and automatic difficulty updates with the game completion API.
- Ensured that difficulty evaluations and profile updates execute within a shared database transaction.
- Verified that three consecutive eligible strong performances increase the player's recommended difficulty from Easy to Normal.
- Confirmed that abandoned sessions do not influence skill history, performance streaks, or recommended difficulty.
- Verified duplicate evaluation prevention through MySQL unique constraints.
- Implemented transaction rollback and cleanup verification for temporary database test records.
- Successfully passed 523 puzzle validation and generation tests, 128 adaptive difficulty tests, and 81 database integration tests, totaling 732 automated assertions.

**Pending:** Finalize the completion transaction, integrate Magic Star rewards and assistance, connect the JavaScript frontend to the PHP APIs, and verify adaptive difficulty through live browser gameplay.


### — Holiday Magic Completion Rewards

**Developer:** Trajuan Smith

- Implemented centralized Holiday Magic configuration for completion rewards, Picture Preview costs, Magic Hint costs, and assistance durations.
- Developed reusable PHP repository functions for Magic Star balance updates, transaction recording, and duplicate reward prevention.
- Integrated Magic Star rewards into the game completion API alongside adaptive difficulty processing.
- Implemented atomic database transactions to ensure that completed game records, adaptive difficulty updates, and Magic Star rewards are saved together.
- Implemented 51 automated database assertions covering successful rewards, accumulated balances, duplicate prevention, invalid session rejection, account isolation, transaction integrity, and rollback verification.
- Ran the full regression suite, with 783 passing assertions and zero failures.

**Pending Work:** Implement Magic Star expenditures, Picture Preview and Magic Hint endpoints, frontend integration, and authenticated end-to-end website testing.


## December 9, 2026 — Holiday Magic Spending System

**Developer:** Trajuan Smith

- Implemented reusable assistance validation and Magic Star spending functions.
- Enforced difficulty-specific assistance allowances, sufficient balance requirements, session ownership, active session status, and reset attempt validation.
- Implemented duplicate assistance request prevention using unique transaction identifiers.
- Used database transactions and row-level locking to protect player balances and assistance counters.
- Verified that puzzle resets restore assistance allowances without refunding spent Magic Stars or clearing assistance history.
- Expanded the Holiday Magic test suite to 187 automated assertions covering rewards, expenditures, allowance exhaustion, account isolation, reset behavior, duplicate prevention, and transaction rollback.
- Completed regression testing across all four automated test suites, resulting in 919 passing assertions and zero failures.

**Pending Work:** Implement authenticated Picture Preview and Magic Hint endpoints, hint generation, frontend assistance effects, and end-to-end browser testing.


### — Holiday Magic Assistance APIs

**Developer:** Trajuan Smith

- Implemented authenticated Picture Preview and Magic Hint API endpoints with CSRF protection and server-side request validation.
- Developed a dynamic hint-generation algorithm that reconstructs puzzle states and adjusts solution paths based on player movements.
- Verified hint generation across all five supported board sizes and three difficulty levels through 783 automated assertions.
- Integrated Magic Hint generation with the Magic Star spending repository using database transactions.
- Verified that unsuccessful hint generation restores Magic Star balances, assistance allowances, and transaction records.
- Expanded the Holiday Magic database test suite to 222 assertions.
- Completed regression testing across five automated test suites, resulting in 1,737 passing assertions and zero failures.

**Pending Work:** JavaScript API integration, frontend assistance controls, Magic Star balance display, visual assistance effects, authenticated HTTP testing, and end-to-end browser testing.

### — Frontend API Foundation and Movement Tracking

**Developer:** Trajuan Smith

- Implemented a reusable JavaScript API communication layer for all six gameplay endpoints.
- Added JSON request handling, CSRF token retrieval, request timeouts, and structured API error handling.
- Extended the gameplay state to support persistent session identifiers, reset tracking, Magic Star balances, and assistance allowances.
- Implemented legal movement history tracking to support server-side puzzle completion validation and dynamic hint generation.
- Updated puzzle initialization, reset, abandonment, and completion state management.
- Verified existing gameplay functionality through browser regression testing.

**Pending Work:** Server-side puzzle generation integration, temporary database-backed test player setup, and authenticated gameplay API testing.

## December 10, 2026 — Holiday Magic Frontend Integration

**Developer:** Trajuan Smith

### Completed Work

- Redesigned the Holiday Magic panel with power-up icons, Magic Star balances, descriptions and visual assistance allowance indicators.
- Integrated the Picture Preview API with a five-second image preview, countdown, progress bar and temporary gameplay locking.
- Integrated the Magic Hint API with dynamic legal-move recommendations and animated green tile highlighting.
- Implemented shared frontend assistance eligibility checks and server response validation.
- Prevented overlapping hint purchases and assistance requests during restricted gameplay states.
- Resolved a stylesheet caching issue using timestamp-based cache busting.

### Testing and Verification

- Verified Magic Star deductions and assistance allowances through live CODD testing.
- Confirmed persistent transaction records and account balances in MariaDB.
- Verified that resetting restores assistance allowances without refunding spent Magic Stars.
- Confirmed that assisted completion awards Magic Stars and preserves the assistance-used flag.
- Verified that Magic Hint responds to changes in the player's puzzle state.

### Challenges and Solutions

Magic Hint recommendations were successfully returned by the backend, but the visual highlight did not appear because the browser was using an outdated cached stylesheet. The issue was identified through computed-style inspection and resolved through cache invalidation and stylesheet versioning.

**Status:** Completed and functionally verified.


### December 11, 2026 — Story Mode Integration Investigation

- Deployed the Story Mode database schema to CODD MariaDB.
- Verified profile access, Magic Star balance retrieval, and Story Mode navigation.
- Identified a session mismatch between Story Mode initialization and the existing gameplay engine.
- Confirmed through MariaDB queries that Chapter 1 was linked to session 151, while sessions 152 and 153 were successfully completed independently.
- Determined that the mismatch prevented Chapter 1 completion and subsequent chapter unlocking.
- Planned integration changes to unify puzzle initialization, session linkage, difficulty selection, chapter progression, and victory navigation.

#### Story Mode Integration and Regression Testing

**Issue Identified:**

Story Mode was not properly integrated with the main gameplay system. Completing puzzles launched through the profile did not consistently update chapter progression because the gameplay session was not correctly associated with the selected story chapter.

**Implementation:**

- Integrated Story Mode parameters into the centralized JavaScript game state.
- Connected chapter-specific puzzle modes to the existing gameplay engine.
- Enabled all supported board sizes and manual or adaptive difficulty selection within Story Mode.
- Implemented server-side chapter access validation and automatic game-session linking.
- Integrated chapter completion and subsequent chapter unlocking into the existing database completion transaction.
- Implemented chapter-specific victory messages and story continuation navigation.
- Preserved Holiday Magic, puzzle resets, completion rewards and adaptive difficulty eligibility rules.
- Disabled the redundant story-session linking endpoint.
- Removed duplicate progression updates from the profile page and removed unsupported chapter replay buttons.

**Testing and Results:**

Successfully completed all three story chapters and unlocked the final ending. Verified chapter access restrictions, account isolation, persistent progression, duplicate completion protection, Holiday Magic compatibility, puzzle resets and regular authenticated and guest gameplay.

Database records confirmed that completed chapters remained associated with their corresponding game sessions and that subsequent chapters were unlocked correctly.

**Outcome:**

Story Mode is now integrated with the main gameplay lifecycle, with centralized server-side progression management and persistent account-specific chapter records.

### — Database Connection Failure Handling and Recovery

**Developer:** Trajuan Smith

**Objective:** Ensure that regular puzzle gameplay remains available when the database connection fails while protecting persistent player data.

**Implementation:**
- Implemented connection failure classification for network errors, request timeouts, and database availability errors.
- Added automatic visit-only gameplay when server-connected puzzle creation fails.
- Designed a persistent warning informing players that progress, rewards, and scores will not be saved.
- Prevented visit-only gameplay from affecting Magic Stars, adaptive difficulty, leaderboards, and account progression.
- Restricted Story Mode and Holiday Magic assistance when a database connection is unavailable.
- Verified that interrupted completion requests display an unconfirmed save warning.
- Implemented connection recovery through subsequent puzzle requests.
- Added a dedicated PHP database connection exception and standardized HTTP 503 response.

**Testing:**

Successfully tested simulated frontend connection failures, actual PDO connection failures, visit-only gameplay, persistent data protection, interrupted completion requests, and restoration of server-connected gameplay.

**Bug encountered:**

Regular puzzle completion returned HTTP 500 because the deployed MariaDB database was missing the `sw_gift_achievements` table. The missing table caused the completion transaction to fail.

**Resolution:**

Synchronized the deployed database schema by creating the missing table. Retested regular puzzle completion and confirmed that rewards and the Candy gift achievement were successfully persisted.

**Status:** Completed.

## December 11, 2026 — Standard Header and Footer Navigation

**Developer:** Hien Dao

- Replaced the Home navigation link with a Game link on the index, login, register, and profile headers.
- Replaced the separate game header with the standard site header.
- Added the standard site footer to `game.php`.
- Added the Game link's `aria-current="page"` state on `game.php` while preserving the account profile dropdown for authenticated and guest users.
- Added the shared authentication script to `game.php` so the standard profile menu retains its keyboard and click behavior.

**Testing:**

- Checked PHP syntax for all modified page files.
- Verified that each affected header uses the Game destination and that `game.php` is the only Game navigation item marked as the current page.

## December 11, 2026 — Leaderboard Fastest Completion Ranking

**Developer:** Hien Dao

- Changed the public leaderboard ranking to use each player's fastest completed puzzle time.
- Used the fewest moves in a tied fastest-time completion as the tiebreaker.
- Added separate fastest-time and fewest-moves columns.
- Added a filtered games-played count for the selected board size and difficulty.
- Ensured each account appears only once by ranking one best completion per player.

**Testing:**

- Checked PHP syntax for the leaderboard page, API, and repository.
- Checked JavaScript syntax for the leaderboard filter behavior.

## December 11, 2026 — Gift Achievement Backend

**Developer:** Hien Dao

- Added a gift achievement repository for account-bound, duplicate-safe awards.
- Integrated gift eligibility into `api/complete_game.php` after validated Story Mode progression and before the existing database transaction commits.
- Award rules now cover first puzzle, all three puzzle modes, ten completed puzzles, all three story chapters, Hard puzzles at 6×6 or larger, and Normal/Hard puzzles completed without assistance.
- Reused the existing `sw_gift_achievements` inventory table and completion response data so earned gifts appear on the profile.
- Guests and abandoned or visit-only sessions remain excluded because completion awards require an authenticated player and a session that is validated and marked completed.

**Testing:**

- Added focused eligibility tests for Candy, Christmas Tree, Reindeer, Sleigh, Grinch, Scrooge, and assisted-puzzle rejection.
- Added PHP syntax validation for the gift repository and completion API.

## December 11, 2026 — Profile Performance Summary

**Developer:** Hien Dao

- Added a player game-history section to the profile page using the authenticated player's `sw_game_sessions` records joined with puzzle configuration data.
- Added status, elapsed-time, puzzle-mode, board-size, and difficulty columns with sessions sorted newest-first by start time.
- Added ten-row client-side pagination with clearly disabled backward and forward controls at the beginning and end of the history.
- Added average elapsed time across finished games and completion rate across all game sessions.
- Displayed ongoing games as "Ongoing" and kept the existing profile, story, gift, and theme behavior unchanged.

**Testing:**

- Checked PHP syntax for `profile.php`.
- Checked JavaScript syntax for `js/profile.js`.

## December 11, 2026 — Public Leaderboard

**Developer:** Hien Dao

- Added a public `leaderboard.php` page titled "Nice List" with the fireplace background.
- Added a reusable leaderboard repository that calculates average elapsed time from completed sessions and ranks players fastest first.
- Added board-size and difficulty filters with a public `api/leaderboard.php` JSON endpoint.
- Displayed gold, silver, and bronze medals for the top three players and included completed-game and average-move columns.
- Preserved the existing header, account menu, profile, and game-page behavior.

**Testing:**

- Checked PHP syntax for `leaderboard.php`, `api/leaderboard.php`, and `includes/leaderboard_repository.php`.
- Checked JavaScript syntax for `js/leaderboard.js`.


### — Gift Achievement Integration and Interface Improvements

**Developer:** Trajuan Smith

**Objective:** Enhance the existing gift achievement system implemented by Hien by improving player feedback, accessibility, and error handling.

**Implementation:**
- Reviewed the existing gift achievement repository, eligibility conditions, database persistence, and profile integration.
- Replaced delayed browser tooltips with custom cursor-following tooltips.
- Displayed unlock requirements for locked gifts and achievement confirmations for earned gifts.
- Added keyboard-accessible gift tooltips and viewport boundary protection.
- Implemented in-game achievement notifications using existing gift images and server-confirmed achievement results.
- Added support for simultaneous notifications with automatic dismissal after eight seconds.
- Implemented a gift inventory unavailable warning to prevent database query failures from incorrectly displaying earned gifts as locked.
- Preserved Hien's existing achievement eligibility rules and database architecture.

**Testing:**
- Verified all six gift achievements: Candy, Christmas Tree, Grinch, Reindeer, Scrooge, and Sleigh.
- Verified simultaneous achievement notifications, duplicate prevention, persistent inventory, and account isolation.
- Confirmed that visit-only gameplay does not award persistent achievements.
- Simulated a gift inventory query failure and verified that the remaining profile functionality continued working.
- Confirmed normal inventory functionality after removing the failure simulation.

**Status:** Completed.

### — Global Festive Theme Integration

**Developer:** Trajuan Smith

**Objective:** Extend the existing festive day/night theme system to gameplay and satisfy the assignment's automatic theme selection and threshold testing requirements.

**Implementation:**
- Reviewed Hien's existing profile-based day/night theme implementation.
- Created a centralized theme management module in `JS/theme.js`.
- Implemented automatic theme selection using the player's local time and time zone.
- Extended the existing Winter Day and Winter Night backgrounds to the gameplay page.
- Implemented automatic theme reevaluation every 60 seconds and when returning to the browser tab.
- Recorded the selected theme, local time, timestamp, time zone, hour, and selection rule at puzzle start.
- Integrated theme recording into authenticated, Story Mode, guest, and visit-only gameplay.
- Preserved existing gameplay functionality, puzzle state, and visual effects.

**Testing:**
- Successfully passed all seven time boundary tests.
- Verified transitions at 6:00 AM and 6:00 PM.
- Verified theme changes without interrupting active gameplay.
- Verified responsive layouts and basic keyboard accessibility in both themes.
- Confirmed successful puzzle completion and persistent rewards after theme integration.

**Additional bug encountered:**

The leaderboard displayed HTTP 404 and JavaScript MIME-type errors. The profile navigation dropdown was also unresponsive.

**Resolution:**

Corrected the case-sensitive JavaScript directory references from `js/` to `JS/`. Verified that leaderboard scripts and the profile navigation dropdown worked correctly afterward.

**Status:** Completed.

### — Final Profile and Leaderboard Verification

**Developer:** Trajuan Smith

**Objective:** Perform final integration testing of the profile, performance statistics, game history, and leaderboard systems implemented by Hien.

**Testing and Verification:**
- Verified player completion rates and average elapsed times against MariaDB records.
- Verified completed, abandoned, and active game session statuses.
- Tested game history ordering, pagination, and account isolation.
- Verified integration with Magic Stars, gift achievements, Story Mode progression, and festive themes.
- Tested all 15 leaderboard board size and difficulty combinations.
- Verified leaderboard rankings against completed game session records.
- Confirmed that active and abandoned games are excluded from leaderboard rankings.
- Verified leaderboard updates following successful puzzle completion.
- Confirmed that the corrected JavaScript paths restored profile dropdown functionality.
- Verified responsive layouts and navigation functionality.

**Known Limitation:** Sessions interrupted without an explicit abandonment request may remain marked as playing, affecting the player's overall completion rate.

**Status:** Completed. No additional code changes required.

## December 13, 2026 — Assisted and Unassisted Leaderboard Filter

**Developer:** Hien Dao

- Added an assistance filter to the Nice List leaderboard.
- Added All Results, Assisted, and Unassisted options.
- Filtered completed sessions using the persisted assistance flag and hint or preview usage.
- Combined the assistance filter with existing board-size and difficulty filters.

**Testing:**

- Checked PHP syntax for the leaderboard page, API, repository, and test script.
- Checked JavaScript syntax for the assistance filter behavior.
- Verified the repository test includes assisted and unassisted result queries.

## December 13, 2026 — Profile Performance and Game History Filters

**Developer:** Hien Dao

- Added total games played, completed games, and abandoned games summary cards below the existing profile performance metrics.
- Styled the games-played count larger and used green and red emphasis for completed and abandoned totals.
- Added an Assistance column to game history using persisted hint, preview, and assistance data.
- Added combined filters for status, puzzle mode, board size, difficulty, and assistance.
- Updated game-history pagination to recalculate page count from filtered results and keep Back and Next navigation functional.

**Testing:**

- Checked PHP syntax for `profile.php`.
- Checked JavaScript syntax for `js/profile.js`.
- Verified that assistance is derived consistently from `assistance_used`, `hints_used`, and `previews_used`.

## December 13, 2026 — Final Regression and Rubric Verification

**Developer:** Trajuan Smith

### Completed Work

- Reviewed the application source code against the official Project 3 grading rubric.
- Verified puzzle mechanics, JavaScript architecture, PHP API validation, MySQL integrity, and undergraduate custom features.
- Completed responsive design, keyboard accessibility, reduced-motion, and audio-visual regression checks.
- Reviewed automated puzzle validation, adaptive difficulty, hint generation, and gift achievement test results.
- Executed database-dependent integration tests on CODD.
- Verified all 222 Holiday Magic database integration assertions.
- Verified four invalid API requests returned the expected HTTP 400 responses.
- Confirmed transaction rollback and temporary database record cleanup.
- Captured final testing evidence and updated the README.

### Outcome

Completed the final implementation review and prepared the application for presentation and submission.


## Presentation and Critical Thinking Answer Index

### Recorded Presentation

[Watch the Project 3 Presentation](https://youtu.be/vI2Caue_bEc)

### Supporting Documents

- [Presentation Slides](docs/TrajuanSmith_SantasWorkshop_Presentation.pdf)


### Critical Thinking Answer Index

[Completed table of all 16 questions]
## Presentation and Critical Thinking Answer Index

**Recorded Presentation:** [Santa's Workshop – Project 3 Presentation](https://youtu.be/vI2Caue_bEc)

**Presenters:** Trajuan Smith and Hien Dao (Undergraduate)

**Note:** Video timestamps are approximate navigation points based on the presentation sequence and speaking script.

### Critical Thinking Questions

| Question | Speaker | Academic Level | Individual Contribution / Answer | Supporting Evidence | Approx. Timestamp |
|---|---|---|---|---|---|
| Q1-U | Trajuan Smith | Undergraduate | Puzzle representation, legal tile movement, solved-state validation and guaranteed solvability. | Slide 9; `JS/puzzle.js`, `includes/puzzle_generator.php` | [09:00](https://youtu.be/vI2Caue_bEc?t=540) |
| Q2-U | Trajuan Smith | Undergraduate | JavaScript event handling, JSON requests, PHP responses and interface updates. | Slides 12–13; `JS/game.js`, `JS/api.js`, `api/complete_game.php` | [13:00](https://youtu.be/vI2Caue_bEc?t=780) |
| Q3-U | Hien Dao | Undergraduate | Database persistence, prepared statements, account-specific records and database structure. | Slides 7, 14–15; database schema and profile implementation | [04:00](https://youtu.be/vI2Caue_bEc?t=240) |
| Q4-U | Trajuan Smith | Undergraduate | Server-side validation, independent move replay and rejection of invalid requests. | Slides 12–13; `api/complete_game.php`, API rejection tests | [14:00](https://youtu.be/vI2Caue_bEc?t=840) |
| Q5-U | Trajuan Smith | Undergraduate | Keyboard gameplay, legal and illegal moves, focus management and puzzle completion. | Slides 8–9, 16; `JS/game.js`, `JS/ui.js` | [05:30](https://youtu.be/vI2Caue_bEc?t=330) |
| Q6-U | Hien Dao | Undergraduate | Responsive layouts, automatic festive themes and reduced-motion accessibility. | Slide 16; `JS/theme.js`, `css/game.css` | [18:00](https://youtu.be/vI2Caue_bEc?t=1080) |
| Q7-U | Trajuan Smith | Undergraduate | Sprint planning, Trello task management, acceptance criteria and iterative development. | Slide 5; Trello board and development journal | [02:30](https://youtu.be/vI2Caue_bEc?t=150) |
| Q8-U | Hien Dao | Undergraduate | Individual GitHub contributions, commit history, integration and regression testing. | Slides 20–21; GitHub history | [24:15](https://youtu.be/vI2Caue_bEc?t=1455) |
| Q9-U | Hien Dao and Trajuan Smith | Undergraduate | Individual ownership and integration of achievements, story progression, gameplay and backend systems. | Slides 4, 17–19; gift repository and game completion API | [19:15](https://youtu.be/vI2Caue_bEc?t=1155) |
| Q10-U | Trajuan Smith | Undergraduate | Adaptive difficulty architecture, performance evaluation, persistent skill history and difficulty recommendations. | Slides 10–11; adaptive difficulty modules and database anchor test | [10:30](https://youtu.be/vI2Caue_bEc?t=630) |
| Q11-U | Hien Dao and Trajuan Smith | Undergraduate | Reproducible CODD deployment, database setup, testing documentation and known limitations. | Slides 20–22; README, SQL schema and development journal | [24:35](https://youtu.be/vI2Caue_bEc?t=1475) |

### Deep-Dive Questions

| Question | Speaker | Academic Level | Individual Contribution / Answer | Supporting Evidence | Approx. Timestamp |
|---|---|---|---|---|---|
| D1 | Trajuan Smith | Undergraduate | End-to-end Magic Hint implementation across HTML, CSS, JavaScript, PHP and MySQL. | Slide 18; `game.php`, `css/game.css`, `JS/game.js`, Magic Hint API and repository | [20:30](https://youtu.be/vI2Caue_bEc?t=1230) |
| D2 | Trajuan Smith | Undergraduate | Diagnosed and corrected case-sensitive leaderboard JavaScript paths on CODD. | Slide 21; GitHub commit history and corrected script references | [24:20](https://youtu.be/vI2Caue_bEc?t=1460) |
| D3 | Trajuan Smith | Undergraduate | Evaluated client-only versus hybrid client-server architecture and justified server-side validation and persistence. | Slides 6, 12; architecture and request-response diagrams | [03:15](https://youtu.be/vI2Caue_bEc?t=195) |
| D4 | Trajuan Smith | Undergraduate | Implemented atomic Holiday Magic purchases, transaction rollback and protection against inconsistent balances. | Slide 18; `includes/magic_repository.php`, `tests/test_magic_database.php` | [21:30](https://youtu.be/vI2Caue_bEc?t=1290) |
| D5 | Trajuan Smith | Undergraduate | Identified interrupted-session limitations and proposed save/resume, stale-session cleanup and improved recovery. | Slide 22; limitations and future improvements | [24:45](https://youtu.be/vI2Caue_bEc?t=1485) |

### Supporting Testing Evidence

The presentation includes 1,663 automated PHP test assertions, four additional API rejection checks, adaptive difficulty database integration tests, festive theme boundary tests, and manual functional and integration testing. See slide 20 and the repository's testing documentation for additional evidence.