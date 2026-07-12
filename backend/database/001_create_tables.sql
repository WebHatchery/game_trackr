-- GameTrackr core schema.
-- Game status (upcoming/released) is derived from release_date at query time — no column.

CREATE TABLE IF NOT EXISTS games (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    igdb_id INT UNSIGNED NULL,
    title VARCHAR(255) NOT NULL,
    release_date DATE NULL,
    release_date_precision ENUM('day','month','quarter','year','tba') NOT NULL DEFAULT 'tba',
    developer VARCHAR(255) NULL,
    publisher VARCHAR(255) NULL,
    cover_url VARCHAR(512) NULL,
    summary TEXT NULL,
    hype INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_games_igdb (igdb_id),
    KEY idx_games_release (release_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS platforms (
    id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(32) NOT NULL,
    name VARCHAR(64) NOT NULL,
    short_label VARCHAR(24) NOT NULL,
    UNIQUE KEY uq_platforms_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS game_platforms (
    game_id INT UNSIGNED NOT NULL,
    platform_id TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (game_id, platform_id),
    CONSTRAINT fk_gp_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE,
    CONSTRAINT fk_gp_platform FOREIGN KEY (platform_id) REFERENCES platforms (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS genres (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(48) NOT NULL,
    name VARCHAR(64) NOT NULL,
    UNIQUE KEY uq_genres_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS game_genres (
    game_id INT UNSIGNED NOT NULL,
    genre_id SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (game_id, genre_id),
    CONSTRAINT fk_gg_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE,
    CONSTRAINT fk_gg_genre FOREIGN KEY (genre_id) REFERENCES genres (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A game's identity in an external store; required before any price can be fetched.
CREATE TABLE IF NOT EXISTS game_stores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    game_id INT UNSIGNED NOT NULL,
    store ENUM('steam','gmg','fanatical','psn','xbox','eshop','itad') NOT NULL,
    external_id VARCHAR(64) NOT NULL,
    url VARCHAR(512) NULL,
    UNIQUE KEY uq_gs_game_store (game_id, store),
    CONSTRAINT fk_gs_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Append-only price history; historical low = MIN(price_cents) per game. Never pruned.
CREATE TABLE IF NOT EXISTS prices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    game_id INT UNSIGNED NOT NULL,
    store ENUM('steam','gmg','fanatical','psn','xbox','eshop','itad') NOT NULL,
    price_cents INT UNSIGNED NOT NULL,
    regular_price_cents INT UNSIGNED NULL,
    currency CHAR(3) NOT NULL DEFAULT 'AUD',
    on_sale TINYINT(1) NOT NULL DEFAULT 0,
    checked_at DATETIME NOT NULL,
    KEY idx_prices_lookup (game_id, store, checked_at),
    CONSTRAINT fk_prices_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Written by the IGDB sync when a stored date differs; powers the "Date changed" section.
CREATE TABLE IF NOT EXISTS release_date_changes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    game_id INT UNSIGNED NOT NULL,
    old_date DATE NULL,
    old_precision ENUM('day','month','quarter','year','tba') NOT NULL,
    new_date DATE NULL,
    new_precision ENUM('day','month','quarter','year','tba') NOT NULL,
    detected_at DATETIME NOT NULL,
    KEY idx_rdc_game (game_id, detected_at),
    CONSTRAINT fk_rdc_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- user_id comes from the shared WebHatchery JWT; there is no local users table.
CREATE TABLE IF NOT EXISTS wishlist_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    game_id INT UNSIGNED NOT NULL,
    status ENUM('interested','day_one','waiting_for_sale') NOT NULL DEFAULT 'interested',
    target_price_cents INT UNSIGNED NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wishlist_user_game (user_id, game_id),
    KEY idx_wishlist_user (user_id),
    CONSTRAINT fk_wl_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Written by sync workers, read by the notification bell.
CREATE TABLE IF NOT EXISTS alerts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    game_id INT UNSIGNED NOT NULL,
    type ENUM('price_target','released','date_changed') NOT NULL,
    payload JSON NULL,
    triggered_at DATETIME NOT NULL,
    seen_at DATETIME NULL,
    KEY idx_alerts_user (user_id, seen_at),
    CONSTRAINT fk_alerts_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
