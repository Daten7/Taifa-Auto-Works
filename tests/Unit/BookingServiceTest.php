<?php

declare(strict_types=1);

namespace CareKar\Tests\Unit;

use CareKar\Tests\TestCase;
use DateTimeImmutable;

final class BookingServiceTest extends TestCase
{
    public function testWeekdaySlotsFollowOpeningHours(): void
    {
        $slots = $this->app->booking()->slotTimes(new DateTimeImmutable('2026-06-11')); // Thursday 09:00–17:00

        self::assertSame('09:00', $slots[0]);
        self::assertSame('15:00', end($slots)); // last slot 2h before closing
        self::assertCount(7, $slots);
    }

    public function testSaturdayHasShorterHoursAndSundayIsClosed(): void
    {
        $service = $this->app->booking();

        self::assertSame(['09:00', '10:00', '11:00'], $service->slotTimes(new DateTimeImmutable('2026-06-13'))); // Saturday 09:00–13:00
        self::assertSame([], $service->slotTimes(new DateTimeImmutable('2026-06-14')));
    }

    public function testPublicHolidaysAreClosed(): void
    {
        self::assertTrue($this->app->booking()->isClosed(new DateTimeImmutable('2026-07-01'))); // Republic Day
        $availability = $this->app->booking()->availability('2026-07-01');
        self::assertTrue($availability['closed']);
        self::assertStringContainsString('Republic Day', (string) $availability['reason']);
        self::assertStringContainsString('Sundays', (string) $this->app->booking()->dateProblem(new DateTimeImmutable('2026-06-14')));
    }

    public function testBookingNeedsTheTermsAndPrivacyNoticeAccepted(): void
    {
        $result = $this->app->booking()->validate($this->bookingInput(['accept_terms' => '']));
        self::assertArrayHasKey('accept_terms', $result['errors']);

        $ok = $this->app->booking()->validate($this->bookingInput());
        self::assertSame('2026-06-10 10:00:00', $ok['data']['terms_accepted_at']);
        $stored = $this->app->booking()->create($ok['data']);
        self::assertSame('2026-06-10 10:00:00', $stored['terms_accepted_at']);
    }

    public function testUpcomingClosuresListsHolidaysOnOpeningDaysInTheBookingWindow(): void
    {
        $this->app->calendarOverrides()->set('2026-06-20', false, 'Staff training', null); // a Saturday
        $closures = $this->app->booking()->upcomingClosures(); // window: 11 Jun – 10 Jul 2026

        self::assertSame([['date' => '2026-06-20', 'name' => 'Staff training'], ['date' => '2026-07-01', 'name' => 'Republic Day']], $closures);
    }

    public function testValidBookingIsNormalisedAndStored(): void
    {
        $result = $this->app->booking()->validate($this->bookingInput());
        self::assertSame([], $result['errors']);
        self::assertSame('kofi@example.com', $result['data']['email']);
        self::assertSame('GR 1234-18', $result['data']['plate']);

        $booking = $this->app->booking()->create($result['data']);
        self::assertMatchesRegularExpression('/^TA-[A-HJ-NP-Z2-9]{6}$/', $booking['reference']);
        self::assertSame('pending', $booking['status']);
    }

    public function testPastTodayAndFarFutureDatesAreRejected(): void
    {
        $service = $this->app->booking();

        self::assertArrayHasKey('booking_date', $service->validate($this->bookingInput(['booking_date' => '2026-06-09']))['errors']);
        self::assertArrayHasKey('booking_date', $service->validate($this->bookingInput(['booking_date' => '2026-06-10']))['errors']);
        self::assertArrayHasKey('booking_date', $service->validate($this->bookingInput(['booking_date' => '2026-08-30']))['errors']);
    }

    public function testTimeOutsideOpeningHoursIsRejected(): void
    {
        $errors = $this->app->booking()->validate($this->bookingInput(['booking_date' => '2026-06-13', 'booking_time' => '15:00']))['errors'];

        self::assertArrayHasKey('booking_time', $errors);
    }

    public function testFullSlotIsRejectedAndCancelledBookingsFreeIt(): void
    {
        $service = $this->app->booking();
        $first = $service->create($service->validate($this->bookingInput())['data']);
        $service->create($service->validate($this->bookingInput())['data']); // capacity is 2 in tests

        self::assertArrayHasKey('booking_time', $service->validate($this->bookingInput())['errors']);
        self::assertFalse($service->availability('2026-06-11')['slots'][0]['available']); // 09:00

        $this->app->bookings()->update((int) $first['id'], ['status' => 'cancelled']);
        self::assertSame([], $service->validate($this->bookingInput())['errors']);
    }

    public function testUnknownServiceIsRejected(): void
    {
        self::assertArrayHasKey('service', $this->app->booking()->validate($this->bookingInput(['service' => 'teleport']))['errors']);
    }

    public function testSavedVehicleOnlyUsedWhenOwnedByUser(): void
    {
        $owner = $this->app->users()->create('Owner', 'owner@example.com', null, 'x');
        $other = $this->app->users()->create('Other', 'other@example.com', null, 'x');
        $vehicleId = $this->app->vehicles()->create($owner, ['make' => 'Kia', 'model' => 'Rio', 'plate' => 'gw 1-20', 'mileage' => '1000']);
        $input = $this->bookingInput(['vehicle_id' => (string) $vehicleId, 'vehicle_make' => '', 'vehicle_model' => '', 'plate' => '']);

        $mine = $this->app->booking()->validate($input, $owner);
        self::assertSame([], $mine['errors']);
        self::assertSame('Kia', $mine['data']['vehicle_make']);
        self::assertSame($vehicleId, $mine['data']['vehicle_id']);

        $notMine = $this->app->booking()->validate($input, $other);
        self::assertArrayHasKey('vehicle_make', $notMine['errors']);
        self::assertNull($notMine['data']['vehicle_id']);
    }

    public function testCustomerCancellationWindow(): void
    {
        $service = $this->app->booking();

        self::assertTrue($service->canCustomerCancel(['status' => 'confirmed', 'booking_date' => '2026-06-11']));
        self::assertFalse($service->canCustomerCancel(['status' => 'confirmed', 'booking_date' => '2026-06-10']));
        self::assertFalse($service->canCustomerCancel(['status' => 'in_progress', 'booking_date' => '2026-06-12']));
    }
}
