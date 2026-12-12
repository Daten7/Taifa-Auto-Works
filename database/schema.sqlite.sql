-- Taifa Auto Works schema for SQLite. Run with: php bin/migrate.php (idempotent).
-- Timestamps are stored as 'YYYY-MM-DD HH:MM:SS' text in the shop's timezone.

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    phone         TEXT,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'staff', 'admin')),
    is_active     INTEGER NOT NULL DEFAULT 1,
    created_at    TEXT    NOT NULL,
    updated_at    TEXT    NOT NULL
);

CREATE TABLE IF NOT EXISTS vehicles (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id           INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    make              TEXT    NOT NULL,
    model             TEXT    NOT NULL,
    year              INTEGER,
    plate             TEXT    NOT NULL,
    mileage           INTEGER,
    last_service_date TEXT,
    notes             TEXT,
    created_at        TEXT    NOT NULL,
    updated_at        TEXT    NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_vehicles_user ON vehicles(user_id);

CREATE TABLE IF NOT EXISTS bookings (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    reference      TEXT    NOT NULL UNIQUE,
    user_id        INTEGER REFERENCES users(id) ON DELETE SET NULL,
    vehicle_id     INTEGER REFERENCES vehicles(id) ON DELETE SET NULL,
    technician_id  INTEGER REFERENCES users(id) ON DELETE SET NULL,
    name           TEXT    NOT NULL,
    email          TEXT    NOT NULL,
    phone          TEXT    NOT NULL,
    vehicle_make   TEXT    NOT NULL,
    vehicle_model  TEXT    NOT NULL,
    vehicle_year   INTEGER,
    plate          TEXT    NOT NULL,
    mileage        INTEGER,
    service        TEXT    NOT NULL,
    booking_date   TEXT    NOT NULL,
    booking_time   TEXT    NOT NULL,
    notes          TEXT,
    status         TEXT    NOT NULL DEFAULT 'pending'
                   CHECK (status IN ('pending', 'confirmed', 'in_progress', 'completed', 'cancelled')),
    work_notes     TEXT,
    created_at     TEXT    NOT NULL,
    updated_at     TEXT    NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_bookings_slot ON bookings(booking_date, booking_time);
CREATE INDEX IF NOT EXISTS idx_bookings_user ON bookings(user_id);
CREATE INDEX IF NOT EXISTS idx_bookings_status ON bookings(status);

CREATE TABLE IF NOT EXISTS messages (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT    NOT NULL,
    email      TEXT    NOT NULL,
    phone      TEXT,
    subject    TEXT    NOT NULL,
    body       TEXT    NOT NULL,
    is_read    INTEGER NOT NULL DEFAULT 0,
    created_at TEXT    NOT NULL
);

CREATE TABLE IF NOT EXISTS subscribers (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    email      TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    created_at TEXT    NOT NULL
);

CREATE TABLE IF NOT EXISTS time_entries (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id   INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    clock_in  TEXT    NOT NULL,
    clock_out TEXT
);
CREATE INDEX IF NOT EXISTS idx_time_entries_user ON time_entries(user_id, clock_in);

CREATE TABLE IF NOT EXISTS throttles (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    throttle_key TEXT  NOT NULL,
    hit_at     INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_throttles_key ON throttles(throttle_key, hit_at);
