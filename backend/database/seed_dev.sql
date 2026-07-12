-- Development seed data. Loaded by bin/db-init.php only when the games table is empty.
-- Dashboard-driving games use dates relative to CURDATE() so every section has content
-- whenever the seed is loaded. Prices are AUD cents.

INSERT INTO platforms (slug, name, short_label) VALUES
    ('pc', 'PC', 'PC'),
    ('ps5', 'PlayStation 5', 'PS5'),
    ('xbox-series', 'Xbox Series X|S', 'XSX'),
    ('switch', 'Nintendo Switch', 'NSW'),
    ('switch-2', 'Nintendo Switch 2', 'NSW2'),
    ('steam-deck', 'Steam Deck', 'Deck');

INSERT INTO genres (slug, name) VALUES
    ('action-rpg', 'Action RPG'),
    ('action-adventure', 'Action Adventure'),
    ('shooter', 'Shooter'),
    ('racing', 'Racing'),
    ('metroidvania', 'Metroidvania'),
    ('roguelike', 'Roguelike'),
    ('open-world', 'Open World');

-- ---------- Released games (fixed dates, real store IDs where known) ----------

INSERT INTO games (id, title, release_date, release_date_precision, developer, publisher, summary) VALUES
    (1, 'Monster Hunter Wilds', '2025-02-28', 'day', 'Capcom', 'Capcom',
     'Hunt colossal monsters across a living, ever-changing wilderness.'),
    (2, 'Baldur''s Gate 3', '2023-08-03', 'day', 'Larian Studios', 'Larian Studios',
     'A party-based RPG set in the Forgotten Realms.'),
    (3, 'Hollow Knight: Silksong', '2025-09-04', 'day', 'Team Cherry', 'Team Cherry',
     'Ascend a kingdom of silk and song as the lethal hunter Hornet.'),
    (4, 'Ghost of Yotei', '2025-10-02', 'day', 'Sucker Punch Productions', 'Sony Interactive Entertainment',
     'An open-world samurai adventure set around Mount Yotei.');

-- ---------- Upcoming games with dashboard-relative dates ----------

INSERT INTO games (id, title, release_date, release_date_precision, developer, publisher, summary) VALUES
    (5, 'S.T.A.L.K.E.R. 2: Heart of Chornobyl — Definitive Edition', DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'day',
     'GSC Game World', 'GSC Game World', 'Survive the Zone in the definitive edition of the sequel.'),
    (6, 'Hauntii', DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'day',
     'Moonloop Games', 'Firestoke', 'Haunt creatures and objects to explore a hand-drawn afterlife.'),
    (7, 'The Land Beneath Us', DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'day',
     'FairPlay Studios', 'Dear Villagers', 'A turn-based dungeon crawler beneath a ruined Welsh mythos.'),
    (8, 'F1 26', DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'day',
     'Codemasters', 'EA Sports', 'The official game of the 2026 FIA Formula One World Championship.'),
    (9, 'Phantom Blade Zero', DATE_ADD(CURDATE(), INTERVAL 26 DAY), 'day',
     'S-GAME', 'S-GAME', 'A kung-fu action RPG of vengeance in a dark steampunk world.');

-- Just released (within the last two weeks)
INSERT INTO games (id, title, release_date, release_date_precision, developer, publisher, summary) VALUES
    (10, 'Starlight Vagrant', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'day',
     'Nightjar Collective', 'Nightjar Collective', 'A melancholy roguelike about ferrying souls between dying stars.');

-- Fuzzy release dates
INSERT INTO games (id, title, release_date, release_date_precision, developer, publisher, summary) VALUES
    (11, 'Grand Theft Auto VI', '2026-11-19', 'day', 'Rockstar Games', 'Rockstar Games',
     'Return to Vice City with Lucia and Jason.'),
    (12, 'The Witcher IV', '2027-01-01', 'year', 'CD Projekt Red', 'CD Projekt Red',
     'A new saga begins with Ciri on the Path.');

-- ---------- Platform links ----------

INSERT INTO game_platforms (game_id, platform_id)
SELECT g.id, p.id FROM platforms p JOIN games g ON (
    (g.id = 1  AND p.slug IN ('pc', 'ps5', 'xbox-series')) OR
    (g.id = 2  AND p.slug IN ('pc', 'ps5', 'xbox-series', 'steam-deck')) OR
    (g.id = 3  AND p.slug IN ('pc', 'ps5', 'xbox-series', 'switch', 'switch-2', 'steam-deck')) OR
    (g.id = 4  AND p.slug IN ('ps5')) OR
    (g.id = 5  AND p.slug IN ('pc', 'xbox-series')) OR
    (g.id = 6  AND p.slug IN ('pc', 'switch')) OR
    (g.id = 7  AND p.slug IN ('pc', 'switch', 'ps5', 'xbox-series')) OR
    (g.id = 8  AND p.slug IN ('pc', 'ps5', 'xbox-series')) OR
    (g.id = 9  AND p.slug IN ('pc', 'ps5')) OR
    (g.id = 10 AND p.slug IN ('pc', 'steam-deck')) OR
    (g.id = 11 AND p.slug IN ('ps5', 'xbox-series')) OR
    (g.id = 12 AND p.slug IN ('pc', 'ps5', 'xbox-series'))
);

