<?php
/**
 * @var array $user @var list<array> $upcoming @var list<array> $history @var list<array> $vehicles
 * @var CareKar\Services\BookingService $booking
 */
$title = 'My garage';
$noindex = true;
$statusText = ['due' => 'Due now', 'soon' => 'Due soon', 'ok' => 'OK'];
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">My garage</p>
                <h1>Hello, <?= e(strtok((string) $user['name'], ' ')) ?></h1>
            </div>
            <a class="btn btn--primary" href="/book"><?= icon('calendar') ?> Book a service</a>
        </div>

        <h2 class="h3">Upcoming bookings</h2>
        <?php if ($upcoming === []): ?>
            <div class="empty"><?= icon('calendar') ?><p>No upcoming bookings. <a href="/book">Book your next service</a>.</p></div>
        <?php else: ?>
            <div class="grid grid--2">
                <?php foreach ($upcoming as $b): ?>
                    <article class="card booking-card">
                        <div class="booking-card__top">
                            <span class="mono"><?= e($b['reference']) ?></span>
                            <?= status_badge((string) $b['status']) ?>
                        </div>
                        <h3><?= e($booking->serviceName((string) $b['service'])) ?></h3>
                        <p><?= icon('calendar') ?> <?= e(fmt_date($b['booking_date'])) ?> at <?= e($b['booking_time']) ?></p>
                        <p><?= icon('car') ?> <?= e($b['vehicle_make'] . ' ' . $b['vehicle_model']) ?> · <?= e($b['plate']) ?></p>
                        <?php if ($b['delayed']) { require __DIR__ . '/_delay.php'; } ?>
                        <?php if ($booking->canCustomerCancel($b)): ?>
                            <form method="post" action="/account/bookings/<?= e($b['id']) ?>/cancel" data-confirm="Cancel booking <?= e($b['reference']) ?>?">
                                <?= csrf_field() ?>
                                <button class="btn btn--sm btn--ghost-danger" type="submit">Cancel booking</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="section-head section-head--spaced" id="vehicles">
            <h2 class="h3">My cars</h2>
            <a class="btn btn--ghost btn--sm" href="/account/vehicles/new"><?= icon('plus') ?> Add a car</a>
        </div>
        <?php if ($vehicles === []): ?>
            <div class="empty"><?= icon('car') ?><p>Add your car to see which maintenance is due and book faster.</p><a class="btn btn--primary btn--sm" href="/account/vehicles/new">Add a car</a></div>
        <?php else: ?>
            <div class="grid grid--2">
                <?php foreach ($vehicles as $v): ?>
                    <article class="card vehicle-card">
                        <div class="vehicle-card__head">
                            <div>
                                <h3><?= e(trim($v['year'] . ' ' . $v['make'] . ' ' . $v['model'])) ?></h3>
                                <p class="plate"><?= e($v['plate']) ?></p>
                            </div>
                            <div class="vehicle-card__meta">
                                <span><?= icon('gauge') ?> <?= e(km($v['mileage'])) ?></span>
                                <span><?= icon('wrench') ?> <?= $v['last_service_date'] ? 'Last service ' . e(fmt_date($v['last_service_date'], 'j M Y')) : 'No service recorded' ?></span>
                            </div>
                        </div>
                        <?php if ($v['plan'] !== []): ?>
                            <ul class="plan plan--compact">
                                <?php foreach ($v['plan'] as $row): ?>
                                    <li class="plan__item plan__item--<?= e($row['status']) ?>">
                                        <span><?= e($row['item']) ?></span>
                                        <span class="plan__status"><?= e($statusText[$row['status']]) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="muted">Add the current mileage to see what’s due.</p>
                        <?php endif; ?>
                        <div class="button-row">
                            <a class="btn btn--primary btn--sm" href="/book?vehicle=<?= e($v['id']) ?>">Book for this car</a>
                            <a class="btn btn--ghost btn--sm" href="/account/vehicles/<?= e($v['id']) ?>/edit">Edit</a>
                            <form method="post" action="/account/vehicles/<?= e($v['id']) ?>/delete" data-confirm="Remove <?= e($v['make'] . ' ' . $v['model']) ?> from your garage? Past bookings are kept.">
                                <?= csrf_field() ?>
                                <button class="btn btn--sm btn--ghost-danger" type="submit">Remove</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 class="h3 section-head--spaced">Service history</h2>
        <?php if ($history === []): ?>
            <div class="empty"><?= icon('clipboard') ?><p>Completed and past bookings will appear here.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Date</th><th scope="col">Service</th><th scope="col">Car</th><th scope="col">Mileage</th><th scope="col">Status</th><th scope="col">Notes</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $b): ?>
                        <tr>
                            <td><?= e(fmt_date($b['booking_date'], 'j M Y')) ?></td>
                            <td><?= e($booking->serviceName((string) $b['service'])) ?></td>
                            <td><?= e($b['vehicle_make'] . ' ' . $b['vehicle_model']) ?> <span class="muted"><?= e($b['plate']) ?></span></td>
                            <td><?= e(km($b['mileage'])) ?></td>
                            <td><?= status_badge((string) $b['status']) ?></td>
                            <td class="cell-notes">
                                <?php if ($b['status'] === 'cancelled'): ?>
                                    <strong>Reason for cancellation:</strong> <?= e($b['cancellation_reason'] ?? 'Not recorded') ?>
                                <?php else: ?>
                                    <?= e($b['work_notes'] ?? '') ?>
                                <?php endif; ?>
                                <?php if ($b['delayed']) { require __DIR__ . '/_delay.php'; } ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
