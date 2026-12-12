<?php

declare(strict_types=1);

namespace CareKar\Services;

use CareKar\Repositories\BookingRepository;
use CareKar\Repositories\ConcernRepository;
use CareKar\Repositories\MessageRepository;
use CareKar\Repositories\PrivacyRequestRepository;
use CareKar\Repositories\TimeEntryRepository;
use CareKar\Repositories\UserRepository;
use CareKar\Repositories\VehicleRepository;
use DateTimeImmutable;
use DomainException;
use PDO;

/**
 * Data-subject rights under the Data Protection Act, 2012 (Act 843):
 *  - export(): everything held about a person, with purposes, recipients and sources
 *    (right of access, s.32 and s.35)
 *  - erase(): delete the account, cars, messages and newsletter sign-up, and de-identify
 *    bookings (correction/deletion, s.33; destruction that prevents reconstruction, s.24(5)–(6))
 */
final class PrivacyService
{
    /** @param array<string, mixed> $site config/site.php */
    public function __construct(
        private PDO $db,
        private UserRepository $users,
        private VehicleRepository $vehicles,
        private BookingRepository $bookings,
        private MessageRepository $messages,
        private TimeEntryRepository $timeEntries,
        private PrivacyRequestRepository $requests,
        private ConcernRepository $concerns,
        private array $site,
    ) {
    }

    /**
     * What is held about this email address (and the account with it), for the admin lookup.
     *
     * @return array{user: ?array<string, mixed>, vehicles: int, bookings: int, messages: int, subscriber: ?array<string, mixed>}
     */
    public function summary(string $email): array
    {
        $user = $this->users->findByEmail($email);

        return [
            'user' => $user,
            'vehicles' => $user ? count($this->vehicles->forUser((int) $user['id'])) : 0,
            'bookings' => count($this->bookings->forPerson($user ? (int) $user['id'] : null, $email)),
            'messages' => count($this->messages->forEmail($email)),
            'subscriber' => $this->messages->findSubscriber($email),
        ];
    }

    /**
     * A copy of the person's data in a permanent, readable form (Act 843 s.35(1), (12)).
     *
     * @return array<string, mixed>
     */
    public function export(string $email): array
    {
        $user = $this->users->findByEmail($email);
        $userId = $user ? (int) $user['id'] : null;
        $legal = $this->site['legal'] ?? [];
        $subscriber = $this->messages->findSubscriber($email);

        $data = [
            'generated_at' => now()->format(DATE_ATOM),
            'data_controller' => [
                'name' => $legal['entity'] ?? $this->site['business']['name'],
                'trading_as' => $this->site['business']['name'],
                'privacy_contact' => $legal['privacy_email'] ?? $this->site['business']['email'],
                'data_protection_commission_registration' => ($legal['dpc_registration'] ?? '') ?: null,
            ],
            'about_this_data' => [
                'purposes' => [
                    'account' => 'Signing you in, showing your bookings, cars and maintenance plan.',
                    'bookings' => 'Scheduling and carrying out the work on your car, contacting you about it, and keeping the job record.',
                    'messages' => 'Answering your questions.',
                    'newsletter' => 'Sending car-care tips and offers, only after you confirmed your subscription.',
                ],
                'source' => 'You gave us this information through our website, by phone or in person.',
                'recipients' => 'Our staff; our website hosting and email providers, who process it on our behalf. We do not sell personal data.',
                'automated_decisions' => 'None. Available booking times are calculated automatically, but no decision with legal or similarly significant effects is made without a person.',
                'your_rights' => 'You can ask us to correct or delete this data, or to stop using it, by writing to the privacy contact above.',
            ],
            'account' => $user === null ? null : array_intersect_key($user, array_flip(['name', 'email', 'phone', 'role', 'created_at', 'updated_at', 'last_login_at', 'terms_accepted_at'])),
            'vehicles' => $userId === null ? [] : array_map(
                static fn (array $v): array => array_intersect_key($v, array_flip(['make', 'model', 'year', 'plate', 'mileage', 'last_service_date', 'notes', 'created_at'])),
                $this->vehicles->forUser($userId),
            ),
            'bookings' => array_map(
                fn (array $b): array => ['delay_question' => $this->exportConcern((int) $b['id'])] + array_intersect_key($b, array_flip(['reference', 'status', 'service', 'booking_date', 'booking_time', 'name', 'email', 'phone',
                    'vehicle_make', 'vehicle_model', 'vehicle_year', 'plate', 'mileage', 'notes', 'work_notes', 'cancellation_reason', 'started_at', 'closed_at', 'delay_reason', 'technician_name', 'created_at', 'terms_accepted_at'])),
                $this->bookings->forPerson($userId, $email),
            ),
            'messages' => array_map(
                static fn (array $m): array => array_intersect_key($m, array_flip(['name', 'email', 'phone', 'subject', 'body', 'created_at'])),
                $this->messages->forEmail($email),
            ),
            'privacy_requests' => array_map(
                static fn (array $r): array => array_intersect_key($r, array_flip(['type', 'details', 'status', 'received_at', 'due_at', 'completed_at', 'outcome'])),
                $this->requests->forEmail($email),
            ),
            'newsletter' => $subscriber === null ? null : [
                'email' => $subscriber['email'],
                'signed_up_at' => $subscriber['created_at'],
                'confirmed_at' => $subscriber['confirmed_at'],
                'source' => $subscriber['consent_source'],
            ],
        ];

        if ($user !== null && in_array($user['role'], ['staff', 'admin'], true)) {
            $data['time_entries'] = $this->timeEntries->forUser((int) $user['id']);
        }

        return $data;
    }

