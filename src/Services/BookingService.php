<?php

declare(strict_types=1);

namespace CareKar\Services;

use CareKar\Repositories\BookingRepository;
use CareKar\Repositories\VehicleRepository;
use CareKar\Support\Validator;
use DateTimeImmutable;

/**
 * Booking rules: opening hours, public holidays and closures (HolidayCalendar), slot capacity,
 * lead time and validation.
 */
final class BookingService
{
    private const REF_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I

    /**
     * @param array<string, mixed> $site       config/site.php
     * @param int                  $capacity   cars per time slot
     * @param int                  $daysAhead  how far ahead customers may book
     */
    public function __construct(
        private BookingRepository $bookings,
        private VehicleRepository $vehicles,
        private array $site,
        private int $capacity,
        private int $daysAhead,
        private HolidayCalendar $calendar,
        private ServiceMatcher $matcher,
    ) {
    }

    public function calendar(): HolidayCalendar
    {
        return $this->calendar;
    }

    /** @return array<string, array<string, mixed>> slug => service */
    public function services(): array
    {
        $out = [];
        foreach ($this->site['services'] as $service) {
            $out[$service['slug']] = $service;
        }

        return $out;
    }

    public function serviceName(string $slug): string
    {
        return $this->services()[$slug]['name'] ?? ucfirst(str_replace('-', ' ', $slug));
    }

    public function earliestDate(): DateTimeImmutable
    {
        return now()->modify('+1 day')->setTime(0, 0);
    }

    public function latestDate(): DateTimeImmutable
    {
        return now()->modify("+{$this->daysAhead} days")->setTime(0, 0);
    }

    public function isClosed(DateTimeImmutable $date): bool
    {
        return $this->closedReason($date) !== null;
    }

    /** Why the workshop is closed on this date ("Christmas Day", "Sundays"), or null if open. */
    public function closedReason(DateTimeImmutable $date): ?string
    {
        if (($this->site['hours'][(int) $date->format('N')] ?? null) === null) {
            return $date->format('l') . 's'; // regular weekly closing day, e.g. "Sundays"
        }

        return $this->calendar->closedReason($date);
    }

    /**
     * Holidays and closures within the booking window that fall on normal opening days, for
     * the booking page ("We're closed on…").
     *
     * @return list<array{date: string, name: string}>
     */
    public function upcomingClosures(): array
    {
        $out = [];
        foreach ($this->calendar->between($this->earliestDate(), $this->latestDate()) as $item) {
            $day = new DateTimeImmutable($item['date']);
            if ($item['closed'] && ($this->site['hours'][(int) $day->format('N')] ?? null) !== null) {
                $out[] = ['date' => $item['date'], 'name' => $item['name']];
            }
        }

        return $out;
    }

