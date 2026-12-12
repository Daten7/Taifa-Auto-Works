<?php

declare(strict_types=1);

namespace CareKar\Tests\Unit;

use CareKar\Services\Auth;
use CareKar\Tests\TestCase;

final class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->users()->create('Ama', 'ama@example.com', null, Auth::hash('a-long-password'), 'customer');
    }

    public function testPasswordsAreHashedNotStored(): void
    {
        $user = $this->app->users()->findByEmail('AMA@example.com');

        self::assertNotNull($user);
        self::assertStringStartsWith('$argon2id$', $user['password_hash']);
        self::assertTrue(password_verify('a-long-password', $user['password_hash']));
    }

    public function testSuccessfulLoginSetsSessionAndHomePath(): void
    {
        $result = $this->app->auth()->attempt('ama@example.com', 'a-long-password', '1.2.3.4');

        self::assertTrue($result['ok']);
        self::assertTrue($this->app->auth()->check());
        self::assertSame('/account', $this->app->auth()->homePath());
    }

    public function testWrongPasswordFailsWithGenericMessage(): void
    {
        $wrong = $this->app->auth()->attempt('ama@example.com', 'nope', '1.2.3.4');
        $unknown = $this->app->auth()->attempt('ghost@example.com', 'nope', '1.2.3.4');

        self::assertFalse($wrong['ok']);
        self::assertSame($wrong['error'], $unknown['error']); // no user enumeration
    }

    public function testLoginIsThrottledAfterRepeatedFailures(): void
    {
        for ($i = 0; $i < Auth::MAX_ATTEMPTS; $i++) {
            $this->app->auth()->attempt('ama@example.com', 'wrong', '1.2.3.4');
        }
        $result = $this->app->auth()->attempt('ama@example.com', 'a-long-password', '1.2.3.4');

        self::assertFalse($result['ok']);
        self::assertStringContainsString('Too many', $result['error']);
        // A different IP is not affected.
        self::assertTrue($this->app->auth()->attempt('ama@example.com', 'a-long-password', '5.6.7.8')['ok']);
    }

    public function testDeactivatedUsersCannotSignIn(): void
    {
        $user = $this->app->users()->findByEmail('ama@example.com');
        $this->app->users()->setActive((int) $user['id'], false);

        self::assertFalse($this->app->auth()->attempt('ama@example.com', 'a-long-password', '1.2.3.4')['ok']);
    }

    public function testChangingPasswordSignsOutOtherSessions(): void
    {
        // Device A signs in; its session is kept aside.
        $this->app->auth()->attempt('ama@example.com', 'a-long-password', '1.2.3.4');
        $deviceA = $this->sessionData();

        // Device B signs in and changes the password, then signs in again as the controller does.
        $this->app->session->invalidate();
        $auth = $this->freshAuth();
        $auth->attempt('ama@example.com', 'a-long-password', '1.2.3.4');
        $id = (int) $auth->id();
        $this->app->users()->updatePassword($id, Auth::hash('a-new-long-password'));
        $auth->login((array) $this->app->users()->find($id));
        $deviceB = $this->sessionData();

        // Device A's next request: signed out, with a message.
        $this->loadSession($deviceA);
        self::assertFalse($this->freshAuth()->check());
        self::assertNull($this->app->session->get('user_id'));

        // Device B's next request: still signed in.
        $this->loadSession($deviceB);
        self::assertTrue($this->freshAuth()->check());
    }

    public function testSessionsFromBeforeFingerprintsStaySignedIn(): void
    {
        $user = $this->app->users()->findByEmail('ama@example.com');
        $this->app->session->set('user_id', (int) $user['id']);

        self::assertTrue($this->freshAuth()->check());
        self::assertIsString($this->app->session->get('password_fingerprint'));
    }

    public function testRehashOnLoginKeepsSessionValid(): void
    {
        $user = $this->app->users()->findByEmail('ama@example.com');
        $this->app->users()->updatePassword((int) $user['id'], password_hash('a-long-password', PASSWORD_BCRYPT));

        self::assertTrue($this->app->auth()->attempt('ama@example.com', 'a-long-password', '1.2.3.4')['ok']);
        self::assertTrue($this->freshAuth()->check());
    }

    /** A new Auth reads the user from the session again, as on a new request. */
    private function freshAuth(): Auth
    {
        return new Auth($this->app->users(), $this->app->session, $this->app->throttle());
    }

    /** @return array<string, mixed> */
    private function sessionData(): array
    {
        return array_filter([
            'user_id' => $this->app->session->get('user_id'),
            'last_activity' => $this->app->session->get('last_activity'),
            'password_fingerprint' => $this->app->session->get('password_fingerprint'),
        ], fn ($v) => $v !== null);
    }

    /** @param array<string, mixed> $data */
    private function loadSession(array $data): void
    {
        $this->app->session->invalidate();
        foreach ($data as $key => $value) {
            $this->app->session->set($key, $value);
        }
    }
}
