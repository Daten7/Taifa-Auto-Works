<?php
/**
 * @var array $filters @var list<array> $rows @var int $total @var int $page @var int $pages
 * @var CareKar\Services\BookingService $booking @var bool $closedHidden
 */
$title = 'Bookings';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
$query = static fn (array $extra = []): string => http_build_query(array_filter(array_merge($filters, $extra), static fn ($v) => $v !== '' && $v !== null));
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Admin</p><h1>Bookings <span class="count"><?= e($total) ?></span></h1></div>
            <a class="btn btn--ghost" href="/admin/bookings/export?<?= e($query()) ?>"><?= icon('download') ?> Export CSV</a>
        </div>

        <form class="filters card" method="get" action="/admin/bookings">
            <div class="field">
                <label for="q">Search</label>
                <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="Ref, name, phone, email, plate">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Any</option>
                    <?php foreach (CareKar\Repositories\BookingRepository::STATUSES as $s): ?>
                        <option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label for="from">From</label><input id="from" name="from" type="date" value="<?= e($filters['from']) ?>"></div>
            <div class="field"><label for="to">To</label><input id="to" name="to" type="date" value="<?= e($filters['to']) ?>"></div>
            <div class="filters__actions">
                <button class="btn btn--primary" type="submit">Filter</button>
                <a class="btn btn--ghost" href="/admin/bookings">Reset</a>
            </div>
        </form>

        <?php if ($closedHidden): ?>
            <p class="hint list-note">Showing current work. Completed and cancelled bookings are kept in the database: search for the customer, or filter, to see them.</p>
        <?php endif; ?>

        <?php if ($rows === []): ?>
            <div class="empty"><?= icon('calendar') ?><p><?= $closedHidden ? 'No current bookings.' : 'No bookings match this search.' ?></p></div>
        <?php else: ?>
            <?php require __DIR__ . '/_booking-table.php'; ?>
            <?php if ($pages > 1): ?>
                <nav class="pagination" aria-label="Pages">
                    <?php if ($page > 1): ?><a class="btn btn--ghost btn--sm" href="?<?= e($query(['page' => $page - 1])) ?>">Previous</a><?php endif; ?>
                    <span>Page <?= e($page) ?> of <?= e($pages) ?></span>
                    <?php if ($page < $pages): ?><a class="btn btn--ghost btn--sm" href="?<?= e($query(['page' => $page + 1])) ?>">Next</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
