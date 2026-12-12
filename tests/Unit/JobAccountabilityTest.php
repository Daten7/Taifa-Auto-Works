<?php

declare(strict_types=1);

namespace CareKar\Tests\Unit;

use CareKar\Http\Request;
use CareKar\Tests\TestCase;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

/** Service/problem matching, who may do what to a booking, cancellations, late jobs and concerns. */
final class JobAccountabilityTest extends TestCase
{
    /** @return array<string, mixed> a booking for 2026-06-10 (today in the tests), 09:00 */
    private function bookingToday(array $fields = [], ?int $userId = null): array
    {
        $service = $this->app->booking();
        $data = $service->validate($this->bookingInput(), $userId)['data'];
        $booking = $service->create(['booking_date' => '2026-06-10'] + $data);
        $this->app->bookings()->update((int) $booking['id'], $fields);

        return $this->reload($booking);
    }

    /** @param array<string, mixed> $booking @return array<string, mixed> */
    private function reload(array $booking): array
    {
        return $this->app->bookings()->find((int) $booking['id']) ?? [];
    }

    private function at(string $datetime): void
    {
        $GLOBALS['carekar_now'] = new DateTimeImmutable($datetime);
    }

    private function technician(string $email = 'tech@example.com'): int
    {
        return $this->app->users()->create('Yaw Tech', $email, null, 'x', 'staff');
    }

    /** Sign in as $userId and POST to $path through the real router, CSRF check and controllers. */
    private function postAs(int $userId, string $path, array $form): void
    {
        $this->app->auth()->login($this->app->users()->find($userId) ?? []);
        $form['_token'] = $this->app->csrfToken();
        $this->app->handle(new Request('POST', $path, [], $form, []));
    }

    #[DataProvider('problems')]
    public function testProblemMustFitTheChosenService(string $service, string $problem, ?string $expected): void
    {
        self::assertSame($expected, $this->app->serviceMatcher()->mismatch($service, $problem)['slug'] ?? null);
    }

    /** @return array<string, array{0: string, 1: string, 2: ?string}> */
    public static function problems(): array
    {
        return [
            'engine fault on a full service' => ['full-service', 'My engine has been making too much noise', 'engine'],
            'brakes on an oil change' => ['oil-change', 'Squealing from the front when braking.', 'brakes'],
            'A/C on tyres' => ['tyres', 'A/C blows warm air after 10 minutes.', 'air-conditioning'],
            'flat battery on brakes' => ['brakes', 'Car won’t start, battery is dead', 'electrical'],
            'matching' => ['brakes', 'Rear brakes grinding a little.', null],
            'matching plus something else' => ['brakes', 'Brakes squeal and the engine is loud', null],
            'shared symptom' => ['suspension', 'Pulls to the left.', null],
            'routine service mentioning brakes' => ['full-service', 'Routine service, please check the brakes', null],
            'not sure: diagnostics accepts anything' => ['diagnostics', 'The engine shakes, no idea why', null],
            'unrecognised text' => ['tyres', 'Me pa wo kyɛw frɛ me', null],
            'ac inside another word' => ['brakes', 'I was in an accident', null],
        ];
    }

    public function testMismatchStopsTheBooking(): void
    {
        $errors = $this->app->booking()->validate($this->bookingInput(['service' => 'oil-change', 'notes' => 'The brakes squeal']))['errors'];

        self::assertStringContainsString('Brake Repair', $errors['notes']);
        self::assertStringContainsString('Computer Diagnostics', $errors['notes']);
    }

    public function testEveryServiceAcceptsItsOwnName(): void
    {
        foreach ($this->app->booking()->services() as $slug => $service) {
            self::assertNull($this->app->serviceMatcher()->mismatch($slug, $service['name']), $slug);
        }
    }

    public function testOnlyTheAssignedTechnicianWorksOnAJob(): void
    {
        $service = $this->app->booking();
        $mine = ['technician_id' => 5];

        self::assertTrue($service->canWorkOn($mine, ['id' => 5, 'role' => 'staff']));
        self::assertFalse($service->canWorkOn($mine, ['id' => 6, 'role' => 'staff']));
        self::assertTrue($service->canWorkOn(['technician_id' => null], ['id' => 6, 'role' => 'staff']));
        self::assertFalse($service->canWorkOn(['technician_id' => null], ['id' => 1, 'role' => 'admin']));
        self::assertTrue($service->canWorkOn(['technician_id' => 1], ['id' => 1, 'role' => 'admin'])); // assigned to them
        self::assertFalse($service->canWorkOn($mine, ['id' => 1, 'role' => 'admin']));
        self::assertFalse($service->canWorkOn($mine, ['id' => 5, 'role' => 'customer']));
        foreach (['pending', 'confirmed', 'cancelled'] as $status) {
            self::assertNotContains('in_progress', $service->adminStatuses($status));
            self::assertNotContains('completed', $service->adminStatuses($status));
        }
    }

