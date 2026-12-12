<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Repositories\BookingRepository;
use CareKar\Repositories\TimeEntryRepository;
use CareKar\Services\Auth;
use CareKar\Support\Validator;
use DateTimeImmutable;

/** Workshop admin: bookings, messages, customers, staff accounts, timesheets, exports. */
final class AdminController extends Controller
{
    private const PER_PAGE = 25;

    public function dashboard(Request $request): Response
    {
        $today = now()->format('Y-m-d');
        $monthStart = now()->modify('first day of this month')->format('Y-m-d');
        $bookings = $this->app->bookings();

        return $this->view('admin/dashboard', [
            'counts' => $bookings->countByStatus(),
            'todayCount' => $bookings->countForDate($today),
            'today' => $bookings->forDate($today),
            'upcoming' => $bookings->upcoming(now()->modify('+1 day')->format('Y-m-d'), now()->modify('+7 days')->format('Y-m-d'), 10),
            'unread' => $this->app->messages()->unreadCount(),
            'customers' => $this->app->users()->countByRole('customer'),
            'subscribers' => $this->app->messages()->subscriberCount(),
            'clockedIn' => $this->app->timeEntries()->clockedIn(),
            'popular' => $bookings->popularServices($monthStart, now()->modify('last day of this month')->format('Y-m-d')),
            'booking' => $this->app->booking(),
            'privacyCounts' => $this->app->privacyRequests()->counts(),
            'complianceIssues' => $this->app->compliance()->issueCount(),
            'lateJobs' => $this->app->booking()->unexplainedDelays(),
            'concerns' => $this->app->concerns()->needingAttention(),
        ]);
    }

    public function bookings(Request $request): Response
    {
        $filters = $this->filters($request);
        $page = max(1, (int) $request->query('page', '1'));
        // Without a search or filter, show current work only: closed bookings drop off after a while.
        $hidden = [];
        if (array_filter($filters) === []) {
            $days = (int) $this->app->config->get('site.admin.closed_bookings_visible_days', 1);
            $hidden = ['hide_closed_before' => now()->modify("-{$days} days")->format('Y-m-d H:i:s')];
        }
        $result = $this->app->bookings()->search($filters + $hidden, $page, self::PER_PAGE);

        return $this->view('admin/bookings', [
            'filters' => $filters,
            'rows' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'closedHidden' => $hidden !== [],
            'booking' => $this->app->booking(),
        ]);
    }

    public function booking(Request $request): Response
    {
        $booking = $this->app->bookings()->find((int) $request->param('id'));
        if ($booking === null) {
            return $this->app->errorResponse(404);
        }

        $service = $this->app->booking();
        $technicians = array_filter(
            $this->app->users()->staff(),
            static fn (array $u): bool => ($u['role'] === 'staff' && (int) $u['is_active']) || (int) $u['id'] === (int) $booking['technician_id'],
        );

        return $this->view('admin/booking', [
            'b' => $booking,
            'technicians' => $technicians,
            'statuses' => $service->adminStatuses((string) $booking['status']),
            'concern' => $this->app->concerns()->forBooking((int) $booking['id']),
            'booking' => $service,
        ]);
    }

