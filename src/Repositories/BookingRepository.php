<?php

declare(strict_types=1);

namespace CareKar\Repositories;

use PDO;

final class BookingRepository
{
    public const STATUSES = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];
    /** Statuses that occupy a workshop slot. */
    public const ACTIVE = ['pending', 'confirmed', 'in_progress'];
    /** Finished with: kept in the database, but left out of the default admin list. */
    public const CLOSED = ['completed', 'cancelled'];

    public function __construct(private PDO $db)
    {
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $now = now_string();
        $columns = ['reference', 'user_id', 'vehicle_id', 'name', 'email', 'phone', 'vehicle_make', 'vehicle_model',
            'vehicle_year', 'plate', 'mileage', 'service', 'booking_date', 'booking_time', 'notes', 'status', 'terms_accepted_at'];
        $values = array_map(static fn (string $c): mixed => $data[$c] ?? null, $columns);
        $values[] = $now;
        $values[] = $now;

        $sql = sprintf(
            'INSERT INTO bookings (%s, created_at, updated_at) VALUES (%s)',
            implode(', ', $columns),
            implode(', ', array_fill(0, count($columns) + 2, '?')),
        );
        $this->db->prepare($sql)->execute($values);

        return (int) $this->db->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, t.name AS technician_name FROM bookings b LEFT JOIN users t ON t.id = b.technician_id WHERE b.id = ?'
        );
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findByReference(string $reference): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bookings WHERE reference = ?');
        $stmt->execute([$reference]);

        return $stmt->fetch() ?: null;
    }

    public function referenceExists(string $reference): bool
    {
        return $this->findByReference($reference) !== null;
    }

    /** @return array<string, int> time => active bookings for that date */
    public function slotCounts(string $date): array
    {
        $in = implode(',', array_fill(0, count(self::ACTIVE), '?'));
        $stmt = $this->db->prepare(
            "SELECT booking_time, COUNT(*) AS c FROM bookings WHERE booking_date = ? AND status IN ($in) GROUP BY booking_time"
        );
        $stmt->execute([$date, ...self::ACTIVE]);
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(string) $row['booking_time']] = (int) $row['c'];
        }

        return $counts;
    }

    /** @return list<array<string, mixed>> */
    public function forUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, t.name AS technician_name FROM bookings b LEFT JOIN users t ON t.id = b.technician_id
             WHERE b.user_id = ? ORDER BY b.booking_date DESC, b.booking_time DESC'
        );
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> completed jobs for one vehicle (service history) */
    public function historyForVehicle(int $vehicleId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM bookings WHERE vehicle_id = ? AND status = 'completed' ORDER BY booking_date DESC"
        );
        $stmt->execute([$vehicleId]);

        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function forDate(string $date): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, t.name AS technician_name FROM bookings b LEFT JOIN users t ON t.id = b.technician_id
             WHERE b.booking_date = ? AND b.status <> 'cancelled' ORDER BY b.booking_time, b.id"
        );
        $stmt->execute([$date]);

        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> jobs started on an earlier day and not finished yet */
    public function carriedOver(string $today): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, t.name AS technician_name FROM bookings b LEFT JOIN users t ON t.id = b.technician_id
             WHERE b.booking_date < ? AND b.status = 'in_progress' ORDER BY b.booking_date, b.booking_time, b.id"
        );
        $stmt->execute([$today]);

        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> unfinished bookings whose slot is today or earlier (candidates for "late") */
    public function unfinishedUpTo(string $date): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, t.name AS technician_name FROM bookings b LEFT JOIN users t ON t.id = b.technician_id
             WHERE b.booking_date <= ? AND b.status IN ('pending', 'confirmed', 'in_progress') ORDER BY b.booking_date, b.booking_time"
        );
        $stmt->execute([$date]);

        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function upcoming(string $fromDate, string $toDate, int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, t.name AS technician_name FROM bookings b LEFT JOIN users t ON t.id = b.technician_id
             WHERE b.booking_date BETWEEN ? AND ? AND b.status IN ('pending', 'confirmed', 'in_progress')
             ORDER BY b.booking_date, b.booking_time LIMIT " . max(1, $limit)
        );
        $stmt->execute([$fromDate, $toDate]);

        return $stmt->fetchAll();
    }

    /**
     * Filtered, paginated list for the admin area and CSV export.
     *
     * @param array{status?: string, from?: string, to?: string, q?: string, hide_closed_before?: string} $filters
     *        hide_closed_before: leave out bookings completed or cancelled before this date-time
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function search(array $filters, int $page = 1, int $perPage = 25): array
    {
        [$where, $params] = $this->filterSql($filters);
        $count = $this->db->prepare("SELECT COUNT(*) FROM bookings b {$where}");
        $count->execute($params);

        $offset = max(0, ($page - 1) * $perPage);
        $limit = $perPage > 0 ? " LIMIT {$perPage} OFFSET {$offset}" : '';
        $stmt = $this->db->prepare(
            "SELECT b.*, t.name AS technician_name FROM bookings b LEFT JOIN users t ON t.id = b.technician_id
             {$where} ORDER BY b.booking_date DESC, b.booking_time DESC{$limit}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn()];
    }

    /**
     * @param array{status?: string, from?: string, to?: string, q?: string, hide_closed_before?: string} $filters
     * @return array{0: string, 1: list<string>}
     */
    private function filterSql(array $filters): array
    {
        $clauses = [];
        $params = [];
        if (!empty($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $clauses[] = 'b.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['from'])) {
            $clauses[] = 'b.booking_date >= ?';
            $params[] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $clauses[] = 'b.booking_date <= ?';
            $params[] = $filters['to'];
        }
        if (!empty($filters['q'])) {
            $clauses[] = '(b.reference LIKE ? OR b.name LIKE ? OR b.email LIKE ? OR b.phone LIKE ? OR b.plate LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        if (!empty($filters['hide_closed_before'])) {
            $clauses[] = "(b.status NOT IN ('completed', 'cancelled') OR b.closed_at >= ?)";
            $params[] = $filters['hide_closed_before'];
        }

        return [$clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses), $params];
    }

    /**
     * Setting the status also keeps started_at and closed_at right: started_at is stamped once,
     * closed_at when the booking is completed or cancelled (and cleared if it is reopened).
     *
     * @param array<string, mixed> $fields column => value (columns are whitelisted)
     */
    public function update(int $id, array $fields): void
    {
        $allowed = ['status', 'technician_id', 'work_notes', 'mileage', 'cancellation_reason', 'delay_reason', 'delay_reason_at', 'delay_reason_by'];
        $fields = array_intersect_key($fields, array_flip($allowed));
        if ($fields === []) {
            return;
        }
        $set = implode(', ', array_map(static fn (string $c): string => "{$c} = ?", array_keys($fields)));
        $params = array_values($fields);
        $now = now_string();
        if (($fields['status'] ?? null) === 'in_progress') {
            $set .= ', started_at = COALESCE(started_at, ?)';
            $params[] = $now;
        }
        if (isset($fields['status'])) {
            $closed = in_array($fields['status'], self::CLOSED, true);
            $set .= $closed ? ', closed_at = COALESCE(closed_at, ?)' : ', closed_at = NULL';
            if ($closed) {
                $params[] = $now;
            }
        }
        $this->db->prepare("UPDATE bookings SET {$set}, updated_at = ? WHERE id = ?")
            ->execute([...$params, $now, $id]);
    }

    /** @return array<string, int> status => count */
    public function countByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($this->db->query('SELECT status, COUNT(*) AS c FROM bookings GROUP BY status')->fetchAll() as $row) {
            $counts[(string) $row['status']] = (int) $row['c'];
        }

        return $counts;
    }

    public function countForDate(string $date): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM bookings WHERE booking_date = ? AND status <> 'cancelled'");
        $stmt->execute([$date]);

        return (int) $stmt->fetchColumn();
    }

    /** @return array<string, int> service slug => bookings in the date range */
    public function popularServices(string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT service, COUNT(*) AS c FROM bookings WHERE booking_date BETWEEN ? AND ? AND status <> 'cancelled'
             GROUP BY service ORDER BY c DESC"
        );
        $stmt->execute([$from, $to]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(string) $row['service']] = (int) $row['c'];
        }

        return $out;
    }

    // ------------------------------------------------------------ data protection

    /**
     * Every booking belonging to a person: made from their account or with their email address.
     *
     * @return list<array<string, mixed>>
     */
    public function forPerson(?int $userId, string $email): array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, t.name AS technician_name FROM bookings b LEFT JOIN users t ON t.id = b.technician_id
             WHERE (b.user_id = ? OR LOWER(b.email) = LOWER(?)) AND b.anonymised_at IS NULL
             ORDER BY b.booking_date DESC, b.booking_time DESC'
        );
        $stmt->execute([$userId ?? 0, trim($email)]);

        return $stmt->fetchAll();
    }

    /**
     * Remove the personal details from bookings while keeping the job record (date, service,
     * make/model) for the workshop's books and statistics (Act 843 s.24(5): "de-identify").
     *
     * @param list<int> $ids
     * @return int bookings anonymised
     */
    public function anonymise(array $ids): int
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return 0;
        }
        $in = implode(', ', array_fill(0, count($ids), '?'));
        $now = now_string();
        $stmt = $this->db->prepare(
            "UPDATE bookings SET name = 'Removed', email = '', phone = '', plate = '', notes = NULL, work_notes = NULL,
                    cancellation_reason = NULL, delay_reason = NULL,
                    user_id = NULL, vehicle_id = NULL, anonymised_at = ?, updated_at = ?
             WHERE id IN ({$in}) AND anonymised_at IS NULL"
        );
        $stmt->execute([$now, $now, ...$ids]);
        $count = $stmt->rowCount();
        // What the customer wrote about a delay, and the answer, are personal too.
        $this->db->prepare("DELETE FROM booking_concerns WHERE booking_id IN ({$in})")->execute($ids);

        return $count;
    }

    /**
     * Bookings whose retention period is over: completed jobs dated before $completedBefore,
     * and every other booking (cancelled, no-show) dated before $otherBefore. Empty string = rule off.
     *
     * @return list<int>
     */
    public function expiredIds(string $completedBefore, string $otherBefore): array
    {
        $ids = [];
        if ($completedBefore !== '') {
            $stmt = $this->db->prepare("SELECT id FROM bookings WHERE anonymised_at IS NULL AND status = 'completed' AND booking_date < ?");
            $stmt->execute([$completedBefore]);
            $ids = array_merge($ids, $stmt->fetchAll(\PDO::FETCH_COLUMN));
        }
        if ($otherBefore !== '') {
            $stmt = $this->db->prepare("SELECT id FROM bookings WHERE anonymised_at IS NULL AND status <> 'completed' AND booking_date < ?");
            $stmt->execute([$otherBefore]);
            $ids = array_merge($ids, $stmt->fetchAll(\PDO::FETCH_COLUMN));
        }

        return array_map('intval', $ids);
    }

    /** Active bookings on a date (to warn staff before they close that day). @return list<array<string, mixed>> */
    public function activeOnDate(string $date): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM bookings WHERE booking_date = ? AND status IN ('pending', 'confirmed', 'in_progress') ORDER BY booking_time"
        );
        $stmt->execute([$date]);

        return $stmt->fetchAll();
    }
}
