# 🎅 Santa's Workshop — Adaptive Sliding Puzzle Game

## Project Overview

Santa's Workshop is a Christmas-themed sliding puzzle web application that combines interactive puzzle gameplay, adaptive difficulty, player progression, and festive visual and audio effects.

Players rearrange image-based puzzle tiles to restore Christmas-themed pictures across three unique environments: Christmas Village, Santa's Workshop, and Enchanted Forest.

The application supports five board sizes, manual and adaptive difficulty, limited gameplay assistance, persistent gift achievements, and a three-chapter Christmas Story Mode.

Registered players can earn Magic Stars, unlock achievements, track their performance, and compete on the Nice List leaderboard. Guests can also enjoy visit-only gameplay without creating an account.

The project demonstrates full-stack web development through client-side gameplay, server-side validation, authentication, relational database integration, responsive design, and reliable game-state management.

---

## Project Information

| Category | Details |
|---|---|
| Project | Project 3 — Winter Workshop 2026 |
| Selected Version | Version 1 — Santa's Workshop (Adaptive Play) |
| Course | CSC 4370 — Web Programming |
| University | Georgia State University |
| Academic Track | Undergraduate |
| Semester | Fall 2026 |
| Theme | Winter / Christmas |
| Team Members | Trajuan Smith and Hien Dao |

Both team members are undergraduate students. The application implements the shared project requirements, Santa's Workshop version-specific requirements, and the four mandatory undergraduate custom features.

---

## Live Application

**Hosted on Georgia State University's CODD Server**