    /** @return array<string, mixed>|null */
    private function exportConcern(int $bookingId): ?array
    {
        $concern = $this->concerns->forBooking($bookingId);

        return $concern === null ? null : array_intersect_key($concern, array_flip(['message', 'status', 'response', 'responded_at', 'created_at']));
    }

    /**
     * From when an admin may erase a customer's account: a set number of years after the customer
     * last signed in (or registered) or had a booking. Null when there is no customer account, so
     * the rule doesn't apply. Customers can delete their own account at any time.
     */
    public function adminEraseAllowedFrom(string $email): ?DateTimeImmutable
    {
        $user = $this->users->findByEmail($email);
        if ($user === null || $user['role'] !== 'customer') {
            return null;
        }
        $active = (string) ($user['last_login_at'] ?? $user['created_at']);
        foreach ($this->bookings->forPerson((int) $user['id'], $email) as $b) {
            $active = max($active, (string) $b['booking_date'], (string) $b['created_at']);
        }

        return (new DateTimeImmutable($active))->modify('+' . (int) ($this->site['admin']['erase_after_inactive_years'] ?? 2) . ' years');
    }

    /**
     * Erase a person's data. Staff and admin accounts are refused (deactivate them instead:
     * employment records must be kept). With $everything = false (inactive-account clean-up) the
     * newsletter sign-up and messages are kept: they have their own consent and retention period.
     *
     * @return array{account: bool, vehicles: int, bookings: int, cancelled: list<array<string, mixed>>, messages: int, newsletter: bool}
     */
    public function erase(string $email, bool $everything = true): array
    {
        $user = $this->users->findByEmail($email);
        if ($user !== null && $user['role'] !== 'customer') {
            throw new DomainException('Staff and admin accounts cannot be erased here. Deactivate the account instead.');
        }

        $this->db->beginTransaction();
        try {
            $userId = $user ? (int) $user['id'] : null;
            $bookings = $this->bookings->forPerson($userId, $email);
            $today = now()->format('Y-m-d');

            // Future bookings can't go ahead without contact details: cancel them first, and
            // return them so the caller can tell the workshop.
            $cancelled = [];
            foreach ($bookings as $b) {
                if (in_array($b['status'], ['pending', 'confirmed'], true) && $b['booking_date'] >= $today) {
                    $this->bookings->update((int) $b['id'], ['status' => 'cancelled']);
                    $cancelled[] = $b;
                }
            }
            $anonymised = $this->bookings->anonymise(array_map(static fn (array $b): int => (int) $b['id'], $bookings));

            $vehicleCount = $userId ? count($this->vehicles->forUser($userId)) : 0;
            $messageCount = $everything ? $this->messages->deleteForEmail($email) : 0;
            $subscriber = $everything ? $this->messages->findSubscriber($email) : null;
            if ($subscriber !== null) {
                $this->messages->deleteSubscriber((int) $subscriber['id']);
            }
            if ($userId !== null) {
                $this->users->delete($userId); // vehicles are deleted with it (ON DELETE CASCADE)
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return [
            'account' => $user !== null,
            'vehicles' => $vehicleCount,
            'bookings' => $anonymised,
            'cancelled' => $cancelled,
            'messages' => $messageCount,
            'newsletter' => $subscriber !== null,
        ];
    }
}
