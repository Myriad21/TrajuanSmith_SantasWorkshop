-- Saving Christmas story progression.
-- Apply after database/schema.sql has created the player and game-session tables.

CREATE TABLE IF NOT EXISTS sw_story_progress (
    user_id INT UNSIGNED NOT NULL,

    chapter_number TINYINT UNSIGNED NOT NULL,

    status ENUM(
        'locked',
        'unlocked',
        'in_progress',
        'completed'
    ) NOT NULL DEFAULT 'locked',

    game_session_id INT UNSIGNED NULL,

    unlocked_at TIMESTAMP NULL DEFAULT NULL,

    completed_at TIMESTAMP NULL DEFAULT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id, chapter_number),

    UNIQUE KEY uq_sw_story_game_session (game_session_id),

    CONSTRAINT fk_sw_story_player
        FOREIGN KEY (user_id)
        REFERENCES sw_player_profiles(user_id)
        ON DELETE CASCADE,

    CONSTRAINT fk_sw_story_game_session
        FOREIGN KEY (game_session_id)
        REFERENCES sw_game_sessions(session_id),

    CONSTRAINT chk_sw_story_chapter
        CHECK (chapter_number BETWEEN 1 AND 3),

    INDEX idx_sw_story_status (
        user_id,
        status
    )

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
