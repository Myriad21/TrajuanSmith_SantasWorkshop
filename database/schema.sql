-- Santa's Workshop Database Schema
-- Project 3 - Web Development

-- =========================================
-- Authentication
-- =========================================

CREATE TABLE IF NOT EXISTS sw_users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    username VARCHAR(30) NOT NULL,

    password_hash VARCHAR(255) NOT NULL,

    created_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_sw_user_username (username)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================
-- Table 1: Puzzle Configurations
-- =========================================

CREATE TABLE IF NOT EXISTS sw_puzzle_configurations (
    puzzle_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    puzzle_mode ENUM(
        'village',
        'workshop',
        'forest'
    ) NOT NULL,

    board_size TINYINT UNSIGNED NOT NULL,

    difficulty ENUM(
        'easy',
        'normal',
        'hard'
    ) NOT NULL,

    initial_board JSON NOT NULL,

    solution_path JSON NOT NULL,

    shuffle_count SMALLINT UNSIGNED NOT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_sw_board_size
        CHECK (board_size IN (3, 4, 6, 8, 10)),

    CONSTRAINT chk_sw_shuffle_count
        CHECK (shuffle_count > 0),

    INDEX idx_sw_puzzle_settings (
        puzzle_mode,
        board_size,
        difficulty
    )

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =========================================
-- Table 2: Player Profiles
-- =========================================

CREATE TABLE IF NOT EXISTS sw_player_profiles (
    user_id INT UNSIGNED PRIMARY KEY,

    display_name VARCHAR(50) NOT NULL,

    magic_stars INT UNSIGNED NOT NULL DEFAULT 0,

    adaptive_difficulty ENUM(
        'easy',
        'normal',
        'hard'
    ) NOT NULL DEFAULT 'easy',

    created_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =========================================
-- Table 3: Game Sessions
-- =========================================

CREATE TABLE IF NOT EXISTS sw_game_sessions (
    session_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT UNSIGNED NOT NULL,

    puzzle_id INT UNSIGNED NOT NULL,

    difficulty_mode ENUM(
        'manual',
        'adaptive'
    ) NOT NULL,

    status ENUM(
        'playing',
        'completed',
        'abandoned'
    ) NOT NULL DEFAULT 'playing',

    moves INT UNSIGNED NOT NULL DEFAULT 0,

    elapsed_time INT UNSIGNED NOT NULL DEFAULT 0,

    hint_limit TINYINT UNSIGNED NOT NULL,

    preview_limit TINYINT UNSIGNED NOT NULL,

    hints_used TINYINT UNSIGNED NOT NULL DEFAULT 0,

    previews_used TINYINT UNSIGNED NOT NULL DEFAULT 0,

    assistance_used BOOLEAN NOT NULL DEFAULT FALSE,

    reset_count INT UNSIGNED NOT NULL DEFAULT 0,

    started_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    ended_at TIMESTAMP NULL DEFAULT NULL,

    CONSTRAINT fk_sw_session_player
        FOREIGN KEY (user_id)
        REFERENCES sw_player_profiles(user_id),

    CONSTRAINT fk_sw_session_puzzle
        FOREIGN KEY (puzzle_id)
        REFERENCES sw_puzzle_configurations(puzzle_id),

    CONSTRAINT chk_sw_hint_usage
        CHECK (hints_used <= hint_limit),

    CONSTRAINT chk_sw_preview_usage
        CHECK (previews_used <= preview_limit),

    CONSTRAINT chk_sw_session_end
        CHECK (
            (status = 'playing' AND ended_at IS NULL)
            OR
            (
                status IN ('completed', 'abandoned')
                AND ended_at IS NOT NULL
            )
        ),

    INDEX idx_sw_player_sessions (
        user_id,
        status,
        ended_at
    ),

    INDEX idx_sw_session_ranking (
        status,
        puzzle_id,
        elapsed_time,
        moves
    )

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================
-- Table 4: Skill History
-- =========================================

CREATE TABLE IF NOT EXISTS sw_skill_history (
    history_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    session_id INT UNSIGNED NOT NULL UNIQUE,

    performance_rating ENUM(
        'strong',
        'average',
        'weak'
    ) NOT NULL,

    previous_difficulty ENUM(
        'easy',
        'normal',
        'hard'
    ) NOT NULL,

    recommended_difficulty ENUM(
        'easy',
        'normal',
        'hard'
    ) NOT NULL,

    strong_streak INT UNSIGNED NOT NULL DEFAULT 0,

    weak_streak INT UNSIGNED NOT NULL DEFAULT 0,

    time_threshold INT UNSIGNED NOT NULL,

    move_threshold INT UNSIGNED NOT NULL,

    weak_time_threshold INT UNSIGNED NOT NULL,

    weak_move_threshold INT UNSIGNED NOT NULL,

    evaluated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_sw_skill_session
        FOREIGN KEY (session_id)
        REFERENCES sw_game_sessions(session_id),

    CONSTRAINT chk_sw_skill_streak
        CHECK (
            strong_streak = 0
            OR weak_streak = 0
        ),

    CONSTRAINT chk_sw_skill_thresholds
        CHECK (
            time_threshold > 0
            AND move_threshold > 0
            AND weak_time_threshold > time_threshold
            AND weak_move_threshold > move_threshold
        )

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================
-- Table 5: Magic Transactions
-- =========================================

CREATE TABLE IF NOT EXISTS sw_magic_transactions (
    transaction_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    session_id INT UNSIGNED NOT NULL,

    transaction_type ENUM(
        'completion_reward',
        'hint',
        'preview'
    ) NOT NULL,

    amount INT NOT NULL,

    balance_after INT UNSIGNED NOT NULL,

    request_id VARCHAR(64) NOT NULL UNIQUE,

    reward_session_id INT UNSIGNED
        GENERATED ALWAYS AS (
            CASE
                WHEN transaction_type = 'completion_reward'
                THEN session_id
                ELSE NULL
            END
        ) STORED,

    created_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_sw_magic_session
        FOREIGN KEY (session_id)
        REFERENCES sw_game_sessions(session_id),

    CONSTRAINT chk_sw_magic_amount
        CHECK (
            (transaction_type = 'completion_reward'
                AND amount = 2)
            OR
            (transaction_type = 'hint'
                AND amount = -2)
            OR
            (transaction_type = 'preview'
                AND amount = -1)
        ),

    UNIQUE KEY uq_sw_completion_reward (
        reward_session_id
    ),

    INDEX idx_sw_magic_session (
        session_id,
        transaction_type
    )

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =========================================
-- Table 6: Analytics
-- =========================================

CREATE TABLE IF NOT EXISTS sw_analytics (
    analytics_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT UNSIGNED NULL DEFAULT NULL,

    session_id INT UNSIGNED NULL DEFAULT NULL,

    event_category ENUM(
        'gameplay',
        'assistance',
        'difficulty',
        'authentication',
        'reward',
        'story',
        'preferences',
        'system'
    ) NOT NULL,

    event_name VARCHAR(60) NOT NULL,

    event_data JSON NULL,

    duration_ms INT UNSIGNED NULL DEFAULT NULL,

    success BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_sw_analytics_player
        FOREIGN KEY (user_id)
        REFERENCES sw_player_profiles(user_id),

    CONSTRAINT fk_sw_analytics_session
        FOREIGN KEY (session_id)
        REFERENCES sw_game_sessions(session_id),

    INDEX idx_sw_analytics_player (
        user_id,
        created_at
    ),

    INDEX idx_sw_analytics_event (
        event_category,
        event_name,
        created_at
    ),

    INDEX idx_sw_analytics_session (
        session_id
    )

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================
-- Table 7: Gift Achievements
-- =========================================

CREATE TABLE IF NOT EXISTS sw_gift_achievements (
    user_id INT UNSIGNED NOT NULL,

    gift_key VARCHAR(50) NOT NULL,

    earned_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id, gift_key),

    CONSTRAINT fk_sw_gift_player
        FOREIGN KEY (user_id)
        REFERENCES sw_player_profiles(user_id)
        ON DELETE CASCADE,

    INDEX idx_sw_gift_earned (
        user_id,
        earned_at
    )

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;