    /**
     * Confirm or cancel a booking, assign a technician and edit the work notes. The date and time
     * are the customer's choice and can't be changed here. Starting and finishing the job belong
     * to the technician (StaffController).
     */
    public function updateBooking(Request $request): Response
    {
        $id = (int) $request->param('id');
        $booking = $this->app->bookings()->find($id);
        if ($booking === null) {
            return $this->app->errorResponse(404);
        }

        $service = $this->app->booking();
        $data = $request->only(['status', 'technician_id', 'work_notes', 'cancellation_reason', 'notify']);
        $cancelling = $data['status'] === 'cancelled';
        $validator = Validator::make($data, [
            'status' => 'required|in:' . implode(',', BookingRepository::STATUSES),
            'technician_id' => 'int',
            'work_notes' => 'max:2000',
            'cancellation_reason' => ($cancelling ? 'required|min:10|' : '') . 'max:1000',
        ], ['cancellation_reason' => 'Reason for cancellation']);
        if (!isset($validator->errors()['status']) && !in_array($data['status'], $service->adminStatuses((string) $booking['status']), true)) {
            $validator->addError('status', in_array($data['status'], ['in_progress', 'completed'], true)
                ? 'Only the assigned technician can start or complete a job, from the job board.'
                : 'This booking has moved on since you opened it. Check its current status.');
        }
        if ($booking['status'] === 'cancelled' && $data['status'] === 'confirmed' && ($problem = $service->reinstateProblem($booking)) !== null) {
            $validator->addError('status', $problem);
        }
        $technicianId = $data['technician_id'] === '' ? null : (int) $data['technician_id'];
        if ($technicianId !== null && $technicianId !== (int) $booking['technician_id']) {
            $technician = $this->app->users()->find($technicianId);
            if ($technician === null || $technician['role'] !== 'staff' || !(int) $technician['is_active']) {
                $validator->addError('technician_id', 'Choose a valid technician.');
            }
        } elseif ($technicianId === null && $booking['status'] === 'in_progress' && !$cancelling) {
            $validator->addError('technician_id', 'This job has been started. Assign another technician instead of removing this one.');
        }
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), "/admin/bookings/{$id}");
        }

        $fields = [
            'status' => $data['status'],
            'cancellation_reason' => $cancelling ? $data['cancellation_reason'] : null,
        ];
        if (!$cancelling) { // the form hides these while a booking is being cancelled
            $fields['work_notes'] = $data['work_notes'] === '' ? null : $data['work_notes'];
            if ($booking['status'] !== 'completed') {
                $fields['technician_id'] = $technicianId;
            }
        }
        $this->app->bookings()->update($id, $fields);
        $updated = $this->app->bookings()->find($id) ?? $booking;

        // A customer is always told that, and why, their booking was cancelled.
        $changed = $updated['status'] !== $booking['status'];
        $notified = $changed && $updated['status'] !== 'pending' && ($cancelling || $data['notify'] === '1')
            && $this->emailCustomer($updated, $this->statusSubject($updated), 'booking-status');

        $this->app->audit('booking.updated', (string) $updated['reference'], array_filter([
            'status' => $changed ? "{$booking['status']} → {$updated['status']}" : null,
            'notified' => $notified ?: null,
        ]));
        $this->flash('success', "Booking {$updated['reference']} saved." . ($notified ? ' Customer notified by email.' : ''));

        return $this->redirect("/admin/bookings/{$id}");
    }

    /** Explain a late job that nobody is assigned to. Assigned jobs: the technician does it. */
    public function explainDelay(Request $request): Response
    {
        $id = (int) $request->param('id');
        $booking = $this->app->bookings()->find($id);
        if ($booking === null) {
            return $this->app->errorResponse(404);
        }
        if ($booking['technician_id'] !== null || !$this->app->booking()->needsDelayReason($booking)) {
            $this->flash('error', $booking['technician_id'] !== null
                ? 'The assigned technician has to explain this delay, from the job board.'
                : 'This booking doesn’t need a delay reason.');

            return $this->redirect("/admin/bookings/{$id}");
        }
        $data = $request->only(['delay_reason']);
        $validator = Validator::make($data, ['delay_reason' => 'required|min:10|max:1000'], ['delay_reason' => 'Reason for the delay']);
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), "/admin/bookings/{$id}#delay");
        }
        $this->recordDelay($booking, $data['delay_reason']);
        $this->flash('success', 'Delay reason saved and sent to the customer.');

        return $this->redirect("/admin/bookings/{$id}");
    }

    /** Answer a customer's question about a delay. */
    public function answerConcern(Request $request): Response
    {
        $id = (int) $request->param('id');
        $booking = $this->app->bookings()->find($id);
        $concern = $booking === null ? null : $this->app->concerns()->forBooking($id);
        if ($booking === null || $concern === null) {
            return $this->app->errorResponse(404);
        }
        $data = $request->only(['response']);
        $validator = Validator::make($data, ['response' => 'required|min:10|max:2000'], ['response' => 'Your answer']);
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), "/admin/bookings/{$id}#concern");
        }
        $this->app->concerns()->answer($id, $data['response'], $this->userId());
        $this->app->audit('booking.concern_answered', (string) $booking['reference']);
        $this->emailCustomer($booking, "Our answer about your delay: {$booking['reference']}", 'concern-answer', ['response' => $data['response']]);
        $this->flash('success', 'Answer sent to the customer.');

        return $this->redirect("/admin/bookings/{$id}#concern");
    }

    public function exportBookings(Request $request): Response
    {
        $result = $this->app->bookings()->search($this->filters($request), 1, 0);
        $rows = [['Reference', 'Status', 'Date', 'Time', 'Service', 'Customer', 'Email', 'Phone', 'Vehicle', 'Plate', 'Mileage', 'Technician', 'Notes', 'Work notes', 'Cancellation reason', 'Delay reason', 'Created']];
        foreach ($result['rows'] as $b) {
            $rows[] = [
                $b['reference'], $b['status'], $b['booking_date'], $b['booking_time'],
                $this->app->booking()->serviceName((string) $b['service']), $b['name'], $b['email'], $b['phone'],
                trim($b['vehicle_year'] . ' ' . $b['vehicle_make'] . ' ' . $b['vehicle_model']), $b['plate'], $b['mileage'],
                $b['technician_name'], $b['notes'], $b['work_notes'], $b['cancellation_reason'], $b['delay_reason'], $b['created_at'],
            ];
        }

        $this->app->audit('export.bookings', null, ['rows' => count($rows) - 1]);

        return $this->csv('bookings-' . now()->format('Y-m-d') . '.csv', $rows);
    }

    public function messages(Request $request): Response
    {
        $unreadOnly = $request->query('filter') === 'unread';

        return $this->view('admin/messages', [
            'messages' => $this->app->messages()->all($unreadOnly),
            'unreadOnly' => $unreadOnly,
        ]);
    }

    public function markMessage(Request $request): Response
    {
        $this->app->messages()->markRead((int) $request->param('id'), $request->input('read', '1') === '1');

        return $this->redirect('/admin/messages');
    }

    public function deleteMessage(Request $request): Response
    {
        $this->app->messages()->delete((int) $request->param('id'));
        $this->flash('success', 'Message deleted.');

        return $this->redirect('/admin/messages');
    }

    public function customers(Request $request): Response
    {
        $q = mb_substr($request->query('q'), 0, 100);

        return $this->view('admin/customers', ['customers' => $this->app->users()->customers($q), 'q' => $q]);
    }

    public function staff(Request $request): Response
    {
        return $this->view('admin/staff', ['staff' => $this->app->users()->staff(), 'me' => $this->userId(), 'minPassword' => AuthController::MIN_PASSWORD]);
    }

    public function createStaff(Request $request): Response
    {
        $data = $request->only(['name', 'email', 'phone', 'role']);
        $data['password'] = (string) ($request->post['password'] ?? '');
        $validator = Validator::make($data, [
            'name' => 'required|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'phone',
            'role' => 'required|in:staff,admin',
            'password' => 'required|min:' . AuthController::MIN_PASSWORD . '|max:200',
        ], ['password' => 'Temporary password']);
        if (!$validator->fails() && $this->app->users()->findByEmail($data['email']) !== null) {
            $validator->addError('email', 'A user with this email already exists.');
        }
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), '/admin/staff#add-staff');
        }

        $this->app->users()->create($data['name'], $data['email'], $data['phone'], Auth::hash($data['password']), $data['role']);
        $this->app->logger()->info('Staff account created', ['by' => $this->userId(), 'role' => $data['role']]);
        $this->app->audit('staff.created', $data['name'], ['role' => $data['role']]);
        $this->flash('success', "{$data['name']} can now sign in. Ask them to change the temporary password.");

        return $this->redirect('/admin/staff');
    }

    public function toggleStaff(Request $request): Response
    {
        $id = (int) $request->param('id');
        $user = $this->app->users()->find($id);
        if ($user === null || $user['role'] === 'customer') {
            return $this->app->errorResponse(404);
        }
        if ($id === $this->userId()) {
            $this->flash('error', 'You cannot deactivate your own account.');

            return $this->redirect('/admin/staff');
        }
        $active = !(int) $user['is_active'];
        $this->app->users()->setActive($id, $active);
        $this->app->audit($active ? 'staff.reactivated' : 'staff.deactivated', (string) $user['name']);
        if (!$active) {
            $this->app->timeEntries()->clockOut($id);
        }
        $this->flash('success', $user['name'] . ($active ? ' re-activated.' : ' deactivated and can no longer sign in.'));

        return $this->redirect('/admin/staff');
    }

    public function timesheets(Request $request): Response
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $from = Validator::isDate($from) ? $from : now()->modify('monday this week')->format('Y-m-d');
        $to = Validator::isDate($to) ? $to : now()->format('Y-m-d');
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $staffId = $request->query('staff') !== '' ? (int) $request->query('staff') : null;

        $entries = $this->app->timeEntries()->between($from, $to, $staffId);
        $totals = [];
        foreach ($entries as &$entry) {
            $entry['minutes'] = TimeEntryRepository::minutes($entry);
            $totals[$entry['name']] = ($totals[$entry['name']] ?? 0) + $entry['minutes'];
        }
        unset($entry);
        ksort($totals);

        if ($request->query('format') === 'csv') {
            $rows = [['Staff', 'Clock in', 'Clock out', 'Hours']];
            foreach ($entries as $e) {
                $rows[] = [$e['name'], $e['clock_in'], $e['clock_out'] ?? 'still clocked in', number_format($e['minutes'] / 60, 2)];
            }

            $this->app->audit('export.timesheets', "{$from} to {$to}", ['rows' => count($rows) - 1]);

            return $this->csv("timesheets-{$from}-to-{$to}.csv", $rows);
        }

        return $this->view('admin/timesheets', [
            'entries' => $entries, 'totals' => $totals, 'from' => $from, 'to' => $to,
            'staffId' => $staffId, 'staff' => $this->app->users()->staff(),
        ]);
    }

    public function exportSubscribers(Request $request): Response
    {
        // Confirmed (double opt-in) subscribers only, with the evidence of consent and a
        // personal unsubscribe link to put in every newsletter (Act 843 s.40; Act 772 s.50).
        $base = $this->app->config->get('app.url');
        $rows = [['Email', 'Consent confirmed', 'Signed up via', 'Unsubscribe link']];
        foreach ($this->app->messages()->subscribers() as $s) {
            $rows[] = [$s['email'], $s['confirmed_at'], $s['consent_source'], "{$base}/newsletter/unsubscribe?token={$s['token']}"];
        }
        $this->app->audit('export.subscribers', null, ['rows' => count($rows) - 1]);

        return $this->csv('subscribers-' . now()->format('Y-m-d') . '.csv', $rows);
    }

    /** @return array{status: string, from: string, to: string, q: string} */
    private function filters(Request $request): array
    {
        $from = $request->query('from');
        $to = $request->query('to');

        return [
            'status' => in_array($request->query('status'), BookingRepository::STATUSES, true) ? $request->query('status') : '',
            'from' => Validator::isDate($from) ? $from : '',
            'to' => Validator::isDate($to) ? $to : '',
            'q' => mb_substr($request->query('q'), 0, 100),
        ];
    }

    /** @param array<string, mixed> $b */
    private function statusSubject(array $b): string
    {
        return match ($b['status']) {
            'confirmed' => "Booking confirmed: {$b['reference']}",
            'in_progress' => "We're working on your car: {$b['reference']}",
            'completed' => "Your car is ready: {$b['reference']}",
            'cancelled' => "Booking cancelled: {$b['reference']}",
            default => "Booking update: {$b['reference']}",
        };
    }

    /**
     * CSV download. Cells that start with = + - @ are prefixed with ' so spreadsheet apps
     * do not execute them as formulas (CSV injection).
     *
     * @param list<list<mixed>> $rows
     */
    private function csv(string $filename, array $rows): Response
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows cedi signs and accents correctly
        foreach ($rows as $row) {
            fputcsv($out, array_map(static function (mixed $v): string {
                $v = (string) ($v ?? '');

                return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
            }, $row), ',', '"', '');
        }
        rewind($out);
        $body = (string) stream_get_contents($out);
        fclose($out);

        return new Response($body, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Used by templates for "x days ago" style labels. */
    public static function ago(string $datetime): string
    {
        $diff = (new DateTimeImmutable($datetime))->diff(now());

        return match (true) {
            $diff->days >= 1 => $diff->days . 'd ago',
            $diff->h >= 1 => $diff->h . 'h ago',
            default => max(1, $diff->i) . 'm ago',
        };
    }
}
