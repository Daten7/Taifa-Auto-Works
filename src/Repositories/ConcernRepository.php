<?php

declare(strict_types=1);

namespace CareKar\Repositories;

use PDO;

/**
 * Customers' questions about late jobs. One per booking:
 * open (waiting for the workshop) → answered → resolved (customer accepts the answer)
 * or disputed (customer does not accept it and may take it further).
 */
final class ConcernRepository
{
    /** Statuses the workshop still has to deal with. */
    public const NEEDS_ATTENTION = ['open', 'disputed'];

    public function __construct(private PDO $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function forBooking(int $bookingId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM booking_concerns WHERE booking_id = ?');
        $stmt->execute([$bookingId]);

        return $stmt->fetch() ?: null;
    }

    public function create(int $bookingId, string $message): void
    {
        $now = now_string();
        $this->db->prepare("INSERT INTO booking_concerns (booking_id, message, status, created_at, updated_at) VALUES (?, ?, 'open', ?, ?)")
            ->execute([$bookingId, $message, $now, $now]);
    }

    public function answer(int $bookingId, string $response, int $userId): void
    {
        $now = now_string();
        $this->db->prepare("UPDATE booking_concerns SET response = ?, responded_at = ?, responded_by = ?, status = 'answered', updated_at = ? WHERE booking_id = ?")
            ->execute([$response, $now, $userId, $now, $bookingId]);
    }

    public function setStatus(int $bookingId, string $status): void
    {
        $this->db->prepare('UPDATE booking_concerns SET status = ?, updated_at = ? WHERE booking_id = ?')
            ->execute([$status, now_string(), $bookingId]);
    }

    /** @return list<array<string, mixed>> concerns waiting for the workshop, with the booking reference */
    public function needingAttention(): array
    {
        return $this->db->query(
            "SELECT c.*, b.reference, b.name FROM booking_concerns c JOIN bookings b ON b.id = c.booking_id
             WHERE c.status IN ('open', 'disputed') ORDER BY c.updated_at"
        )->fetchAll();
    }
}
