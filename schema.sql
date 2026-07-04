-- Happy Farmer (Счастливый фермер) database schema.
-- Safe to run repeatedly: it only creates tables/data when missing.

CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    coins         INT NOT NULL DEFAULT 100,
    level         INT NOT NULL DEFAULT 1,
    xp            INT NOT NULL DEFAULT 0,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Master data describing every crop the player can grow.
CREATE TABLE IF NOT EXISTS crops (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    crop_key     VARCHAR(30) NOT NULL UNIQUE,
    name         VARCHAR(50) NOT NULL,
    emoji        VARCHAR(10) NOT NULL,
    seed_cost    INT NOT NULL,
    grow_seconds INT NOT NULL,
    yield_qty    INT NOT NULL,
    sell_price   INT NOT NULL,
    xp_reward    INT NOT NULL,
    min_level    INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per plot of land owned by a player.
CREATE TABLE IF NOT EXISTS plots (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    slot_index INT NOT NULL,
    crop_id    INT NULL,
    planted_at DATETIME NULL,
    UNIQUE KEY uq_user_slot (user_id, slot_index),
    CONSTRAINT fk_plots_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_plots_crop FOREIGN KEY (crop_id) REFERENCES crops(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Harvested produce waiting to be sold at the market.
CREATE TABLE IF NOT EXISTS inventory (
    user_id  INT NOT NULL,
    crop_id  INT NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, crop_id),
    CONSTRAINT fk_inv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_inv_crop FOREIGN KEY (crop_id) REFERENCES crops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed the catalogue of crops. INSERT IGNORE keeps this idempotent.
INSERT IGNORE INTO crops (crop_key, name, emoji, seed_cost, grow_seconds, yield_qty, sell_price, xp_reward, min_level) VALUES
    ('wheat',   'Пшеница',  '🌾', 10,  8,  3,  6,  5,  1),
    ('carrot',  'Морковь',  '🥕', 20, 15,  2, 16,  8,  1),
    ('tomato',  'Помидор',  '🍅', 35, 25,  2, 28, 12,  2),
    ('corn',    'Кукуруза', '🌽', 55, 40,  3, 32, 20,  3),
    ('pumpkin', 'Тыква',    '🎃', 90, 60,  1,120, 35,  4);