    public function testUsualTimeIsCountedInOpeningHours(): void
    {
        $service = $this->app->booking();
        $due = static fn (string $slug, string $from): ?string => $service->dueAt(
            ['service' => $slug, 'started_at' => $from, 'booking_date' => '2026-01-01', 'booking_time' => '09:00']
        )?->format('Y-m-d H:i');

        self::assertSame('2026-06-10 12:00', $due('brakes', '2026-06-10 09:00:00')); // 3 hours
        self::assertSame('2026-06-11 11:00', $due('brakes', '2026-06-10 16:00:00')); // 1 h today, 2 h tomorrow
        self::assertSame('2026-06-15 11:00', $due('brakes', '2026-06-13 12:00:00')); // Saturday → Monday
        self::assertNull($due('engine', '2026-06-10 09:00:00')); // quoted after inspection
    }

    public function testJobIsLateAfterItsUsualTimeUntilAReasonIsGiven(): void
    {
        $service = $this->app->booking();
        $booking = $this->bookingToday(['status' => 'confirmed']); // brakes at 09:00, up to 3 hours
        self::assertFalse($service->isLate($booking));

        $this->at('2026-06-10 12:01:00');
        self::assertTrue($service->needsDelayReason($booking));
        self::assertCount(1, $service->unexplainedDelays());

        $this->app->bookings()->update((int) $booking['id'], ['delay_reason' => 'Waiting for brake pads.']);
        $booking = $this->reload($booking);
        self::assertFalse($service->needsDelayReason($booking));
        self::assertTrue($service->wasDelayed($booking));
        self::assertFalse($service->isLate(['status' => 'cancelled'] + $booking));
    }

    public function testStatusChangesStampStartAndCloseTimes(): void
    {
        $booking = $this->bookingToday(['status' => 'in_progress']);
        self::assertSame('2026-06-10 10:00:00', $booking['started_at']);

        $this->at('2026-06-10 12:30:00');
        $this->app->bookings()->update((int) $booking['id'], ['status' => 'completed']);
        $booking = $this->reload($booking);
        self::assertSame('2026-06-10 12:30:00', $booking['closed_at']);
        self::assertFalse($this->app->booking()->isLate($booking)); // 2.5 of 3 hours

        $this->at('2026-06-20 12:00:00'); // time passing doesn't make a finished job late
        self::assertFalse($this->app->booking()->isLate($booking));
    }

    public function testClosedBookingsLeaveTheDefaultListButStaySearchable(): void
    {
        $open = $this->bookingToday();
        $closed = $this->bookingToday(['status' => 'cancelled']);
        $this->at('2026-06-12 10:00:00');
        $bookings = $this->app->bookings();

        self::assertSame([$open['reference']], array_column($bookings->search(['hide_closed_before' => '2026-06-11 10:00:00'])['rows'], 'reference'));
        self::assertSame(2, $bookings->search(['hide_closed_before' => '2026-06-10 09:00:00'])['total']); // closed recently
        self::assertSame(1, $bookings->search(['q' => $closed['reference']])['total']);
    }

    public function testAdminCancelsWithAReasonAndCannotMoveOrCompleteABooking(): void
    {
        $admin = $this->app->users()->create('Boss', 'boss@example.com', null, 'x', 'admin');
        $booking = $this->bookingToday();
        $url = "/admin/bookings/{$booking['id']}";

        $this->postAs($admin, $url, ['status' => 'completed', 'technician_id' => '']);
        self::assertSame('pending', $this->reload($booking)['status']);
        $this->postAs($admin, $url, ['status' => 'cancelled', 'cancellation_reason' => '']);
        self::assertSame('pending', $this->reload($booking)['status']);

        $this->postAs($admin, $url, ['status' => 'confirmed', 'technician_id' => '', 'booking_date' => '2026-07-07', 'booking_time' => '15:00']);
        self::assertSame(['confirmed', '2026-06-10', '09:00'], [$this->reload($booking)['status'], $this->reload($booking)['booking_date'], $this->reload($booking)['booking_time']]);

        $this->postAs($admin, $url, ['status' => 'cancelled', 'cancellation_reason' => 'The lift is broken today.']);
        self::assertSame(['cancelled', 'The lift is broken today.'], [$this->reload($booking)['status'], $this->reload($booking)['cancellation_reason']]);
    }

    public function testAdminFinishesAJobAssignedToThem(): void
    {
        $admin = $this->app->users()->create('Boss', 'boss@example.com', null, 'x', 'admin');
        $other = $this->app->users()->create('Second Boss', 'boss2@example.com', null, 'x', 'admin');
        $booking = $this->bookingToday(['status' => 'in_progress', 'technician_id' => $admin]);

        $this->postAs($other, "/staff/jobs/{$booking['id']}", ['action' => 'complete']);
        self::assertSame('in_progress', $this->reload($booking)['status']);
        $this->postAs($admin, "/staff/jobs/{$booking['id']}", ['action' => 'complete']);
        self::assertSame('completed', $this->reload($booking)['status']);
    }

