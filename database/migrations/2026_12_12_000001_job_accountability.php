<?php

declare(strict_types=1);

/*
 * Accountability for cancellations and late jobs (December 2026):
 *  - bookings.cancellation_reason: why a booking was cancelled, shown to the customer
 *  - bookings.started_at / closed_at: when the technician started, and when the booking was
 *    completed or cancelled. Used to tell whether a job ran over its usual time, and to move
 *    closed bookings out of the default admin list
 *  - bookings.delay_reason (+ who and when): the explanation for a job that runs late
 *  - booking_concerns: a customer's question about a delay, the workshop's answer, and whether
 *    the customer accepted it
 *
 * Written to be safe to re-run if it stops half-way (MySQL commits DDL implicitly).
 */

use CareKar\Database;

return static function (PDO $pdo, string $driver): void {
    $mysql = $driver === 'mysql';
    $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $id = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $datetime = $mysql ? 'DATETIME' : 'TEXT';
    $int = $mysql ? 'INT UNSIGNED' : 'INTEGER';
    $status = $mysql ? 'VARCHAR(20)' : 'TEXT';

    foreach ([
        'cancellation_reason' => 'TEXT NULL',
        'started_at' => "{$datetime} NULL",
        'closed_at' => "{$datetime} NULL",
        'delay_reason' => 'TEXT NULL',
        'delay_reason_at' => "{$datetime} NULL",
        'delay_reason_by' => "{$int} NULL",
    ] as $column => $definition) {
        if (!Database::hasColumn($pdo, 'bookings', $column)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN {$column} {$definition}");
        }
    }
    // Bookings closed before this migration: the last update is the best available closing time.
    $pdo->exec("UPDATE bookings SET closed_at = updated_at WHERE closed_at IS NULL AND status IN ('completed', 'cancelled')");

    // One concern per booking (UNIQUE), deleted with the booking.
    $pdo->exec("CREATE TABLE IF NOT EXISTS booking_concerns (
        id           {$id},
        booking_id   {$int} NOT NULL UNIQUE,
        message      TEXT NOT NULL,
        status       {$status} NOT NULL DEFAULT 'open',
        response     TEXT,
        responded_at {$datetime} NULL,
        responded_by {$int} NULL,
        created_at   {$datetime} NOT NULL,
        updated_at   {$datetime} NOT NULL,
        CONSTRAINT fk_concerns_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
    ){$suffix}");
};