INSERT INTO game_genres (game_id, genre_id)
SELECT g.id, ge.id FROM genres ge JOIN games g ON (
    (g.id = 1  AND ge.slug IN ('action-rpg')) OR
    (g.id = 2  AND ge.slug IN ('action-rpg')) OR
    (g.id = 3  AND ge.slug IN ('metroidvania', 'action-adventure')) OR
    (g.id = 4  AND ge.slug IN ('action-adventure', 'open-world')) OR
    (g.id = 5  AND ge.slug IN ('shooter', 'open-world')) OR
    (g.id = 6  AND ge.slug IN ('action-adventure')) OR
    (g.id = 7  AND ge.slug IN ('roguelike')) OR
    (g.id = 8  AND ge.slug IN ('racing')) OR
    (g.id = 9  AND ge.slug IN ('action-rpg')) OR
    (g.id = 10 AND ge.slug IN ('roguelike')) OR
    (g.id = 11 AND ge.slug IN ('action-adventure', 'open-world')) OR
    (g.id = 12 AND ge.slug IN ('action-rpg', 'open-world'))
);

-- ---------- Store identities (real Steam appids where known) ----------

INSERT INTO game_stores (game_id, store, external_id, url) VALUES
    (1, 'steam', '2246340', 'https://store.steampowered.com/app/2246340'),
    (2, 'steam', '1086940', 'https://store.steampowered.com/app/1086940'),
    (3, 'steam', '1030300', 'https://store.steampowered.com/app/1030300'),
    (4, 'psn', 'ghost-of-yotei', NULL),
    (10, 'steam', '999999', NULL);

-- ---------- Price history (AUD cents; multiple rows demo historical low) ----------

INSERT INTO prices (game_id, store, price_cents, regular_price_cents, on_sale, checked_at) VALUES
    -- Monster Hunter Wilds: current best = Fanatical
    (1, 'steam',     8995, 8995, 0, DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (1, 'steam',     8995, 8995, 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (1, 'gmg',       7999, 8995, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (1, 'fanatical', 7695, 8995, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (1, 'fanatical', 6995, 8995, 1, DATE_SUB(NOW(), INTERVAL 60 DAY)),
    -- Baldur's Gate 3: was cheaper at launch sale than today
    (2, 'steam',     8995, 8995, 0, DATE_SUB(NOW(), INTERVAL 90 DAY)),
    (2, 'steam',     7196, 8995, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (2, 'gmg',       7495, 8995, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    -- Silksong
    (3, 'steam',     2895, 2895, 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (3, 'fanatical', 2750, 2895, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    -- Ghost of Yotei: manual PSN entry
    (4, 'psn',      10995, 10995, 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    -- Starlight Vagrant: launch discount
    (10, 'steam',    4250, 4999, 1, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ---------- A release-date change (F1 26 slipped a week, detected 2 days ago) ----------

INSERT INTO release_date_changes (game_id, old_date, old_precision, new_date, new_precision, detected_at) VALUES
    (8, DATE_ADD(CURDATE(), INTERVAL 13 DAY), 'day', DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'day', DATE_SUB(NOW(), INTERVAL 2 DAY));

-- ---------- Wishlist + alert for dev user 1 ----------

INSERT INTO wishlist_items (user_id, game_id, status, target_price_cents, notes) VALUES
    (1, 11, 'day_one', NULL, 'Preorder as soon as PC version is announced.'),
    (1, 3,  'waiting_for_sale', 2000, 'Waiting for a deeper discount.'),
    (1, 1,  'waiting_for_sale', 6000, NULL),
    (1, 5,  'interested', NULL, NULL),
    (1, 8,  'interested', 7000, NULL);

INSERT INTO alerts (user_id, game_id, type, payload, triggered_at, seen_at) VALUES
    (1, 8, 'date_changed',
     JSON_OBJECT('old_date', DATE_ADD(CURDATE(), INTERVAL 13 DAY), 'new_date', DATE_ADD(CURDATE(), INTERVAL 20 DAY)),
     DATE_SUB(NOW(), INTERVAL 2 DAY), NULL);