    public function testTechnicianMustExplainALateJobBeforeCompletingIt(): void
    {
        $tech = $this->technician();
        $other = $this->technician('other@example.com');
        $booking = $this->bookingToday(['status' => 'confirmed', 'technician_id' => $tech]);
        $url = "/staff/jobs/{$booking['id']}";

        $this->postAs($other, $url, ['action' => 'start']);
        self::assertSame('confirmed', $this->reload($booking)['status']);
        $this->postAs($tech, $url, ['action' => 'complete']); // not started yet
        self::assertSame('confirmed', $this->reload($booking)['status']);
        $this->postAs($tech, $url, ['action' => 'start']);
        self::assertSame('in_progress', $this->reload($booking)['status']);

        $this->at('2026-06-10 15:00:00'); // started at 10:00, so due by 13:00
        $this->postAs($tech, $url, ['action' => 'complete']);
        self::assertSame('in_progress', $this->reload($booking)['status']);
        $this->postAs($tech, $url, ['action' => 'complete', 'delay_reason' => 'The new discs arrived late.']);
        $done = $this->reload($booking);
        self::assertSame(['completed', 'The new discs arrived late.', $tech], [$done['status'], $done['delay_reason'], (int) $done['delay_reason_by']]);
    }

    public function testAdminExplainsOnlyUnassignedLateJobs(): void
    {
        $admin = $this->app->users()->create('Boss', 'boss@example.com', null, 'x', 'admin');
        $assigned = $this->bookingToday(['status' => 'confirmed', 'technician_id' => $this->technician()]);
        $unassigned = $this->bookingToday(['status' => 'confirmed']);
        $this->at('2026-06-10 16:00:00');

        foreach ([$assigned, $unassigned] as $b) {
            $this->postAs($admin, "/admin/bookings/{$b['id']}/delay", ['delay_reason' => 'Two technicians are ill today.']);
        }
        self::assertNull($this->reload($assigned)['delay_reason']);
        self::assertSame('Two technicians are ill today.', $this->reload($unassigned)['delay_reason']);
    }

    public function testCustomerQuestionsADelayAndDisputesTheAnswer(): void
    {
        $admin = $this->app->users()->create('Boss', 'boss@example.com', null, 'x', 'admin');
        $customer = $this->app->users()->create('Kofi Test', 'kofi@example.com', null, 'x');
        $stranger = $this->app->users()->create('Other', 'other@example.com', null, 'x');
        $booking = $this->bookingToday(['status' => 'confirmed'], $customer);
        $url = "/account/bookings/{$booking['id']}/concern";
        $concern = fn (): ?array => $this->app->concerns()->forBooking((int) $booking['id']);

        $this->postAs($customer, $url, ['concern' => 'Why is my car not ready?']); // not late yet
        self::assertNull($concern());

        $this->at('2026-06-10 16:00:00');
        $this->postAs($stranger, $url, ['concern' => 'Why is my car not ready?']);
        self::assertNull($concern());
        $this->postAs($customer, $url, ['concern' => 'Why is my car not ready?']);
        self::assertSame('open', $concern()['status']);
        self::assertCount(1, $this->app->concerns()->needingAttention());

        $this->postAs($admin, "/admin/bookings/{$booking['id']}/concern", ['response' => 'We are waiting for parts.']);
        self::assertSame('answered', $concern()['status']);
        $this->postAs($customer, "{$url}/outcome", ['outcome' => 'disputed']);
        self::assertSame('disputed', $concern()['status']);

        $export = $this->app->privacy()->export('kofi@example.com')['bookings'][0];
        self::assertSame('We are waiting for parts.', $export['delay_question']['response']);
        $this->app->privacy()->erase('kofi@example.com');
        self::assertNull($concern());
    }

    public function testAdminMayOnlyEraseAccountsInactiveForYears(): void
    {
        $admin = $this->app->users()->create('Boss', 'boss@example.com', null, 'x', 'admin');
        $customer = $this->app->users()->create('Kofi Test', 'kofi@example.com', null, 'x');
        $this->bookingToday([], $customer);
        $years = (int) $this->app->config->get('site.admin.erase_after_inactive_years');
        self::assertLessThan($this->app->config->get('site.retention.inactive_accounts_years'), $years);

        self::assertSame('2028-06-10', $this->app->privacy()->adminEraseAllowedFrom('kofi@example.com')?->format('Y-m-d'));
        self::assertNull($this->app->privacy()->adminEraseAllowedFrom('guest@example.com')); // no account

        $erase = fn () => $this->postAs($admin, '/admin/privacy/erase', ['email' => 'kofi@example.com', 'confirm' => '1']);
        $erase();
        self::assertNotNull($this->app->users()->find($customer));
        $this->at('2028-06-11 10:00:00');
        $erase();
        self::assertNull($this->app->users()->find($customer));
    }
}