[Play Santa's Workshop](https://codd.cs.gsu.edu/~tsmith413/WebDev/Projects/project03/TrajuanSmith_SantasWorkshop/)

Players can register a new account, log into an existing account, or play as a guest.

An account is required to save gameplay progress, earn persistent rewards, access Story Mode, and participate in the leaderboard.

---


## Key Features

### Core Puzzle Gameplay

- Three Christmas-themed image puzzle modes:
  - Christmas Village
  - Santa's Workshop
  - Enchanted Forest
- Five supported board sizes: 3×3, 4×4, 6×6, 8×8, and 10×10.
- Solvable puzzle generation and legal tile movement validation.
- Real-time elapsed time and move tracking.
- Manual difficulty selection: Easy, Normal, and Hard.
- Adaptive difficulty based on player performance.
- Puzzle reset, abandonment, and completion handling.
- Server-side validation of authenticated puzzle completions.

### Player Accounts and Progression

- User registration, login, and logout.
- PHP session-based authentication.
- Persistent gameplay records using MariaDB.
- Individual player profiles and account-specific progression.
- Performance statistics, including average elapsed time and completion rate.
- Paginated game history with completion status, puzzle mode, board size, and difficulty.
- Nice List leaderboard with board size and difficulty filters.

### Visual and Audio Experience

- Animated snowfall during gameplay.
- Christmas confetti upon puzzle completion.
- Background music and gameplay sound effects.
- Victory sound effects.
- Audio controls and adjustable volume.
- Responsive layouts for desktop, tablet, and mobile devices.
- Accessible controls, keyboard navigation, and descriptive feedback.

### Database Connection Recovery

- Automatic visit-only gameplay fallback when a database connection failure is detected during puzzle initialization.
- Persistent warning informing players that progress and rewards will not be saved.
- Protection against unauthorized or unconfirmed persistent rewards.
- Story Mode and persistent reward purchases require a working database connection.
- Server-connected gameplay can resume when the connection becomes available again.

---

## Undergraduate Custom Features

The application implements all four mandatory undergraduate custom features specified in the Project 3 grading rubric.

### 1. Festive Theme System

The application automatically selects a Winter Day or Winter Night theme using the player's local time.

| Theme | Local Time |
|---|---|
| Winter Day | 6:00 AM – 5:59 PM |
| Winter Night | 6:00 PM – 5:59 AM |

The gameplay and profile pages share a centralized theme management module.

Theme selection is reevaluated every 60 seconds and when the player returns to the browser tab. Theme changes do not interrupt active gameplay.

The selected theme, local time, timestamp, time zone, and selection rule are recorded in the JavaScript game state when a puzzle starts.

### 2. Gift & Reward System

Players earn six unique collectible gifts by completing specific gameplay achievements.

| Gift | Unlock Requirement |
|---|---|
| Candy | Complete your first puzzle. |
| Christmas Tree | Complete a puzzle in all three puzzle modes. |
| Grinch | Complete a Hard puzzle with a board size of 6×6 or larger. |
| Reindeer | Complete at least 10 puzzles. |
| Scrooge | Complete a Normal or Hard puzzle without assistance. |
| Sleigh | Complete all three Story Mode chapters. |

Gift achievements are stored persistently in MariaDB and associated with individual player accounts.

Locked gifts appear in grayscale, while earned gifts appear in full color. Hovering over a gift displays its unlock requirement or achievement confirmation.

Newly earned gifts trigger in-game achievement notifications. Duplicate rewards are prevented through server-side achievement validation and database constraints.

### 3. Holiday Magic Power-Ups

Players earn Magic Stars by successfully completing server-connected puzzles. Each validated puzzle completion awards two Magic Stars.

Magic Stars can be spent on gameplay assistance.

| Power-Up | Cost | Effect |
|---|---|---|
| Magic Hint | 2 Magic Stars | Highlights a recommended legal tile movement for five seconds. |
| Picture Preview | 1 Magic Star | Displays the completed puzzle image for five seconds. |

Power-up availability is limited by the current puzzle difficulty.

The server validates the player's balance, remaining assistance allowance, and active game session before approving a purchase.

Magic Star balances and assistance usage are maintained persistently through the database.

### 4. Christmas Story Mode

Story Mode provides a three-chapter narrative experience across the application's Christmas-themed puzzle environments.

| Chapter | Puzzle Environment |
|---|---|
| Chapter 1 | Christmas Village |
| Chapter 2 | Santa's Workshop |
| Chapter 3 | Enchanted Forest |

Players must successfully complete each chapter's puzzle to unlock the next chapter.

Story progression is stored in MariaDB, allowing players to resume their adventure after logging out and returning to the application.

Server-side validation prevents premature access to locked chapters. Completing the final chapter unlocks the story ending and qualifies the player for the Sleigh achievement.

---

## How to Play

### Regular Puzzle Mode

1. Open the Santa's Workshop application.
2. Register, log in, or continue as a guest.
3. Select one of the three puzzle environments.
4. Select your preferred board size.
5. Choose Easy, Normal, Hard, or Adaptive difficulty.
6. Click **Shuffle & Play** to begin.
7. Click tiles adjacent to the empty space to move them.
8. Rearrange the tiles until the original Christmas picture is restored.
9. View your completion time, move count, and available rewards.
10. Start another puzzle or visit your profile and the leaderboard.

### Using Holiday Magic

1. Log into your account and start a server-connected puzzle.
2. Locate the Holiday Magic section beneath the puzzle board.
3. Check your Magic Star balance and remaining assistance allowance.
4. Select Magic Hint or Picture Preview.
5. Continue solving the puzzle using the provided assistance.

### Playing Story Mode

1. Log into your account.
2. Open your player profile.
3. Locate the Christmas Story Mode section.
4. Select the available chapter.
5. Read the narrative and configure your puzzle.
6. Successfully complete the chapter's puzzle.
7. Continue to the next unlocked chapter.
8. Complete all three chapters to finish the Christmas adventure.

### Guest and Visit-Only Gameplay

Guests can enjoy the core sliding puzzle experience without registering an account.

Visit-only gameplay does not save game history, award persistent Magic Stars or gifts, update leaderboard rankings, or advance Story Mode progression.

---


## Application Showcase

### Homepage

The homepage introduces Santa's Workshop and provides access to gameplay, player accounts, and the leaderboard.

![Homepage](docs/screenshots/Homepage.png)

### Puzzle Environments

The application features three unique Christmas-themed puzzle environments.

#### Christmas Village

![Christmas Village](docs/screenshots/christmas-village.png)

#### Santa's Workshop

![Santa's Workshop](docs/screenshots/santas-workshop.png)

#### Enchanted Forest

![Enchanted Forest](docs/screenshots/enchanted-forest.png)

### Player Profile and Gift Collection

Players can manage their progression, view their Magic Star balance, and collect gifts through gameplay achievements.

![Player Profile](docs/screenshots/profile.png)

### Christmas Story Mode

Players progress through three chapters by successfully completing puzzles and unlocking new environments.

![Story Mode](docs/screenshots/story-mode.png)

### Performance Analytics and Game History

Players can review their gameplay statistics, completion rates, and previous puzzle sessions.

![Performance Analytics](docs/screenshots/analytics.png)

### Nice List Leaderboard

Players can compare their best puzzle performances through a leaderboard with board size and difficulty filters.

![Leaderboard](docs/screenshots/leaderboard.png)

### Mobile Responsiveness

The application supports responsive layouts across desktop, tablet, and mobile devices.

<img src="docs/screenshots/mobile.png" alt="Mobile Gameplay" width="320">

---


## Technology Stack

| Technology | Purpose |
|---|---|
| HTML5 | Application structure, forms, dialogs, and gameplay interface |
| CSS3 | Responsive layouts, festive themes, styling, and animations |
| JavaScript | Puzzle mechanics, timers, audio, visual effects, and API communication |
| PHP | Authentication, session management, server-side validation, and business logic |
| MariaDB / MySQL | Persistent user accounts, gameplay records, rewards, and story progression |
| PDO | Database connectivity and prepared SQL statements |
| JSON | Data exchange between JavaScript and PHP API endpoints |
| Git and GitHub | Version control, collaboration, and development history |
| Trello | Scrum planning, task management, and progress tracking |
| FileZilla | File transfer and deployment to the CODD server |
| CODD | University-hosted application environment |

The application uses vanilla JavaScript and PHP without requiring a frontend framework or package manager.

---

## Project Structure

```text
TrajuanSmith_SantasWorkshop/
├── api/
│   ├── start_game.php
│   ├── complete_game.php
│   ├── reset_game.php
│   ├── abandon_game.php
│   ├── hint.php
│   ├── preview.php
│   ├── leaderboard.php
│   └── link_story_session.php
│
├── assets/
│   └── Application images and audio assets
│
├── css/
│   ├── styles.css
│   ├── home.css
│   ├── auth.css
│   ├── game.css
│   ├── profile.css
│   ├── leaderboard.css
│   ├── themes.css
│   └── animations.css
│
├── database/
│   ├── schema.sql
│   └── story_schema.sql
│
├── docs/
│   └── screenshots/
│
├── includes/
│   ├── database.php
│   ├── api_helpers.php
│   ├── auth_validation.php
│   ├── difficulty_config.php
│   ├── adaptive_difficulty.php
│   ├── adaptive_repository.php
│   ├── puzzle_generator.php
│   ├── puzzle_validation.php
│   ├── hint_generator.php
│   ├── magic_config.php
│   ├── magic_repository.php
│   ├── gift_repository.php
│   └── leaderboard_repository.php
│
├── JS/
│   ├── game.js
│   ├── puzzle.js
│   ├── timer.js
│   ├── ui.js
│   ├── api.js
│   ├── audio.js
│   ├── effects.js
│   ├── theme.js
│   ├── profile.js
│   ├── leaderboard.js
│   ├── auth.js
│   └── home.js
│
├── tests/
│   └── Gameplay and backend testing files
│
├── index.php
├── game.php
├── profile.php
├── leaderboard.php
├── login.php
├── register.php
├── logout.php
├── Development_Journal.md
└── README.md
```

### Directory Responsibilities

| Directory | Responsibility |
|---|---|
| `api/` | PHP endpoints for gameplay operations and client-server communication |
| `assets/` | Puzzle images, backgrounds, gift illustrations, music, and sound effects |
| `css/` | Application styling, responsive layouts, themes, and animations |
| `database/` | SQL scripts for creating the relational database structure |
| `docs/` | Application screenshots and supporting documentation |
| `includes/` | Reusable PHP functions, configuration, validation, and database operations |
| `JS/` | Client-side gameplay logic, interface management, and API communication |
| `tests/` | Test scripts for gameplay logic, database operations, and backend validation |

The separation of presentation, gameplay logic, server-side processing, and database operations improves maintainability and allows individual components to be tested independently.

---

## System Architecture

Santa's Workshop follows a three-layer web application architecture that separates the presentation layer, application logic, and persistent data storage.

### Architecture Diagram

```mermaid
flowchart TD
    A[Player] --> B[Browser Interface]

    subgraph Frontend
        B --> C[HTML and CSS]
        B --> D[JavaScript Game Engine]
        D --> E[Puzzle, Timer and UI]
        D --> F[Audio, Effects and Themes]
        D --> G[API Communication]
    end

    subgraph Backend
        H[PHP Pages and Authentication]
        I[PHP API Endpoints]
        J[Validation and Business Logic]
        K[PDO Database Connection]

        H --> J
        I --> J
        J --> K
    end

    B --> H
    G <-->|JSON Requests and Responses| I
    K <-->|SQL Queries| L[(MariaDB Database)]

    D --> M[Visit-Only Gameplay]
```

### Presentation Layer

The presentation layer consists of PHP-generated HTML, CSS stylesheets, and JavaScript modules.

It is responsible for:

- Rendering application pages and responsive layouts.
- Displaying the puzzle board and gameplay controls.
- Processing player interactions and tile movements.
- Tracking elapsed time and move counts.
- Managing audio, snowfall, confetti, and festive themes.
- Sending API requests and processing server responses.
- Displaying player statistics, rewards, and story progression.

### Application Layer

The application layer consists of PHP pages, API endpoints, and reusable backend modules.

It is responsible for:

- User authentication and session management.
- CSRF protection and request validation.
- Server-side puzzle generation.
- Game session creation and management.
- Puzzle completion validation.
- Adaptive difficulty calculations.
- Magic Star transactions and assistance limits.
- Gift achievement evaluation.
- Story Mode progression.
- Leaderboard ranking.
- Database error handling.

### Data Layer

MariaDB provides persistent relational data storage.

The application communicates with the database using PHP Data Objects (PDO) and prepared SQL statements.

The database maintains user accounts, player profiles, puzzle configurations, gameplay sessions, Magic Star balances, gift achievements, and Story Mode progression.

Database transactions protect related operations from being partially completed when an error occurs.

---

## Application Data Flow

### 1. Authentication

1. The player submits registration or login information.
2. PHP validates the submitted information.
3. The application accesses the appropriate user records in MariaDB.
4. Successful authentication establishes a PHP session.
5. The authenticated session identifies the player during subsequent requests.
6. Protected operations verify authentication and applicable CSRF tokens.

### 2. Puzzle Initialization

```mermaid
sequenceDiagram
    participant P as Player
    participant JS as JavaScript
    participant PHP as start_game.php
    participant DB as MariaDB

    P->>JS: Select puzzle settings
    JS->>PHP: Send start game request
    PHP->>PHP: Validate request and settings
    PHP->>DB: Retrieve player information
    PHP->>PHP: Determine difficulty and generate puzzle
    PHP->>DB: Store puzzle configuration and session
    DB-->>PHP: Return stored identifiers
    PHP-->>JS: Return puzzle and session data
    JS-->>P: Render playable puzzle
```

For authenticated players, the server generates a solvable puzzle configuration and creates an associated gameplay session.

JavaScript receives the puzzle configuration and initializes the board, timer, move counter, and gameplay interface.

When Adaptive difficulty is selected, the application uses recorded player performance to determine an appropriate difficulty level.

### 3. Gameplay and Completion Validation

During gameplay, JavaScript handles legal tile movements, updates the interface, and records the player's move history.

When the puzzle is solved, the application submits the completion information to the server.

```mermaid
sequenceDiagram
    participant P as Player
    participant JS as JavaScript
    participant PHP as complete_game.php
    participant DB as MariaDB

    P->>JS: Complete puzzle
    JS->>PHP: Submit session ID and move history
    PHP->>DB: Retrieve original puzzle and session
    PHP->>PHP: Validate session and replay moves

    alt Valid completion
        PHP->>DB: Record completion and update progression
        PHP->>DB: Award Magic Stars and eligible gifts
        PHP->>DB: Commit transaction
        PHP-->>JS: Return completion results
        JS-->>P: Display victory and rewards
    else Invalid completion
        PHP-->>JS: Return validation error
        JS-->>P: Display appropriate feedback
    end
```

The server validates the submitted move history against the original puzzle configuration rather than relying solely on the browser's completion status.

Successful validation allows the application to:

- Record completion time and move count.
- Update adaptive difficulty information.
- Award Magic Stars.
- Evaluate eligible gift achievements.
- Advance applicable Story Mode progression.
- Make qualifying results available to the leaderboard.

### 4. Holiday Magic Transactions

When a player requests a Magic Hint or Picture Preview:

1. JavaScript sends the request to the corresponding PHP endpoint.
2. PHP validates the authenticated player and active game session.
3. The server checks the player's Magic Star balance and assistance allowance.
4. An approved purchase updates the balance and assistance usage.
5. The server returns the assistance information.
6. JavaScript displays the temporary hint or picture preview.

Rejected purchases do not grant the requested assistance.

### 5. Database Failure and Recovery

```mermaid
flowchart TD
    A[Start Puzzle] --> B{Authenticated Player?}

    B -->|No| C[Visit-Only Gameplay]
    B -->|Yes| D[Request Server Session]

    D --> E{Request Result}

    E -->|Success| F[Server-Connected Gameplay]
    E -->|Connection Failure| G{Story Mode?}
    E -->|Other Error| H[Display Error]

    G -->|No| I[Display Persistence Warning]
    G -->|Yes| J[Require Database Connection]

    I --> C

    C --> K[Complete Local Puzzle]
    K --> L[Display Local Results Without Rewards]

    F --> M[Server-Validated Completion]
    M --> N[Save Progress and Eligible Rewards]
```

If a recognized connection failure prevents regular puzzle initialization, the application can continue using locally generated visit-only gameplay.

A visible warning informs the player that persistent progress and rewards are unavailable.

Visit-only sessions do not submit local results as authenticated completions. Story Mode requires an available database connection to protect persistent chapter progression.

Players can attempt to start a new server-connected puzzle after the connection becomes available again.

---

## Security and Data Integrity

The application incorporates the following security and data integrity mechanisms:

- PHP session-based authentication.
- Password hashing and verification.
- Server-side input validation.
- Prepared SQL statements through PDO.
- CSRF protection for protected gameplay requests.
- Game session ownership verification.
- Server-side move history validation.
- Magic Star balance and assistance allowance validation.
- Database transactions for related persistent updates.
- Database constraints to prevent duplicate gift achievements.
- Server-side Story Mode chapter restrictions.
- Error handling that avoids exposing internal database details to players.

These mechanisms reduce reliance on client-side data and help maintain consistent player progression.

---

## Database Design

Santa's Workshop uses MariaDB to maintain persistent player information, gameplay records, rewards, and story progression.

The database schema is defined using manually authored SQL scripts located in the `database/` directory.

### Database Tables

| Table | Purpose |
|---|---|
| `sw_users` | Stores registered usernames and hashed passwords. |
| `sw_player_profiles` | Stores display names, Magic Star balances, and adaptive difficulty levels. |
| `sw_puzzle_configurations` | Stores puzzle settings, initial board configurations, and solution paths. |
| `sw_game_sessions` | Stores gameplay sessions, completion status, elapsed time, moves, and assistance usage. |
| `sw_skill_history` | Stores performance evaluations, difficulty recommendations, and performance streaks. |
| `sw_magic_transactions` | Records Magic Star rewards and power-up purchases. |
| `sw_analytics` | Provides storage for categorized application events and analytics data. |
| `sw_gift_achievements` | Stores earned collectible gifts and achievement timestamps. |
| `sw_story_progress` | Stores chapter availability, completion status, and associated gameplay sessions. |

### Database Relationships

```mermaid
erDiagram
    sw_users ||..|| sw_player_profiles : "logical association"
    sw_player_profiles ||--o{ sw_game_sessions : plays
    sw_puzzle_configurations ||--o{ sw_game_sessions : configures
    sw_game_sessions ||--o| sw_skill_history : evaluates
    sw_game_sessions ||--o{ sw_magic_transactions : records
    sw_player_profiles o|--o{ sw_analytics : generates
    sw_game_sessions o|--o{ sw_analytics : records
    sw_player_profiles ||--o{ sw_gift_achievements : earns
    sw_player_profiles ||--o{ sw_story_progress : progresses
    sw_game_sessions o|--o| sw_story_progress : links
```

The relationship between user accounts and player profiles is maintained through their shared user identifier. Other relationships are enforced through the foreign keys defined in the SQL schema.

### Data Integrity

The database uses InnoDB tables, primary keys, foreign keys, unique constraints, check constraints, and indexes.

These mechanisms support:

- Unique registered usernames.
- Valid puzzle board sizes.
- Consistent game session status.
- Difficulty-based assistance limits.
- Prevention of duplicate completion rewards.
- Prevention of duplicate gift achievements.
- Valid Story Mode chapter numbers.
- Efficient retrieval of gameplay history and leaderboard results.

---

## Installation and Deployment

### Prerequisites

- A PHP-enabled web server.
- PHP with PDO and PDO MySQL support.
- MariaDB or a compatible MySQL database.
- Access to a database administration interface.
- FileZilla or another compatible file transfer client for CODD deployment.
- A modern web browser.

No Node.js installation, frontend build process, or external JavaScript framework is required.

### Step 1 — Obtain the Source Code

Clone or download the GitHub repository.

Preserve the existing directory structure and filename capitalization, particularly the uppercase `JS/` directory.

### Step 2 — Initialize the Database

Access the assigned MariaDB database using the available database administration interface.

Execute the following SQL files in order:

1. [`database/schema.sql`](database/schema.sql)
2. [`database/story_schema.sql`](database/story_schema.sql)

The first script creates the eight primary application tables, including authentication, gameplay, rewards, and analytics.

The second script creates the Story Mode progression table and its associated relationships.

Both scripts use `CREATE TABLE IF NOT EXISTS` statements.

After executing both scripts, verify that all nine application tables exist.

### Step 3 — Configure Database Connectivity

Database connectivity is managed by `includes/database.php`.

The application supports the following environment variables:

| Variable | Purpose | Required |
|---|---|---|
| `DB_HOST` | Database server hostname | Yes |
| `DB_NAME` | Assigned database name | Yes |
| `DB_USER` | Database username | Yes |
| `DB_PASSWORD` | Database password | Yes |
| `DB_PORT` | Database connection port | No; defaults to 3306 |

Actual database credentials are not included in this documentation.

### Step 4 — Configure the Private CODD Connection File

When environment variables are unavailable, the application supports a private PHP configuration file named:

`santas_workshop_config.php`

For the project's existing CODD directory structure, this file is located in the user's home directory, outside `public_html`.

Example configuration:

```php
<?php

return [
    "DB_HOST" => "YOUR_DATABASE_HOST",
    "DB_NAME" => "YOUR_DATABASE_NAME",
    "DB_USER" => "YOUR_DATABASE_USERNAME",
    "DB_PASSWORD" => "YOUR_DATABASE_PASSWORD"
];
```

Replace the placeholders with the assigned database credentials.

The configuration file must remain outside the publicly accessible website directory and must not be committed to GitHub.

Environment variables take precedence over values supplied by the private configuration file.

The application also supports constant-based configuration for the four required database connection values.

### Step 5 — Deploy to CODD

1. Connect to the university's CODD server using FileZilla.
2. Navigate to the appropriate project directory inside `public_html`.
3. Upload the application files and required directories.
4. Preserve the original folder structure and filename capitalization.
5. Confirm that the PHP files and static assets are accessible.
6. Ensure that the private database configuration file remains outside `public_html`.
7. Open the deployed application through its public CODD URL.

The existing deployment uses the following directory structure:

```text
User Home Directory/
├── santas_workshop_config.php
└── public_html/
    └── WebDev/
        └── Projects/
            └── project03/
                └── TrajuanSmith_SantasWorkshop/
                    ├── api/
                    ├── assets/
                    ├── css/
                    ├── includes/
                    ├── JS/
                    ├── index.php
                    ├── game.php
                    ├── profile.php
                    └── Other application files
```

The private configuration path is calculated relative to the location of `includes/database.php`. If the deployment directory depth changes, the configuration path may require adjustment.

Development-only files, Git metadata, and test scripts do not need to be publicly deployed.

### Step 6 — Verify the Deployment

After deployment, perform the following checks:

1. Open the homepage.
2. Register a new test account.
3. Log into the account.
4. Start and complete a regular puzzle.
5. Verify that the completion appears in the player's game history.
6. Confirm that Magic Stars and eligible gifts are awarded.
7. Verify that qualifying results appear on the leaderboard.
8. Start an available Story Mode chapter.
9. Log out and log back in to confirm persistent progression.
10. Verify that guest gameplay remains available.

These checks confirm that the frontend, PHP backend, and MariaDB database are communicating correctly.

---

## Database Deployment Evidence

The following screenshot confirms that all nine application
tables have been created in the deployed MariaDB database.

![MariaDB Database Tables](docs/screenshots/database-tables.png)

---

## Testing and Quality Assurance

Throughout development, the team performed functional testing, integration testing, database verification, boundary testing, responsive design testing, and regression testing.

Testing was conducted incrementally as features were implemented and integrated into the application.

### Testing Environment

- Local PHP development environment.
- Georgia State University's CODD server.
- MariaDB database.
- Browser Developer Tools.
- PHP and JavaScript testing scripts.
- Multiple registered test accounts.
- Desktop, tablet, and mobile viewport sizes.

### Functional and Integration Testing

| ID | Test Scenario | Expected Result | Result |
|---|---|---|---|
| T01 | Register and log into an account | Account is created and authentication succeeds. | Pass |
| T02 | Log out and log back in | Previously saved player progression remains available. | Pass |
| T03 | Start a regular puzzle | A playable puzzle is generated using the selected settings. | Pass |
| T04 | Complete a puzzle | Victory feedback displays the elapsed time and move count. | Pass |
| T05 | Complete an authenticated puzzle | The validated completion is recorded in MariaDB. | Pass |
| T06 | Use Adaptive difficulty | Difficulty responds to recorded player performance. | Pass |
| T07 | Purchase a Magic Hint | A legal tile movement is highlighted and the appropriate cost is deducted. | Pass |
| T08 | Purchase a Picture Preview | The completed picture is temporarily displayed. | Pass |
| T09 | Reach the assistance limit | Additional assistance requests are restricted. | Pass |
| T10 | Earn a gift achievement | The gift is recorded and displayed in the player profile. | Pass |
| T11 | Earn an existing achievement again | Duplicate gift records are prevented. | Pass |
| T12 | Complete a Story Mode chapter | The next chapter becomes available. | Pass |
| T13 | Access a locked story chapter | Access is restricted until progression requirements are satisfied. | Pass |
| T14 | Complete all three story chapters | The final story ending becomes available. | Pass |
| T15 | View player game history | Recorded sessions display the appropriate gameplay information. | Pass |
| T16 | View performance statistics | Statistics correspond to recorded gameplay sessions. | Pass |
| T17 | Filter leaderboard results | Rankings reflect the selected board size and difficulty. | Pass |
| T18 | Compare multiple player accounts | Player-specific progression and records remain separate. | Pass |
| T19 | Start a puzzle during a database outage | Regular gameplay falls back to visit-only mode. | Pass |
| T20 | Complete a visit-only puzzle | Local results display without persistent rewards. | Pass |
| T21 | Restore database connectivity | A new server-connected puzzle can be started. | Pass |
| T22 | Navigate from the leaderboard | The profile navigation dropdown functions correctly. | Pass |

---

### Festive Theme Boundary Testing

The automatic festive theme system was tested using controlled local-time inputs.

| Test Input | Expected Theme | Observed Theme | Result |
|---|---|---|---|
| 12:00 AM | Winter Night | Winter Night | Pass |
| 5:59 AM | Winter Night | Winter Night | Pass |
| 6:00 AM | Winter Day | Winter Day | Pass |
| 12:00 PM | Winter Day | Winter Day | Pass |
| 5:59 PM | Winter Day | Winter Day | Pass |
| 6:00 PM | Winter Night | Winter Night | Pass |
| 11:59 PM | Winter Night | Winter Night | Pass |

All seven tested time inputs produced the expected theme.

The tests verify both theme selection thresholds and the transition between daytime and nighttime backgrounds.

The theme system was also tested for automatic reevaluation, synchronization between supported pages, and compatibility with active gameplay.

#### Reproducing the Theme Tests

Open the browser Developer Tools console on the gameplay or profile page and execute:

```javascript
const themeTests = [
    [0, 0, "night"],
    [5, 59, "night"],
    [6, 0, "day"],
    [12, 0, "day"],
    [17, 59, "day"],
    [18, 0, "night"],
    [23, 59, "night"]
];

console.table(
    themeTests.map(([hour, minute, expected]) => {
        const date = new Date(2026, 11, 12, hour, minute);
        const actual = getFestiveTheme(date);

        return {
            time: `${hour}:${String(minute).padStart(2, "0")}`,
            expected,
            actual,
            result: actual === expected ? "PASS" : "FAIL"
        };
    })
);
```

---

### Gift Achievement Testing

Gift achievement eligibility was tested against qualifying and non-qualifying gameplay conditions.

| Achievement | Test Condition | Result |
|---|---|---|
| Candy | First successful puzzle completion | Pass |
| Christmas Tree | Completion across all three puzzle environments | Pass |
| Grinch | Hard difficulty with a board size of at least 6×6 | Pass |
| Reindeer | At least ten completed puzzles | Pass |
| Scrooge | Normal or Hard completion without assistance | Pass |
| Sleigh | Completion of all three Story Mode chapters | Pass |
| Duplicate Prevention | Previously earned achievement evaluated again | Pass |

Additional integration testing verified achievement persistence, locked and unlocked gift styling, custom tooltips, and in-game achievement notifications.

The repository includes a PHP gift achievement test script:

`tests/test_gift_achievements.php`

---

### Database Failure and Recovery Testing

The application was tested under simulated database connection failures.

| Scenario | Expected Behavior | Result |
|---|---|---|
| Database unavailable during puzzle initialization | Regular gameplay switches to visit-only mode. | Pass |
| Visit-only gameplay | A visible persistence warning is displayed. | Pass |
| Visit-only puzzle completion | Persistent rewards are not granted. | Pass |
| Story Mode during database failure | Persistent chapter progression is protected. | Pass |
| Database connection restored | New server-connected gameplay becomes available. | Pass |
| Gift inventory query failure | A warning is displayed without preventing access to other profile information. | Pass |

These tests demonstrate that recognized connection failures do not unnecessarily prevent regular puzzle gameplay.

---

### Responsive Design and Accessibility Testing

The application was tested using browser responsive design tools.

| Viewport Width | Device Category | Result |
|---|---|---|
| 320px | Small mobile | Pass |
| 375px | Standard mobile | Pass |
| 768px | Tablet | Pass |
| Desktop viewport | Desktop | Pass |

Testing included:

- Puzzle board visibility and usability.
- Navigation and gameplay control accessibility.
- Responsive profile and leaderboard layouts.
- Readability in daytime and nighttime themes.
- Keyboard navigation.
- Gift tooltip keyboard interaction.
- Victory dialog visibility.

Accessibility testing consisted of manual usability and keyboard checks rather than a comprehensive WCAG compliance audit.

---

### Regression Testing and Bug Resolution

Regression testing was performed after major feature integrations to ensure that existing functionality remained operational.

Examples of resolved issues include:

| Issue | Resolution |
|---|---|
| Missing gift achievement database table | Created the required table and verified persistent achievement recording. |
| Leaderboard JavaScript files failed to load on CODD | Corrected directory capitalization from `js/` to `JS/`. |
| Leaderboard profile dropdown was unresponsive | Restored the correct JavaScript references. |
| Inconsistent festive themes across pages | Centralized theme selection in a shared JavaScript module. |
| Gift inventory database query failure | Added graceful error handling and an appropriate user-facing warning. |
| Database connection interruptions | Implemented visit-only fallback and server connection recovery handling. |

Additional development decisions, bug resolutions, and testing checkpoints are recorded in the Development Journal.

[View Development Journal](Development_Journal.md)

---

### Testing Evidence

#### Festive Theme Boundary Tests

![Theme Boundary Testing](docs/screenshots/test-theme-boundaries.png)

#### Database Failure Fallback

![Database Fallback Testing](docs/screenshots/test-database-fallback.png)

---

### Final Regression Testing

A final regression review was conducted against the Project 3 grading rubric, covering puzzle mechanics, adaptive difficulty, API validation, database integrity, accessibility, responsive design, and undergraduate custom features.

| Automated Test Suite | Passed | Failed |
|---|---:|---:|
| Puzzle Validation | 523 | 0 |
| Adaptive Difficulty | 128 | 0 |
| Hint Generation | 783 | 0 |
| Gift Achievements | 7 | 0 |
| Holiday Magic Database Integration | 222 | 0 |
| API Rejection Tests | 4 | 0 |
| **Total** | **1,667** | **0** |

Additional database-backed adaptive difficulty testing verified the architecture-anchor scenario involving three completed runs and an abandoned fourth run.

#### Automated Test Results

![Automated Test Results](docs/screenshots/test-automated-results.png)

#### Adaptive Difficulty Architecture Anchor

![Adaptive Difficulty Tests](docs/screenshots/test-adaptive-anchor01.png)

#### API Validation and Rejection

![API Rejection Tests](docs/screenshots/test-api-rejection.png)

All four malformed or invalid API requests returned the expected HTTP 400 responses without interrupting normal gameplay.

#### Holiday Magic Database Integrity

![Holiday Magic Integrity Tests](docs/screenshots/test-magic-integrity.png)

All 222 database integration assertions passed, including transaction rollback, balance restoration, assistance usage restoration, ledger integrity, and temporary test record cleanup.

The database-dependent tests were executed using the CODD server environment.

## Development Team

Santa's Workshop was developed collaboratively by two undergraduate Computer Science students at Georgia State University.

### Trajuan Smith

Primary responsibilities:

- Application planning and system architecture.
- Sliding puzzle engine and gameplay mechanics.
- Puzzle generation and server-side completion validation.
- Difficulty configuration and adaptive difficulty implementation.
- Gameplay session management.
- Holiday Magic power-up system.
- Magic Star transactions and assistance validation.
- Christmas Story Mode and chapter progression.
- Audio integration, snowfall, and victory effects.
- Database failure fallback and recovery.
- Festive theme system integration and boundary testing.
- Gift achievement notifications and tooltip integration.
- System integration, regression testing, and technical documentation.

### Hien Dao

Primary responsibilities:

- User authentication and account management.
- Registration and login interfaces.
- Player profile development.
- Player performance statistics and analytics.
- Paginated gameplay history.
- Nice List leaderboard implementation.
- Gift achievement system and database integration.
- Initial festive theme implementation.
- User interface development and styling.
- Feature testing and collaborative debugging.

### Shared Responsibilities

Both team members contributed to:

- Project planning and requirement analysis.
- Database design and integration.
- User interface improvements.
- GitHub collaboration and code integration.
- Scrum task management.
- Functional and integration testing.
- Bug identification and resolution.
- CODD deployment and verification.
- Project documentation and presentation preparation.

---

## Development Methodology

The team followed an iterative development approach based on Scrum principles.

### Scrum and Task Management

Trello was used to organize project requirements, development tasks, testing activities, and documentation deliverables.

Tasks were organized according to their development status, allowing both team members to monitor progress and coordinate responsibilities.

The development process included:

1. Reviewing assignment requirements.
2. Dividing requirements into manageable development tasks.
3. Assigning responsibilities to team members.
4. Implementing features incrementally.
5. Testing individual features before integration.
6. Integrating completed features into the shared application.
7. Performing regression testing and resolving defects.
8. Updating documentation and preparing submission materials.

Team communication and progress discussions supported coordination throughout the development process.

### Version Control

Git and GitHub were used to maintain the shared codebase and track development progress.

The team used:

- Feature branches for independent development.
- Descriptive commit messages.
- Pull requests for feature integration.
- A shared main branch.
- Incremental commits following implementation and testing checkpoints.

The repository's commit history provides evidence of individual contributions, feature development, integration, and bug resolution.

---

## Development Evidence

### Development Journal

The Development Journal documents the project's progression from initial planning through implementation, testing, integration, and deployment.

It includes:

- Development milestones.
- Feature implementation decisions.
- Technical challenges.
- Bug reports and resolutions.
- Testing procedures and results.
- Integration checkpoints.
- Individual and collaborative contributions.

[View Development Journal](Development_Journal.md)

### Trello Project Board

The Trello board provides evidence of task planning, responsibility assignment, development progress, testing, and project completion.

[View Santa's Workshop Trello Board](https://trello.com/b/6eYR8YgR/trajuansmithsantasworkshop)

### GitHub Development History

The repository's commit history and pull requests provide a chronological record of the application's development.

[View Commit History](../../commits/main/)

[View Pull Requests](../../pulls)

---

## Known Limitations

Although Santa's Workshop implements its core gameplay and progression systems, several limitations and design constraints remain.

| Limitation | Description |
|---|---|
| Visit-Only Gameplay | Guest and database fallback sessions do not save persistent progression, rewards, statistics, or leaderboard results. |
| Database Dependency | Authentication, persistent rewards, Holiday Magic purchases, and Story Mode progression require an available database connection. |
| Interrupted Sessions | Closing the browser unexpectedly may leave an unfinished gameplay session recorded with a playing status. |
| Connection Recovery | Players must start a new server-connected puzzle after recovering from a database connection failure. Local fallback progress is not synchronized automatically. |
| Festive Theme Recording | Theme selection and its inputs are recorded in the JavaScript game state at puzzle initialization rather than permanently stored in MariaDB. |
| Local Time Accuracy | Automatic festive theme selection depends on the player's device clock and local time zone. |
| Achievement Notifications | Dismissing the victory dialog early also dismisses any remaining achievement notifications. |
| Performance Statistics | Completion rates include unfinished sessions, which may affect the displayed percentage. |
| Accessibility Testing | Manual accessibility and keyboard navigation checks were performed, but a comprehensive WCAG compliance audit was not conducted. |

These limitations do not prevent normal puzzle gameplay but identify areas where the application could be expanded or refined.

---

## Future Improvements

Potential improvements for future development include:

- Automatic detection and cleanup of interrupted gameplay sessions.
- More detailed player performance analytics.
- Persistent festive theme history.
- Additional puzzle environments and Christmas-themed images.
- Additional collectible gifts and achievement categories.
- Expanded Story Mode chapters and narrative content.
- Additional Holiday Magic abilities.
- Automated end-to-end browser testing.
- More comprehensive accessibility testing.
- Improved recovery options for interrupted gameplay sessions.

These improvements are outside the current implementation scope and are not required to enjoy the existing application.

---

## Credits and Acknowledgments

### Development

Santa's Workshop was developed by Trajuan Smith and Hien Dao as part of Project 3 for CSC 4370 at Georgia State University.

### Visual Assets

The application uses Christmas-themed visual assets to create a consistent festive experience.

These assets include:

- Christmas Village puzzle artwork.
- Santa's Workshop puzzle artwork.
- Enchanted Forest puzzle artwork.
- Daytime and nighttime winter backgrounds.
- Collectible gift illustrations.
- Authentication and homepage illustrations.
- Festive decorative elements.

AI-assisted image generation was used to create custom artwork for the application.

The development team selected, organized, and integrated the visual assets into the gameplay interface, player profile, and supporting application pages.

### Music and Audio Credits

All externally sourced music and audio assets were obtained from OpenGameArt.org.

**Source:** [OpenGameArt — Christmas Audio Assets](https://opengameart.org/art-search-advanced?keys=christmas)

| Asset | Purpose | Source |
|---|---|---|
| `christmas_calm.mp3` | Calm background music | OpenGameArt.org |
| `christmas_Med.mp3` | Medium-intensity background music | OpenGameArt.org |
| `christmas_Rush.mp3` | High-intensity background music | OpenGameArt.org |
| `victory.mp3` | Puzzle completion audio | OpenGameArt.org |

Credit is extended to the original creators of these audio assets. Individual asset pages, creator names, and specific licensing information were not retained during development.

The development team does not claim original authorship of these audio assets. The assets were selected, converted, and integrated into the application for educational purposes.

The development team implemented the audio progression system, volume controls, playback transitions, and victory audio integration.

### Development Resources

The following technologies and resources supported application development:

- PHP and PDO.
- MariaDB and SQL.
- HTML5, CSS3, and JavaScript.
- Git and GitHub.
- Visual Studio Code.
- Trello.
- FileZilla.
- Georgia State University's CODD hosting environment.
- Browser Developer Tools.

---

## Artificial Intelligence Disclosure

Artificial intelligence tools, primarily OpenAI's ChatGPT, were used as development assistance throughout the project.

Significant AI assistance included:

- Project planning and requirement analysis.
- Application architecture and database design discussions.
- SQL schema query assistance.
- Debugging and troubleshooting.
- Christmas-themed image generation.
- Test case development and regression testing guidance.
- Technical documentation and README preparation.

AI-generated suggestions and code were reviewed, adapted, integrated, and tested by the development team.

The team made the final implementation decisions, maintained the project repository, performed application testing, resolved integration issues, and deployed the completed application to CODD.

The Development Journal and GitHub commit history provide additional evidence of the team's development process and individual contributions.

---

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

----

## Academic Information

This application was developed for educational purposes as part of Georgia State University's Fall 2026 Web Programming course.

**Project:** Winter Workshop 2026 — Santa's Workshop (Adaptive Play)

**Developers:** Trajuan Smith and Hien Dao

**Academic Track:** Undergraduate

---

Thank you for visiting Santa's Workshop. Merry Christmas!