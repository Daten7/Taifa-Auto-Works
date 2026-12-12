<?php
/** @var array $b @var list<array> $technicians @var list<string> $statuses @var array|null $concern @var CareKar\Services\BookingService $booking */
$title = 'Booking ' . $b['reference'];
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container">
        <p><a class="link-arrow link-arrow--back" href="/admin/bookings">&larr; All bookings</a></p>
        <div class="section-head">
            <div>
                <p class="eyebrow mono"><?= e($b['reference']) ?></p>
                <h1><?= e($booking->serviceName((string) $b['service'])) ?></h1>
            </div>
            <?= status_badge((string) $b['status']) ?>
        </div>

        <div class="admin-grid">
            <div>
                <form class="card form booking-manage" method="post" action="/admin/bookings/<?= e($b['id']) ?>" novalidate>
                    <?= csrf_field() ?>
                    <h2 class="h4">Manage booking</h2>
                    <div class="field-row">
                        <div class="field">
                            <label for="status">Status</label>
                            <select id="status" name="status"<?= invalid_attr('status') ?>>
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= e($s) ?>" <?= old('status', $b['status']) === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= field_error('status') ?>
                            <?php if (in_array($b['status'], ['pending', 'confirmed', 'in_progress'], true)): ?>
                                <p class="hint">The assigned technician starts and completes the job from the job board.</p>
                            <?php endif; ?>
                        </div>
                        <div class="field">
                            <label for="technician_id">Technician</label>
                            <select id="technician_id" name="technician_id"<?= invalid_attr('technician_id') ?><?= $b['status'] === 'completed' ? ' disabled' : '' ?>>
                                <option value="">Unassigned</option>
                                <?php foreach ($technicians as $t): ?>
                                    <option value="<?= e($t['id']) ?>" <?= old('technician_id', (string) $b['technician_id']) === (string) $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= field_error('technician_id') ?>
                        </div>
                    </div>
                    <dl class="booked-slot">
                        <div><dt>Date</dt><dd><?= e(fmt_date($b['booking_date'], 'l j F Y')) ?></dd></div>
                        <div><dt>Time</dt><dd><?= e($b['booking_time']) ?></dd></div>
                    </dl>
                    <p class="hint booked-slot__hint">Chosen by the customer, so it can’t be changed here. If the slot no longer works, cancel with a reason and the customer can book another.</p>
                    <div class="field when-cancelled">
                        <label for="cancellation_reason">Reason for cancellation <span class="optional">(sent to the customer)</span></label>
                        <textarea id="cancellation_reason" name="cancellation_reason" rows="4" maxlength="1000" placeholder="e.g. The problem you described is an engine fault, but the booking was for a full service. Please book Engine Repair instead."<?= invalid_attr('cancellation_reason') ?>><?= e(old('cancellation_reason', $b['cancellation_reason'] ?? '')) ?></textarea>
                        <?= field_error('cancellation_reason') ?>
                    </div>
                    <div class="field unless-cancelled">
                        <label for="work_notes">Work notes <span class="optional">(visible to the customer in their history)</span></label>
                        <textarea id="work_notes" name="work_notes" rows="4" maxlength="2000"<?= invalid_attr('work_notes') ?>><?= e(old('work_notes', $b['work_notes'] ?? '')) ?></textarea>
                        <?= field_error('work_notes') ?>
                    </div>
                    <label class="checkbox unless-cancelled"><input type="checkbox" name="notify" value="1" checked> Email the customer if the status changes</label>
                    <button class="btn btn--primary" type="submit">Save changes</button>
                </form>

                <?php if ($booking->wasDelayed($b)): ?>
                    <div class="card" id="delay">
                        <h2 class="h4 icon-title"><?= icon('clock') ?> Late job</h2>
                        <?php if ($b['delay_reason']): ?>
                            <p><strong>Reason given<?= $b['delay_reason_at'] ? ' ' . e(fmt_datetime($b['delay_reason_at'])) : '' ?>:</strong> <?= e($b['delay_reason']) ?></p>
                        <?php elseif ($b['status'] === 'completed'): ?>
                            <p>Finished after its usual time, with no reason given.</p>
                        <?php elseif ($b['technician_id'] !== null): ?>
                            <p>Past its usual time (<?= e(fmt_datetime($booking->dueAt($b)?->format('Y-m-d H:i:s'))) ?>). <?php if ((int) $b['technician_id'] === (int) current_user()['id']): ?>It’s assigned to you, so give the customer a reason from the <a href="/staff#job-<?= e($b['id']) ?>">job board</a>.<?php else: ?><?= e($b['technician_name']) ?> has to give the customer a reason, from the job board.<?php endif; ?></p>
                        <?php else: ?>
                            <p>Past its usual time (<?= e(fmt_datetime($booking->dueAt($b)?->format('Y-m-d H:i:s'))) ?>) and nobody is assigned, so you need to give the customer a reason.</p>
                            <form class="form" method="post" action="/admin/bookings/<?= e($b['id']) ?>/delay" novalidate>
                                <?= csrf_field() ?>
                                <div class="field">
                                    <label for="delay_reason">Reason for the delay <span class="optional">(sent to the customer)</span></label>
                                    <textarea id="delay_reason" name="delay_reason" rows="3" maxlength="1000" required<?= invalid_attr('delay_reason') ?>><?= e(old('delay_reason')) ?></textarea>
                                    <?= field_error('delay_reason') ?>
                                </div>
                                <button class="btn btn--primary" type="submit">Send reason</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($concern !== null): ?>
                    <div class="card" id="concern">
                        <h2 class="h4 icon-title"><?= icon('message') ?> Customer’s question about the delay <span class="badge badge--<?= e($concern['status']) ?>"><?= e(ucfirst((string) $concern['status'])) ?></span></h2>
                        <p class="pre-line"><?= e($concern['message']) ?></p>
                        <?php if ($concern['response']): ?>
                            <p><strong>Answered <?= e(fmt_datetime($concern['responded_at'])) ?>:</strong> <span class="pre-line"><?= e($concern['response']) ?></span></p>
                        <?php endif; ?>
                        <?php if ($concern['status'] === 'disputed'): ?>
                            <p class="hint">The customer doesn’t accept this answer and has been told they can use mediation or the courts. Contact them, or send a new answer.</p>
                        <?php endif; ?>
                        <?php if (in_array($concern['status'], CareKar\Repositories\ConcernRepository::NEEDS_ATTENTION, true)): ?>
                            <form class="form" method="post" action="/admin/bookings/<?= e($b['id']) ?>/concern" novalidate>
                                <?= csrf_field() ?>
                                <div class="field">
                                    <label for="response">Your answer <span class="optional">(sent to the customer)</span></label>
                                    <textarea id="response" name="response" rows="3" maxlength="2000" required<?= invalid_attr('response') ?>><?= e(old('response')) ?></textarea>
                                    <?= field_error('response') ?>
                                </div>
                                <button class="btn btn--primary" type="submit">Send answer</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <aside>
                <div class="card">
                    <h2 class="h4">Customer</h2>
                    <dl class="summary summary--stack">
                        <div><dt>Name</dt><dd><?= e($b['name']) ?><?= $b['user_id'] ? ' <span class="badge">Account</span>' : '' ?></dd></div>
                        <div><dt>Phone</dt><dd><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $b['phone'])) ?>"><?= e($b['phone']) ?></a></dd></div>
                        <div><dt>Email</dt><dd><a href="mailto:<?= e($b['email']) ?>"><?= e($b['email']) ?></a></dd></div>
                    </dl>
                </div>
                <div class="card">
                    <h2 class="h4">Vehicle</h2>
                    <dl class="summary summary--stack">
                        <div><dt>Car</dt><dd><?= e(trim($b['vehicle_year'] . ' ' . $b['vehicle_make'] . ' ' . $b['vehicle_model'])) ?></dd></div>
                        <div><dt>Plate</dt><dd><span class="plate plate--sm"><?= e($b['plate']) ?></span></dd></div>
                        <div><dt>Mileage</dt><dd><?= e(km($b['mileage'])) ?></dd></div>
                    </dl>
                </div>
                <?php if ($b['notes']): ?>
                    <div class="card"><h2 class="h4">Customer notes</h2><p class="pre-line"><?= e($b['notes']) ?></p></div>
                <?php endif; ?>
                <p class="muted small">Created <?= e(fmt_datetime($b['created_at'])) ?> · Updated <?= e(fmt_datetime($b['updated_at'])) ?></p>
            </aside>
        </div>
    </div>
</section>
