<?php
/**
 * @var array<string, array> $services
 * @var list<array> $vehicles
 * @var array|null $user
 * @var list<string> $times
 * @var list<array{date: string, name: string}> $closures
 */
$title = 'Book a service';
$description = 'Book car servicing or repairs at Taifa Auto Works in Accra. Choose your service, date and time online and get instant confirmation.';
$heading = 'Book a service';
$eyebrow = 'Online booking';
$intro = 'Takes about two minutes. We’ll email your booking reference straight away and confirm your slot within working hours.';
require __DIR__ . '/../partials/page-head.php';

$isCustomer = $user && $user['role'] === 'customer';
$serviceValue = old('service', array_key_exists($selectedService, $services) ? $selectedService : '');
$vehicleValue = old('vehicle_id', $selectedVehicle);
?>
<section class="section">
    <div class="container booking-layout">
        <form class="card form" id="booking-form" method="post" action="/book" novalidate data-booking-form>
            <?= csrf_field() ?><?= honeypot() ?>

            <fieldset>
                <legend><span class="legend-num">1</span> Service</legend>
                <div class="service-picker" role="radiogroup" aria-label="Service">
                    <?php foreach ($services as $slug => $s): ?>
                        <label class="service-option">
                            <input type="radio" name="service" value="<?= e($slug) ?>" <?= $serviceValue === $slug ? 'checked' : '' ?> required>
                            <span class="service-option__box">
                                <?= icon($s['icon']) ?>
                                <span><strong><?= e($s['name']) ?></strong><small><?= e($s['duration']) ?></small></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= field_error('service') ?>
                <div class="field problem-field" data-service-check>
                    <label for="notes">What’s going on with the car? <span class="optional">(optional)</span></label>
                    <textarea id="notes" name="notes" rows="4" maxlength="1000" placeholder="e.g. Squeaking when braking, check-engine light came on last week…"<?= invalid_attr('notes') ?>><?= e(old('notes')) ?></textarea>
                    <?= field_error('notes') ?>
                    <div class="service-mismatch" data-service-mismatch role="alert" hidden>
                        <p data-service-mismatch-text></p>
                        <button class="btn btn--sm btn--primary" type="button" data-service-switch></button>
                    </div>
                    <p class="hint">The problem must match the service you choose. If it doesn’t, we cancel the booking and tell you why. <a href="/terms#responsibilities">Your responsibilities</a></p>
                </div>
            </fieldset>

            <fieldset>
                <legend><span class="legend-num">2</span> Date &amp; time</legend>
                <div class="field-row">
                    <div class="field">
                        <label for="booking_date">Date</label>
                        <input id="booking_date" name="booking_date" type="date" min="<?= e($minDate) ?>" max="<?= e($maxDate) ?>" value="<?= e(old('booking_date')) ?>" required<?= invalid_attr('booking_date') ?> data-slot-date>
                        <?= field_error('booking_date') ?>
                    </div>
                    <div class="field">
                        <label for="booking_time">Time</label>
                        <select id="booking_time" name="booking_time" required<?= invalid_attr('booking_time') ?> data-slot-time>
                            <option value="">Choose a time</option>
                            <?php foreach ($times as $t): ?>
                                <option value="<?= e($t) ?>" <?= old('booking_time') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('booking_time') ?>
                    </div>
                </div>
                <p class="hint" data-slot-status aria-live="polite">Open <?= e(hours_summary($site['hours'], ' and ')) ?>; the last booking starts <?= e((int) ($site['last_slot_before_close'] / 60)) ?> hours before closing. Pick a date to see available times.</p>
                <?php if ($closures !== []): ?>
                    <div class="closures">
                        <p class="closures__title"><?= icon('calendar') ?> Closed for public holidays</p>
                        <ul>
                            <?php foreach ($closures as $c): ?>
                                <li><strong><?= e(fmt_date($c['date'], 'D j M')) ?></strong> <?= e($c['name']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </fieldset>

            <fieldset>
                <legend><span class="legend-num">3</span> Your car</legend>
                <?php if ($isCustomer && $vehicles !== []): ?>
                    <div class="field">
                        <label for="vehicle_id">Choose from your garage</label>
                        <select id="vehicle_id" name="vehicle_id" data-vehicle-select>
                            <option value="">Another car (enter details below)</option>
                            <?php foreach ($vehicles as $v): ?>
                                <option value="<?= e($v['id']) ?>" <?= (string) $vehicleValue === (string) $v['id'] ? 'selected' : '' ?>>
                                    <?= e(trim($v['year'] . ' ' . $v['make'] . ' ' . $v['model'])) ?> (<?= e($v['plate']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="hint">Saved cars fill in automatically, and the visit is added to that car’s service history.</p>
                    </div>
                <?php endif; ?>
                <div data-vehicle-fields>
                    <div class="field-row">
                        <div class="field">
                            <label for="vehicle_make">Make</label>
                            <input id="vehicle_make" name="vehicle_make" value="<?= e(old('vehicle_make')) ?>" placeholder="e.g. Toyota" maxlength="60" autocomplete="off" required<?= invalid_attr('vehicle_make') ?>>
                            <?= field_error('vehicle_make') ?>
                        </div>
                        <div class="field">
                            <label for="vehicle_model">Model</label>
                            <input id="vehicle_model" name="vehicle_model" value="<?= e(old('vehicle_model')) ?>" placeholder="e.g. Corolla" maxlength="60" autocomplete="off" required<?= invalid_attr('vehicle_model') ?>>
                            <?= field_error('vehicle_model') ?>
                        </div>
                    </div>
                    <div class="field-row field-row--3">
                        <div class="field">
                            <label for="vehicle_year">Year <span class="optional">(optional)</span></label>
                            <input id="vehicle_year" name="vehicle_year" type="number" inputmode="numeric" min="1960" max="<?= e((int) now()->format('Y') + 1) ?>" value="<?= e(old('vehicle_year')) ?>"<?= invalid_attr('vehicle_year') ?>>
                            <?= field_error('vehicle_year') ?>
                        </div>
                        <div class="field">
                            <label for="plate">Number plate</label>
                            <input id="plate" name="plate" value="<?= e(old('plate')) ?>" placeholder="GR 1234-22" maxlength="15" autocomplete="off" class="uppercase" required<?= invalid_attr('plate') ?>>
                            <?= field_error('plate') ?>
                        </div>
                        <div class="field">
                            <label for="mileage">Mileage (km) <span class="optional">(optional)</span></label>
                            <input id="mileage" name="mileage" type="number" inputmode="numeric" min="0" max="2000000" value="<?= e(old('mileage')) ?>"<?= invalid_attr('mileage') ?>>
                            <?= field_error('mileage') ?>
                        </div>
                    </div>
                </div>
            </fieldset>

            <fieldset>
                <legend><span class="legend-num">4</span> Your details</legend>
                <div class="field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" value="<?= e(old('name', $user['name'] ?? '')) ?>" autocomplete="name" maxlength="120" required<?= invalid_attr('name') ?>>
                    <?= field_error('name') ?>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="<?= e(old('email', $user['email'] ?? '')) ?>" autocomplete="email" maxlength="190" required<?= invalid_attr('email') ?>>
                        <?= field_error('email') ?>
                    </div>
                    <div class="field">
                        <label for="phone">Phone / WhatsApp</label>
                        <input id="phone" name="phone" type="tel" value="<?= e(old('phone', $user['phone'] ?? '')) ?>" autocomplete="tel" placeholder="024 000 0000" maxlength="20" required<?= invalid_attr('phone') ?>>
                        <?= field_error('phone') ?>
                    </div>
                </div>
            </fieldset>

            <div class="collection-notice">
                <p><strong>How we use your details:</strong> <?= e($site['legal']['entity']) ?> uses them only to carry out this booking, contact you about your car and keep a record of the work.
                    Fields not marked “optional” are needed to take the booking. Your details are seen by our staff and the providers that host our website and send our emails; we never sell them.
                    You can see, correct or delete your data at any time. Read our <a href="/privacy">privacy notice</a> and <a href="/terms">booking terms</a>.</p>
                <label class="checkbox checkbox--consent">
                    <input type="checkbox" name="accept_terms" value="1" required <?= old('accept_terms') === '1' ? 'checked' : '' ?><?= invalid_attr('accept_terms') ?>>
                    <span>I have read the privacy notice and agree to the booking terms, including my responsibilities: my details are correct and the problem I described matches the service I chose. I am 18 or older, or I have my parent’s or guardian’s permission.</span>
                </label>
                <?= field_error('accept_terms') ?>
            </div>

            <button class="btn btn--primary btn--lg btn--block" type="submit">Confirm booking <?= icon('arrow-right') ?></button>
            <p class="hint center">No payment is taken online.</p>
        </form>

        <aside class="booking-aside">
            <div class="card">
                <h2 class="h4">What happens next</h2>
                <ol class="mini-steps">
                    <li>You get an email with your booking reference.</li>
                    <li>We confirm your slot (usually within 2 working hours).</li>
                    <li>Drop your car off; we inspect it and send a written quote.</li>
                    <li>We email you as soon as it’s ready.</li>
                </ol>
            </div>
            <?php if (!$user): ?>
                <div class="card card--accent">
                    <h2 class="h4">Have an account?</h2>
                    <p>Sign in to use your saved cars and track this booking in your garage.</p>
                    <a class="btn btn--ghost btn--block" href="/login"><?= icon('log-in') ?> Sign in</a>
                </div>
            <?php endif; ?>
            <div class="card">
                <h2 class="h4">Prefer to talk?</h2>
                <p><a href="tel:<?= e($site['business']['phone_href']) ?>"><?= icon('phone') ?> <?= e($site['business']['phone']) ?></a></p>
                <p><a href="https://wa.me/<?= e($site['business']['whatsapp']) ?>" rel="noopener" target="_blank"><?= icon('message') ?> WhatsApp us</a></p>
            </div>
        </aside>
    </div>
</section>
