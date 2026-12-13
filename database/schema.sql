PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------------
-- Users (customers, shop owners and administrators)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'customer'
                          CHECK (role IN ('customer', 'owner', 'admin')),
    phone         TEXT,
    status        TEXT    NOT NULL DEFAULT 'active'
                          CHECK (status IN ('active', 'suspended')),
    last_login_at TEXT,
    created_at    TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TEXT
);

-- ---------------------------------------------------------------------------
-- Shop owner profiles (one per owner user)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS shop_owners (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id          INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    owner_name       TEXT    NOT NULL,
    contact_number   TEXT    NOT NULL,
    business_permit  TEXT,
    approval_status  TEXT    NOT NULL DEFAULT 'pending'
                             CHECK (approval_status IN ('pending', 'approved', 'rejected')),
    admin_notes      TEXT,
    reviewed_by      INTEGER REFERENCES users(id) ON DELETE SET NULL,
    reviewed_at      TEXT,
    created_at       TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TEXT
);

-- ---------------------------------------------------------------------------
-- Shop categories
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS shop_categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL UNIQUE,
    slug        TEXT    NOT NULL UNIQUE,
    kind        TEXT    NOT NULL DEFAULT 'both'
                        CHECK (kind IN ('barbershop', 'salon', 'both')),
    icon        TEXT    NOT NULL DEFAULT 'scissors',
    description TEXT,
    created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------------
-- Shops
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS shops (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_id         INTEGER NOT NULL REFERENCES shop_owners(id) ON DELETE CASCADE,
    category_id      INTEGER NOT NULL REFERENCES shop_categories(id),
    name             TEXT    NOT NULL,
    slug             TEXT    NOT NULL UNIQUE,
    address          TEXT    NOT NULL,
    barangay         TEXT    NOT NULL,
    contact_number   TEXT    NOT NULL,
    email            TEXT,
    description      TEXT    NOT NULL,
    operating_hours  TEXT    NOT NULL DEFAULT '{}',
    chairs           INTEGER NOT NULL DEFAULT 1,
    stations         INTEGER NOT NULL DEFAULT 1,
    capacity         INTEGER NOT NULL DEFAULT 1,
    price_range      TEXT    NOT NULL DEFAULT '₱'
                             CHECK (price_range IN ('₱', '₱₱', '₱₱₱')),
    status           TEXT    NOT NULL DEFAULT 'pending'
                             CHECK (status IN ('pending', 'approved', 'rejected', 'archived')),
    rejection_reason TEXT,
    is_featured      INTEGER NOT NULL DEFAULT 0,
    approved_by      INTEGER REFERENCES users(id) ON DELETE SET NULL,
    approved_at      TEXT,
    created_at       TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TEXT
);

-- The exact map coordinates for a shop (one row per shop)
CREATE TABLE IF NOT EXISTS shop_locations (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    shop_id    INTEGER NOT NULL UNIQUE REFERENCES shops(id) ON DELETE CASCADE,
    latitude   REAL    NOT NULL,
    longitude  REAL    NOT NULL,
    landmark   TEXT,
    created_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT
);

-- ---------------------------------------------------------------------------
-- Shop photo gallery
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS shop_photos (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    shop_id    INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
    file_path  TEXT    NOT NULL,
    caption    TEXT,
    is_cover   INTEGER NOT NULL DEFAULT 0,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------------
-- Services offered by a shop
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS services (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    shop_id          INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
    name             TEXT    NOT NULL,
    description      TEXT,
    price            REAL    NOT NULL CHECK (price >= 0),
    duration_minutes INTEGER,
    is_active        INTEGER NOT NULL DEFAULT 1,
    created_at       TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------------
-- Customer reviews
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    shop_id    INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title      TEXT,
    body       TEXT    NOT NULL,
    status     TEXT    NOT NULL DEFAULT 'published'
                       CHECK (status IN ('published', 'hidden')),
    created_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT,
    UNIQUE (shop_id, user_id)
);

-- ---------------------------------------------------------------------------
-- Star ratings (one per customer per shop, linked to their review)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ratings (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    shop_id    INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    review_id  INTEGER NOT NULL UNIQUE REFERENCES reviews(id) ON DELETE CASCADE,
    stars      INTEGER NOT NULL CHECK (stars BETWEEN 1 AND 5),
    created_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT,
    UNIQUE (shop_id, user_id)
);

-- ---------------------------------------------------------------------------
-- API keys (hashed credentials used by /api/v1)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS api_keys (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name         TEXT    NOT NULL,
    key_prefix   TEXT    NOT NULL,
    key_hash     TEXT    NOT NULL UNIQUE,
    scopes       TEXT    NOT NULL DEFAULT 'shops:read',
    last_used_at TEXT,
    expires_at   TEXT,
    revoked_at   TEXT,
    created_at   TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Fixed-window API request log used by the rate limiter.
CREATE TABLE IF NOT EXISTS api_requests (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    api_key_id INTEGER NOT NULL REFERENCES api_keys(id) ON DELETE CASCADE,
    method     TEXT    NOT NULL,
    path       TEXT    NOT NULL,
    ip         TEXT,
    created_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Remember-me selector/validator tokens. Only the validator hash is stored.
CREATE TABLE IF NOT EXISTS remember_tokens (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id        INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    selector       TEXT    NOT NULL UNIQUE,
    validator_hash TEXT    NOT NULL,
    expires_at     TEXT    NOT NULL,
    created_at     TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------------
-- Indexes
-- ---------------------------------------------------------------------------
CREATE INDEX IF NOT EXISTS idx_shops_status        ON shops(status);
CREATE INDEX IF NOT EXISTS idx_shops_category      ON shops(category_id);
CREATE INDEX IF NOT EXISTS idx_shops_owner         ON shops(owner_id);
CREATE INDEX IF NOT EXISTS idx_photos_shop         ON shop_photos(shop_id);
CREATE INDEX IF NOT EXISTS idx_services_shop       ON services(shop_id);
CREATE INDEX IF NOT EXISTS idx_reviews_shop        ON reviews(shop_id);
CREATE INDEX IF NOT EXISTS idx_reviews_status      ON reviews(status);
CREATE INDEX IF NOT EXISTS idx_ratings_shop        ON ratings(shop_id);
CREATE INDEX IF NOT EXISTS idx_users_role          ON users(role);
CREATE INDEX IF NOT EXISTS idx_locations_shop      ON shop_locations(shop_id);
CREATE INDEX IF NOT EXISTS idx_api_keys_user       ON api_keys(user_id);
CREATE INDEX IF NOT EXISTS idx_api_requests_key_time ON api_requests(api_key_id, created_at);
CREATE INDEX IF NOT EXISTS idx_remember_tokens_user ON remember_tokens(user_id);