    /** @return list<string> slot start times ("HH:MM") for the given date; empty when closed */
    public function slotTimes(DateTimeImmutable $date): array
    {
        if ($this->isClosed($date)) {
            return [];
        }
        [$open, $close] = $this->site['hours'][(int) $date->format('N')];
        $step = (int) ($this->site['slot_minutes'] ?? 60);
        $lastStart = $this->minutes($close) - (int) ($this->site['last_slot_before_close'] ?? 60);

        $times = [];
        for ($m = $this->minutes($open); $m <= $lastStart; $m += $step) {
            $times[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        }

        return $times;
    }

    /** @return list<string> every time that can appear on any open day (used for the no-JS select) */
    public function allSlotTimes(): array
    {
        $times = [];
        foreach ($this->site['hours'] as $hours) {
            if ($hours === null) {
                continue;
            }
            $step = (int) ($this->site['slot_minutes'] ?? 60);
            $lastStart = $this->minutes($hours[1]) - (int) ($this->site['last_slot_before_close'] ?? 60);
            for ($m = $this->minutes($hours[0]); $m <= $lastStart; $m += $step) {
                $times[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
            }
        }
        $times = array_values(array_unique($times));
        sort($times);

        return $times;
    }

    /**
     * Availability for a date, for the booking form.
     *
     * @return array{date: string, closed: bool, reason: ?string, slots: list<array{time: string, remaining: int, available: bool}>}
     */
    public function availability(string $date): array
    {
        if (!Validator::isDate($date)) {
            return ['date' => $date, 'closed' => true, 'reason' => 'Invalid date.', 'slots' => []];
        }
        $day = new DateTimeImmutable($date);
        $reason = $this->dateProblem($day);
        if ($reason !== null) {
            return ['date' => $date, 'closed' => true, 'reason' => $reason, 'slots' => []];
        }

        $counts = $this->bookings->slotCounts($date);
        $slots = [];
        foreach ($this->slotTimes($day) as $time) {
            $remaining = max(0, $this->capacity - ($counts[$time] ?? 0));
            $slots[] = ['time' => $time, 'remaining' => $remaining, 'available' => $remaining > 0];
        }

        return ['date' => $date, 'closed' => false, 'reason' => null, 'slots' => $slots];
    }

    /** Why a date cannot be booked, or null if it can. */
    public function dateProblem(DateTimeImmutable $day): ?string
    {
        if ($day < $this->earliestDate()) {
            return 'Please choose a date from tomorrow onwards.';
        }
        if ($day > $this->latestDate()) {
            return "Bookings open up to {$this->daysAhead} days ahead.";
        }
        $reason = $this->closedReason($day);
        if ($reason !== null) {
            return ($this->site['hours'][(int) $day->format('N')] ?? null) === null
                ? "We're closed on {$reason}. Please pick another date."
                : "We're closed on " . $day->format('D j M') . " ({$reason}). Please pick another date.";
        }

        return null;
    }

    /**
     * Validate booking input. When $userId is given and a saved vehicle is chosen, the vehicle
     * fields are taken from that (owned) vehicle.
     *
     * @param array<string, string> $input
     * @return array{errors: array<string, string>, data: array<string, mixed>}
     */
    public function validate(array $input, ?int $userId = null): array
    {
        $vehicle = null;
        if ($userId !== null && ($input['vehicle_id'] ?? '') !== '') {
            $vehicle = $this->vehicles->findForUser((int) $input['vehicle_id'], $userId);
            if ($vehicle !== null) {
                $input['vehicle_make'] = (string) $vehicle['make'];
                $input['vehicle_model'] = (string) $vehicle['model'];
                $input['vehicle_year'] = (string) ($vehicle['year'] ?? '');
                $input['plate'] = (string) $vehicle['plate'];
                if (($input['mileage'] ?? '') === '' && $vehicle['mileage'] !== null) {
                    $input['mileage'] = (string) $vehicle['mileage'];
                }
            }
        }

        $maxYear = (int) now()->format('Y') + 1;
        $validator = Validator::make($input, [
            'name' => 'required|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'required|phone',
            'vehicle_make' => 'required|max:60',
            'vehicle_model' => 'required|max:60',
            'vehicle_year' => "between:1960,{$maxYear}",
            'plate' => 'required|plate',
            'mileage' => 'between:0,2000000',
            'service' => 'required|in:' . implode(',', array_keys($this->services())),
            'booking_date' => 'required|date',
            'booking_time' => 'required|time',
            'notes' => 'max:1000',
        ], [
            'vehicle_make' => 'Make', 'vehicle_model' => 'Model', 'vehicle_year' => 'Year',
            'plate' => 'Number plate', 'booking_date' => 'Date', 'booking_time' => 'Time', 'service' => 'service',
        ]);

        // The problem described and the service chosen must agree (see the booking terms).
        if (!isset($validator->errors()['service']) && trim($input['notes'] ?? '') !== '') {
            $mismatch = $this->matcher->mismatch($input['service'] ?? '', $input['notes']);
            if ($mismatch !== null) {
                $validator->addError('notes', $mismatch['message']);
            }
        }

        // The booking notice (Act 843 s.23, s.27(2)) and terms must be accepted, and the person
        // confirms they are an adult or have a parent's or guardian's permission (s.37).
        if (($input['accept_terms'] ?? '') !== '1') {
            $validator->addError('accept_terms', 'Please confirm you have read the privacy notice and agree to the booking terms.');
        }

        $date = $input['booking_date'] ?? '';
        $time = $input['booking_time'] ?? '';
        if (!isset($validator->errors()['booking_date']) && Validator::isDate($date)) {
            $day = new DateTimeImmutable($date);
            $problem = $this->dateProblem($day);
            if ($problem !== null) {
                $validator->addError('booking_date', $problem);
            } elseif (!isset($validator->errors()['booking_time'])) {
                if (!in_array($time, $this->slotTimes($day), true)) {
                    $validator->addError('booking_time', 'That time is outside our opening hours for the chosen day.');
                } elseif (($this->bookings->slotCounts($date)[$time] ?? 0) >= $this->capacity) {
                    $validator->addError('booking_time', 'That slot has just been filled. Please choose another time.');
                }
            }
        }

        $data = [
            'user_id' => $userId,
            'vehicle_id' => $vehicle['id'] ?? null,
            'name' => $input['name'] ?? '',
            'email' => strtolower($input['email'] ?? ''),
            'phone' => $input['phone'] ?? '',
            'vehicle_make' => $input['vehicle_make'] ?? '',
            'vehicle_model' => $input['vehicle_model'] ?? '',
            'vehicle_year' => ($input['vehicle_year'] ?? '') === '' ? null : (int) $input['vehicle_year'],
            'plate' => strtoupper($input['plate'] ?? ''),
            'mileage' => ($input['mileage'] ?? '') === '' ? null : (int) $input['mileage'],
            'service' => $input['service'] ?? '',
            'booking_date' => $date,
            'booking_time' => $time,
            'notes' => ($input['notes'] ?? '') === '' ? null : $input['notes'],
            'status' => 'pending',
            'terms_accepted_at' => now_string(),
        ];

        return ['errors' => $validator->errors(), 'data' => $data];
    }

    /** @param array<string, mixed> $data validated data from validate() @return array<string, mixed> the stored booking */
    public function create(array $data): array
    {
        $data['reference'] = $this->newReference();
        $id = $this->bookings->create($data);

        return $this->bookings->find($id) ?? $data;
    }

    public function newReference(): string
    {
        do {
            $ref = 'TA-';
            for ($i = 0; $i < 6; $i++) {
                $ref .= self::REF_ALPHABET[random_int(0, strlen(self::REF_ALPHABET) - 1)];
            }
        } while ($this->bookings->referenceExists($ref));

        return $ref;
    }

    /** Customers may cancel their own pending/confirmed bookings up to the day before. @param array<string, mixed> $booking */
    public function canCustomerCancel(array $booking): bool
    {
        return in_array($booking['status'], ['pending', 'confirmed'], true)
            && (string) $booking['booking_date'] > now()->format('Y-m-d');
    }

    // ------------------------------------------------------------ who may change what

    /**
     * Statuses an admin may set from the current one. Starting and finishing a job belong to the
     * technician (canWorkOn), so "in the workshop" and "completed" are never offered.
     *
     * @return list<string>
     */
    public function adminStatuses(string $current): array
    {
        return match ($current) {
            'pending', 'confirmed' => ['pending', 'confirmed', 'cancelled'],
            'in_progress' => ['in_progress', 'cancelled'],
            'cancelled' => ['cancelled', 'confirmed'],
            default => [$current],
        };
    }

    /** Why a cancelled booking can't be reinstated in its original slot, or null if it can. @param array<string, mixed> $booking */
    public function reinstateProblem(array $booking): ?string
    {
        $day = new DateTimeImmutable((string) $booking['booking_date']);
        if ($day < now()->setTime(0, 0)) {
            return 'This booking’s date has passed. Ask the customer to book a new time.';
        }
        if ($this->isClosed($day)) {
            return 'The workshop is closed on this booking’s date. Ask the customer to book a new time.';
        }
        if (($this->bookings->slotCounts((string) $booking['booking_date'])[$booking['booking_time']] ?? 0) >= $this->capacity) {
            return 'This booking’s slot has since been filled. Ask the customer to book a new time.';
        }

        return null;
    }

    /**
     * Only the person assigned to a job starts and finishes it, whatever their role: an admin
     * who was assigned one can work on that job too. Any technician may pick up an unassigned
     * job; an admin assigns it instead.
     *
     * @param array<string, mixed> $booking
     * @param array<string, mixed> $user
     */
    public function canWorkOn(array $booking, array $user): bool
    {
        return $booking['technician_id'] === null
            ? ($user['role'] ?? '') === 'staff'
            : (int) $booking['technician_id'] === (int) $user['id'] && in_array($user['role'] ?? '', ['staff', 'admin'], true);
    }

    // ------------------------------------------------------------ late jobs

    /**
     * When the job should be finished: the usual time for the service, counted in opening hours
     * from when work started (or from the booked slot if it hasn't). Null = no usual time.
     *
     * @param array<string, mixed> $booking
     */
    public function dueAt(array $booking): ?DateTimeImmutable
    {
        $minutes = $this->services()[$booking['service']]['max_minutes'] ?? null;
        if ($minutes === null) {
            return null;
        }
        $from = new DateTimeImmutable((string) ($booking['started_at'] ?? "{$booking['booking_date']} {$booking['booking_time']}"));

        return $this->addOpeningMinutes($from, (int) $minutes);
    }

    /** Has the job gone over (or did it finish over) its usual time? @param array<string, mixed> $booking */
    public function isLate(array $booking): bool
    {
        if ($booking['status'] === 'cancelled') {
            return false;
        }
        if ($booking['status'] === 'completed') {
            // Without both times (jobs from before they were recorded) lateness can't be judged.
            if (empty($booking['started_at']) || empty($booking['closed_at'])) {
                return false;
            }
            $end = new DateTimeImmutable((string) $booking['closed_at']);
        } else {
            $end = now();
        }
        $due = $this->dueAt($booking);

        return $due !== null && $end > $due;
    }

    /** A late job, or one whose delay was explained earlier: the customer may question it. @param array<string, mixed> $booking */
    public function wasDelayed(array $booking): bool
    {
        return $booking['status'] !== 'cancelled' && (!empty($booking['delay_reason']) || $this->isLate($booking));
    }

    /** Late, with nobody having said why. @param array<string, mixed> $booking */
    public function needsDelayReason(array $booking): bool
    {
        return $booking['status'] !== 'completed' && empty($booking['delay_reason']) && $this->isLate($booking);
    }

    /** @return list<array<string, mixed>> late jobs still waiting for a reason */
    public function unexplainedDelays(): array
    {
        return array_values(array_filter($this->bookings->unfinishedUpTo(now()->format('Y-m-d')), $this->needsDelayReason(...)));
    }

    /** $from plus $minutes of opening time, skipping nights, Sundays, holidays and closures. */
    private function addOpeningMinutes(DateTimeImmutable $from, int $minutes): DateTimeImmutable
    {
        $day = $from->setTime(0, 0);
        for ($i = 0; $i < 60; $i++, $day = $day->modify('+1 day')) {
            if ($this->isClosed($day)) {
                continue;
            }
            [$open, $close] = $this->site['hours'][(int) $day->format('N')];
            $start = max($from, $day->modify($open));
            $available = intdiv($day->modify($close)->getTimestamp() - $start->getTimestamp(), 60);
            if ($available >= $minutes) {
                return $start->modify("+{$minutes} minutes");
            }
            $minutes -= max(0, $available);
        }

        return $day;
    }

    private function minutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));

        return $h * 60 + $m;
    }
}
