<?php

declare(strict_types=1);

namespace CareKar;

/**
 * Read-only application configuration built from environment variables
 * (loaded from .env) plus the editable business content in config/site.php.
 */
final class Config
{
    /** @param array<string, mixed> $values */
    private function __construct(private array $values)
    {
    }

    public static function fromEnvironment(string $root): self
    {
        $env = static fn (string $key, mixed $default = null): mixed => self::env($key, $default);

        $values = [
            'root' => $root,
            'app' => [
                'name' => $env('APP_NAME', 'Taifa Auto Works'),
                'env' => $env('APP_ENV', 'production'),
                'debug' => self::bool($env('APP_DEBUG', false)),
                'url' => rtrim((string) $env('APP_URL', 'http://127.0.0.1:8000'), '/'),
                'timezone' => $env('APP_TIMEZONE', 'Africa/Accra'),
                'trust_proxy' => self::bool($env('TRUST_PROXY', false)),
            ],
            'db' => [
                'connection' => $env('DB_CONNECTION', 'sqlite'),
                'database' => $env('DB_DATABASE', 'storage/database/carekar.sqlite'),
                'host' => $env('DB_HOST', '127.0.0.1'),
                'port' => (int) $env('DB_PORT', 3306),
                'username' => $env('DB_USERNAME', 'root'),
                'password' => $env('DB_PASSWORD', ''),
            ],
            'mail' => [
                'dsn' => $env('MAILER_DSN', 'log://default'),
                'from' => $env('MAIL_FROM', 'no-reply@taifaautoworks.example'),
                'from_name' => $env('MAIL_FROM_NAME', 'Taifa Auto Works'),
                'notify' => $env('SHOP_NOTIFY_EMAIL', 'bookings@taifaautoworks.example'),
            ],
            'session' => [
                'secure' => $env('SESSION_SECURE', 'auto'),
                'lifetime' => (int) $env('SESSION_IDLE_MINUTES', 120),
            ],
            'booking' => [
                'capacity' => max(1, (int) $env('BOOKING_SLOT_CAPACITY', 3)),
                'days_ahead' => max(1, (int) $env('BOOKING_DAYS_AHEAD', 60)),
            ],
            'log' => [
                'channel' => $env('LOG_CHANNEL', 'file'),
                'level' => $env('LOG_LEVEL', 'info'),
            ],
            // Where this deployment stores and sends personal data. Shown in the privacy notice
            // (Act 843 s.27(2)(g) recipients; s.30 processors, including those outside Ghana).
            'privacy' => [
                'hosting_provider' => (string) $env('HOSTING_PROVIDER', ''),
                'hosting_country' => (string) $env('HOSTING_COUNTRY', ''),
                'email_provider' => (string) $env('EMAIL_PROVIDER', ''),
                'email_country' => (string) $env('EMAIL_PROVIDER_COUNTRY', ''),
                // Run the daily retention clean-up automatically on the first request each day.
                'auto_retention' => self::bool($env('RETENTION_AUTO', true)),
            ],
            'site' => require $root . '/config/site.php',
        ];

        return new self($values);
    }

    /** @param array<string, mixed> $values Used by tests to build config without .env */
    public static function make(array $values): self
    {
        return new self($values);
    }

    /** Dot-notation lookup, e.g. get('db.connection'). */
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->values;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public function path(string $relative = ''): string
    {
        if ($relative !== '' && ($relative[0] === '/' || preg_match('~^[A-Za-z]:[\\\\/]~', $relative))) {
            return $relative; // already absolute
        }

        return rtrim((string) $this->values['root'], '/') . ($relative === '' ? '' : '/' . ltrim($relative, '/'));
    }

    /** Real environment variables win over values loaded from .env (which only populate $_ENV/$_SERVER). */
    private static function env(string $key, mixed $default): mixed
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? false;
        }

        return ($value === false || $value === null || $value === '') ? $default : $value;
    }

    private static function bool(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOL);
    }
}
