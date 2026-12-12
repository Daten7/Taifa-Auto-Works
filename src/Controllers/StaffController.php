<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Repositories\BookingRepository;
use CareKar\Repositories\TimeEntryRepository;
use CareKar\Support\Validator;

/** Technician portal: clock in/out and work through today's jobs. */
final class StaffController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $userId = $this->userId();
        $today = now()->format('Y-m-d');
        $weekStart = now()->modify('monday this week')->format('Y-m-d');

        $todayMinutes = 0;
        $weekMinutes = 0;
        foreach ($this->app->timeEntries()->between($weekStart, $today, $userId) as $entry) {
            $minutes = TimeEntryRepository::minutes($entry);
            $weekMinutes += $minutes;
            if (str_starts_with((string) $entry['clock_in'], $today)) {
                $todayMinutes += $minutes;
            }
        }

        return $this->view('staff/dashboard', [
            'user' => $this->user(),
            'openEntry' => $this->app->timeEntries()->open($userId),
            'todayMinutes' => $todayMinutes,
            'weekMinutes' => $weekMinutes,
            'jobs' => [...$this->app->bookings()->carriedOver($today), ...$this->app->bookings()->forDate($today)],
            'tomorrow' => $this->app->bookings()->forDate(now()->modify('+1 day')->format('Y-m-d')),
            'booking' => $this->app->booking(),
        ]);
    }

    public function clock(Request $request): Response
    {
        $entries = $this->app->timeEntries();
        if ($entries->open($this->userId()) === null) {
            $entries->clockIn($this->userId());
            $this->flash('success', 'Clocked in at ' . now()->format('H:i') . '. Have a good shift!');
        } else {
            $entries->clockOut($this->userId());
            $this->flash('success', 'Clocked out at ' . now()->format('H:i') . '.');
        }

        return $this->redirect('/staff');
    }

    /**
     * Start, explain or complete a job. Only the person assigned to it can (a technician who starts
     * an unassigned job takes it; see BookingService::canWorkOn()). A job that has gone
     * over its usual time needs a reason before anything else can happen to it.
     */
    public function updateJob(Request $request): Response
    {
        $booking = $this->app->bookings()->find((int) $request->param('id'));
        if ($booking === null) {
            return $this->app->errorResponse(404);
        }
        $service = $this->app->booking();
        if (!$service->canWorkOn($booking, $this->user())) {
            $this->flash('error', $booking['technician_id'] === null
                ? 'Only a technician can start this job. Assign one from the booking page.'
                : "This job is assigned to {$booking['technician_name']}. You’re signed in as {$this->user()['name']}, so you can’t update it.");

            return $this->redirect('/staff');
        }

        $action = $request->input('action');
        $from = ['start' => ['pending', 'confirmed'], 'complete' => ['in_progress'], 'delay' => BookingRepository::ACTIVE][$action] ?? [];
        if (!in_array($booking['status'], $from, true)) {
            $this->flash('error', $action === 'complete' && in_array($booking['status'], ['pending', 'confirmed'], true)
                ? 'Start the job before you complete it.'
                : 'That job has already moved on. Refresh to see its latest status.');

            return $this->redirect('/staff');
        }

        $data = $request->only(['work_notes', 'delay_reason', 'mileage']);
        $reasonNeeded = $service->needsDelayReason($booking);
        $validator = Validator::make($data, [
            'work_notes' => 'max:2000',
            'delay_reason' => ($reasonNeeded ? 'required|min:10|' : '') . 'max:1000',
        ], ['delay_reason' => 'Reason for the delay']);
        if ($validator->fails()) {
            $errors = $validator->errors();
            // Job forms repeat on the page, so the message itself says what to fix; keep what was typed.
            return $this->backWithErrors($request, $errors + ['job' => (string) $booking['id']], "/staff#job-{$booking['id']}",
                "{$booking['reference']}: " . (isset($errors['delay_reason']) && $reasonNeeded
                    ? 'this job is over its usual time. Give the customer a reason (at least 10 characters).'
                    : reset($errors)));
        }

        if ($reasonNeeded) {
            $this->recordDelay($booking, $data['delay_reason']);
        }
        if ($action === 'delay') {
            $this->flash($reasonNeeded ? 'success' : 'error', $reasonNeeded ? 'Delay reason saved and sent to the customer.' : 'This job doesn’t need a delay reason.');

            return $this->redirect('/staff');
        }

        $fields = [
            'status' => $action === 'start' ? 'in_progress' : 'completed',
            'technician_id' => $this->userId(),
            'work_notes' => $data['work_notes'] !== '' ? $data['work_notes'] : $booking['work_notes'],
        ];
        $mileage = preg_replace('/\D/', '', $data['mileage']);
        if ($mileage !== '' && (int) $mileage <= 2_000_000) {
            $fields['mileage'] = (int) $mileage;
        }
        $this->app->bookings()->update((int) $booking['id'], $fields);
        if ($action === 'complete') {
            $this->afterCompletion(array_merge($booking, $fields));
        }
        $this->flash('success', $action === 'start'
            ? "Started job {$booking['reference']}."
            : "Job {$booking['reference']} marked complete. The customer has been notified.");

        return $this->redirect('/staff');
    }

    /** @param array<string, mixed> $booking */
    private function afterCompletion(array $booking): void
    {
        if ($booking['vehicle_id'] !== null) {
            $this->app->vehicles()->recordService((int) $booking['vehicle_id'], $booking['mileage'] !== null ? (int) $booking['mileage'] : null, (string) $booking['booking_date']);
        }
        $this->emailCustomer($booking, "Your car is ready: {$booking['reference']}", 'booking-status');
    }
}
