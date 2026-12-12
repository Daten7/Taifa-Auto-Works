<?php

declare(strict_types=1);

namespace CareKar\Services;

use CareKar\Http\Session;
use CareKar\Repositories\UserRepository;
use CareKar\Support\Throttle;

/** Session-based authentication with password hashing and login throttling. */
final class Auth
{
    public const MAX_ATTEMPTS = 5;
    public const LOCKOUT_SECONDS = 900;

    /** @var array<string, mixed>|null|false false = not loaded yet */
    private array|null|false $user = false;

    public function __construct(
        private UserRepository $users,
        private Session $session,
        private Throttle $throttle,
    ) {
    }

    public static function hash(string $password): string
    {
        return password_hash($password, self::algorithm());
    }

    /** Argon2id when PHP is built with it (libsodium/libargon2), otherwise bcrypt. */
    private static function algorithm(): string
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function attempt(string $email, string $password, string $ip): array
    {
        $key = 'login|' . $ip . '|' . strtolower(trim($email));
        if ($this->throttle->tooManyAttempts($key, self::MAX_ATTEMPTS, self::LOCKOUT_SECONDS)) {
            return ['ok' => false, 'error' => 'Too many sign-in attempts. Please wait 15 minutes and try again.'];
        }

        $user = $this->users->findByEmail($email);
        // Always run password_verify to keep response time similar for unknown emails.
        static $dummyHash = null;
        $dummyHash ??= self::hash(bin2hex(random_bytes(16)));
        $valid = password_verify($password, (string) ($user['password_hash'] ?? $dummyHash));

        if (!$user || !$valid) {
            $this->throttle->hit($key);

            return ['ok' => false, 'error' => 'That email and password combination is not correct.'];
        }
        if (!(int) $user['is_active']) {
            return ['ok' => false, 'error' => 'This account has been deactivated. Please contact the workshop.'];
        }

        if (password_needs_rehash((string) $user['password_hash'], self::algorithm())) {
            $this->users->updatePassword((int) $user['id'], self::hash($password));
            $user = $this->users->find((int) $user['id']) ?? $user;
        }

        $this->throttle->clear($key);
        $this->login($user);

        return ['ok' => true];
    }

    /** @param array<string, mixed> $user */
    public function login(array $user): void
    {
        $this->session->regenerate();
        $this->session->set('user_id', (int) $user['id']);
        $this->session->set('last_activity', time());
        $this->session->set('password_fingerprint', self::fingerprint($user));
        $this->user = $user;
    }

    /**
     * Ties a session to the password it was signed in with. When the password changes, every
     * other session's fingerprint stops matching and that session is signed out.
     *
     * @param array<string, mixed> $user
     */
    private static function fingerprint(array $user): string
    {
        return hash('sha256', (string) ($user['password_hash'] ?? ''));
    }

    public function logout(): void
    {
        $this->session->invalidate();
        $this->user = null;
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        if ($this->user === false) {
            $id = $this->session->get('user_id');
            $user = $id ? $this->users->find((int) $id) : null;
            $this->user = ($user && (int) $user['is_active']) ? $user : null;

            if ($this->user) {
                $stored = $this->session->get('password_fingerprint');
                if ($stored === null) {
                    // Signed in before fingerprints existed: adopt the current one.
                    $this->session->set('password_fingerprint', self::fingerprint($this->user));
                } elseif (!hash_equals((string) $stored, self::fingerprint($this->user))) {
                    $this->logout();
                    $this->session->flash('info', 'Your password was changed. Please sign in again.');
                }
            }
        }

        return $this->user;
    }

    public function id(): ?int
    {
        return isset($this->user()['id']) ? (int) $this->user()['id'] : null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->user()['role'] ?? null, $roles, true);
    }

    /** Log out users who have been idle for longer than $minutes. Returns true if they were logged out. */
    public function enforceIdleTimeout(int $minutes): bool
    {
        if (!$this->session->get('user_id')) {
            return false;
        }
        $last = (int) $this->session->get('last_activity', time());
        if (time() - $last > $minutes * 60) {
            $this->logout();

            return true;
        }
        $this->session->set('last_activity', time());

        return false;
    }

    /** Where each role lands after signing in. */
    public function homePath(): string
    {
        return match ($this->user()['role'] ?? null) {
            'admin' => '/admin',
            'staff' => '/staff',
            default => '/account',
        };
    }
}
