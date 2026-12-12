-- Taifa Auto Works schema for MySQL 8.4+ / MariaDB 11+. Run with: php bin/migrate.php (idempotent).
-- Create the database first:  CREATE DATABASE carekar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    phone         VARCHAR(40),
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('customer', 'staff', 'admin') NOT NULL DEFAULT 'customer',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    DATETIME     NOT NULL,
    updated_at    DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vehicles (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           INT UNSIGNED NOT NULL,
    make              VARCHAR(60)  NOT NULL,
    model             VARCHAR(60)  NOT NULL,
    year              SMALLINT UNSIGNED,
    plate             VARCHAR(20)  NOT NULL,
    mileage           INT UNSIGNED,
    last_service_date DATE,
    notes             TEXT,
    created_at        DATETIME     NOT NULL,
    updated_at        DATETIME     NOT NULL,
    INDEX idx_vehicles_user (user_id),
    CONSTRAINT fk_vehicles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference      VARCHAR(12)  NOT NULL UNIQUE,
    user_id        INT UNSIGNED NULL,
    vehicle_id     INT UNSIGNED NULL,
    technician_id  INT UNSIGNED NULL,
    name           VARCHAR(120) NOT NULL,
    email          VARCHAR(190) NOT NULL,
    phone          VARCHAR(40)  NOT NULL,
    vehicle_make   VARCHAR(60)  NOT NULL,
    vehicle_model  VARCHAR(60)  NOT NULL,
    vehicle_year   SMALLINT UNSIGNED,
    plate          VARCHAR(20)  NOT NULL,
    mileage        INT UNSIGNED,
    service        VARCHAR(40)  NOT NULL,
    booking_date   DATE         NOT NULL,
    booking_time   CHAR(5)      NOT NULL,
    notes          TEXT,
    status         ENUM('pending', 'confirmed', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    work_notes     TEXT,
    created_at     DATETIME     NOT NULL,
    updated_at     DATETIME     NOT NULL,
    INDEX idx_bookings_slot (booking_date, booking_time),
    INDEX idx_bookings_user (user_id),
    INDEX idx_bookings_status (status),
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_bookings_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
    CONSTRAINT fk_bookings_technician FOREIGN KEY (technician_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    phone      VARCHAR(40),
    subject    VARCHAR(150) NOT NULL,
    body       TEXT         NOT NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscribers (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(190) NOT NULL UNIQUE,
    created_at DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS time_entries (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id   INT UNSIGNED NOT NULL,
    clock_in  DATETIME     NOT NULL,
    clock_out DATETIME     NULL,
    INDEX idx_time_entries_user (user_id, clock_in),
    CONSTRAINT fk_time_entries_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS throttles (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    throttle_key VARCHAR(190) NOT NULL,
    hit_at       INT UNSIGNED NOT NULL,
    INDEX idx_throttles_key (throttle_key, hit_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
