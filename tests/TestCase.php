<?php

declare(strict_types=1);

namespace CareKar\Tests;

use CareKar\App;
use CareKar\Config;
use CareKar\Database;
use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\TestCase as BaseTestCase;

/** Boots the app against a fresh in-memory SQLite database with the clock frozen. */
abstract class TestCase extends BaseTestCase
{
    protected App $app;
    protected PDO $db;

    /** Wednesday 10 June 2026, 10:00 in Accra (not a public holiday). */
    protected const NOW = '2026-06-10 10:00:00';

    protected function setUp(): void
    {
        $root = dirname(__DIR__);
        $GLOBALS['carekar_now'] = new DateTimeImmutable(static::NOW);

        $config = Config::make([
            'root' => $root,
            'app' => ['name' => 'Taifa Auto Works Test', 'env' => 'testing', 'debug' => true, 'url' => 'http://localhost', 'timezone' => 'Africa/Accra', 'trust_proxy' => false],
            'db' => ['connection' => 'sqlite', 'database' => ':memory:'],
            'mail' => ['dsn' => 'array://', 'from' => 'test@example.com', 'from_name' => 'Test', 'notify' => 'shop@example.com'],
            'session' => ['secure' => 'false', 'lifetime' => 120],
            'booking' => ['capacity' => 2, 'days_ahead' => 30],
            'log' => ['channel' => 'null', 'level' => 'debug'],
            'privacy' => ['hosting_provider' => '', 'hosting_country' => '', 'email_provider' => '', 'email_country' => '', 'auto_retention' => false],
            'site' => require $root . '/config/site.php',
        ]);

        $this->db = Database::connect($config);
        Database::migrate($this->db, $root . '/database');
        $this->app = new App($config, $this->db);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['carekar_now']);
    }

    /** @return array<string, string> a valid booking form submission */
    protected function bookingInput(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kofi Test', 'email' => 'Kofi@Example.com', 'phone' => '024 123 4567',
            'vehicle_make' => 'Toyota', 'vehicle_model' => 'Corolla', 'vehicle_year' => '2018', 'plate' => 'gr 1234-18',
            'mileage' => '60000', 'service' => 'brakes', 'booking_date' => '2026-06-11', 'booking_time' => '09:00', 'notes' => '',
            'vehicle_id' => '', 'accept_terms' => '1',
        ], $overrides);
    }
}
