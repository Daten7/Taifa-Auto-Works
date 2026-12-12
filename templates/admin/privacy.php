<?php
/**
 * @var list<array> $requests @var array{open: int, overdue: int, due_soon: int} $counts @var array<string, string> $types
 * @var list<array{ok: bool, label: string, law: string, fix: string}> $checks @var array|null $lastRun
 * @var string $email @var array|null $lookup @var DateTimeImmutable|null $eraseFrom @var int $eraseYears
 */
$title = 'Privacy';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
$today = now()->format('Y-m-d');
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Admin · Data protection</p><h1>Privacy</h1></div>
            <a class="btn btn--ghost" href="/admin/audit"><?= icon('file-text') ?> Audit log</a>
        </div>

        <div class="kpis">
            <div class="kpi<?= $counts['open'] ? ' kpi--warn' : '' ?>"><span>Open requests</span><strong><?= e($counts['open']) ?></strong></div>
            <div class="kpi<?= $counts['due_soon'] ? ' kpi--warn' : '' ?>"><span>Due within 7 days</span><strong><?= e($counts['due_soon']) ?></strong></div>
            <div class="kpi<?= $counts['overdue'] ? ' kpi--warn' : '' ?>"><span>Overdue</span><strong><?= e($counts['overdue']) ?></strong></div>
        </div>

        <div class="admin-grid">
            <div>
                <h2 class="h3">Requests from people about their data</h2>
                <p class="lead-sm">Reply within 40 days (21 days for objections). Check the person’s identity before you send data or delete anything.</p>
                <?php if ($requests === []): ?>
                    <div class="empty"><?= icon('shield') ?><p>No privacy requests yet.</p></div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th scope="col">Received</th><th scope="col">From</th><th scope="col">Request</th><th scope="col">Reply by</th><th scope="col">Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($requests as $r): ?>
                                <?php $overdue = $r['status'] === 'open' && $r['due_at'] < $today; ?>
                                <tr id="request-<?= e($r['id']) ?>">
                                    <td class="nowrap"><?= e(fmt_date($r['received_at'], 'j M Y')) ?></td>
                                    <td><?= e($r['name']) ?><br><a href="/admin/privacy?email=<?= e(rawurlencode((string) $r['email'])) ?>"><?= e($r['email']) ?></a></td>
                                    <td><strong><?= e($types[$r['type']] ?? $r['type']) ?></strong><?php if ($r['details']): ?><br><span class="muted"><?= e($r['details']) ?></span><?php endif; ?></td>
                                    <td class="nowrap"><?= $overdue ? '<span class="badge badge--overdue">' . e(fmt_date($r['due_at'], 'j M')) . ' (overdue)</span>' : e(fmt_date($r['due_at'], 'j M Y')) ?></td>
                                    <td>
                                        <?php if ($r['status'] === 'open'): ?>
                                            <form class="form stack-sm" method="post" action="/admin/privacy/requests/<?= e($r['id']) ?>" novalidate>
                                                <?= csrf_field() ?>
                                                <label class="visually-hidden" for="outcome-<?= e($r['id']) ?>">What was done</label>
                                                <textarea id="outcome-<?= e($r['id']) ?>" name="outcome" rows="2" maxlength="2000" placeholder="What was done / reply sent" required></textarea>
                                                <div class="search-inline">
                                                    <select name="status" aria-label="Outcome"><option value="completed">Completed</option><option value="refused">Refused (with reason)</option></select>
                                                    <button class="btn btn--sm btn--primary" type="submit">Close</button>
                                                </div>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge badge--<?= e($r['status']) ?>"><?= e(ucfirst((string) $r['status'])) ?></span>
                                            <span class="muted"><?= e(fmt_date($r['completed_at'], 'j M Y')) ?></span>
                                            <?php if ($r['outcome']): ?><br><span class="muted"><?= e($r['outcome']) ?></span><?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <h2 class="h3 section-head--spaced" id="compliance">Compliance checklist</h2>
                <ul class="check-list card">
                    <?php foreach ($checks as $c): ?>
                        <li class="<?= $c['ok'] ? 'is-ok' : 'is-todo' ?>">
                            <?= icon($c['ok'] ? 'check-circle' : 'alert') ?>
                            <span><strong><?= e($c['label']) ?></strong> <span class="muted">· <?= e($c['law']) ?></span></span>
                            <?php if (!$c['ok']): ?><small><?= e($c['fix']) ?></small><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="hint">Reminders only, not legal advice. See docs/COMPLIANCE.md for the full list, including tasks outside the website.</p>
            </div>

            <aside>
                <form class="card form" method="get" action="/admin/privacy" role="search">
                    <h2 class="h4">Find a person’s data</h2>
                    <div class="field">
                        <label for="lookup-email">Email address</label>
                        <input id="lookup-email" name="email" type="email" value="<?= e($email) ?>" required>
                    </div>
                    <button class="btn btn--primary btn--block" type="submit">Look up</button>
                </form>

                <?php if ($lookup !== null): ?>
                    <div class="card">
                        <h2 class="h4">Held about <?= e($email) ?></h2>
                        <ul>
                            <li>Account: <?= $lookup['user'] ? e(ucfirst((string) $lookup['user']['role'])) . ' (since ' . e(fmt_date($lookup['user']['created_at'], 'j M Y')) . ')' : 'none' ?></li>
                            <li>Saved cars: <?= e($lookup['vehicles']) ?></li>
                            <li>Bookings: <?= e($lookup['bookings']) ?></li>
                            <li>Messages: <?= e($lookup['messages']) ?></li>
                            <li>Newsletter: <?= $lookup['subscriber'] ? ($lookup['subscriber']['confirmed_at'] ? 'subscribed' : 'not confirmed') : 'no' ?></li>
                        </ul>
                        <form method="post" action="/admin/privacy/export">
                            <?= csrf_field() ?>
                            <input type="hidden" name="email" value="<?= e($email) ?>">
                            <button class="btn btn--ghost btn--block" type="submit"><?= icon('download') ?> Download a copy (JSON)</button>
                        </form>
                        <?php if ($eraseFrom !== null && $eraseFrom > now()): ?>
                            <p class="hint">This customer is still active, so you can’t erase their account. It can be erased from <strong><?= e($eraseFrom->format('j M Y')) ?></strong>, after <?= e($eraseYears) ?> years without a sign-in or booking.
                                If they ask for deletion, they can do it themselves at any time in Account settings → Delete my account.</p>
                        <?php elseif (!$lookup['user'] || $lookup['user']['role'] === 'customer'): ?>
                            <form class="form" method="post" action="/admin/privacy/erase" data-confirm="Erase this person’s data? This can’t be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="email" value="<?= e($email) ?>">
                                <label class="checkbox checkbox--consent">
                                    <input type="checkbox" name="confirm" value="1" required>
                                    <span>I have checked the person’s identity and want to erase their data.</span>
                                </label>
                                <button class="btn btn--ghost-danger btn--block" type="submit"><?= icon('trash') ?> Erase</button>
                            </form>
                            <p class="hint">Deletes the account, cars, messages and newsletter sign-up, cancels upcoming bookings, and removes name, contact details and plate from booking records.</p>
                        <?php else: ?>
                            <p class="hint">This is a staff account: deactivate it on the Staff page instead. Employment records must be kept.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form class="card form" id="log-request" method="post" action="/admin/privacy/requests" novalidate>
                    <?= csrf_field() ?>
                    <h2 class="h4">Log a request</h2>
                    <p class="hint">For requests made by phone, email or at the workshop.</p>
                    <div class="field"><label for="pr-name">Name</label><input id="pr-name" name="name" value="<?= e(old('name')) ?>" maxlength="120" required<?= invalid_attr('name') ?>><?= field_error('name') ?></div>
                    <div class="field"><label for="pr-email">Email</label><input id="pr-email" name="email" type="email" value="<?= e(old('email')) ?>" maxlength="190" required<?= invalid_attr('email') ?>><?= field_error('email') ?></div>
                    <div class="field">
                        <label for="pr-type">Request</label>
                        <select id="pr-type" name="type"><?php foreach ($types as $v => $l): ?><option value="<?= e($v) ?>" <?= old('type') === $v ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
                    </div>
                    <div class="field"><label for="pr-details">Details <span class="optional">(optional)</span></label><textarea id="pr-details" name="details" rows="3" maxlength="2000"><?= e(old('details')) ?></textarea></div>
                    <button class="btn btn--primary btn--block" type="submit">Log request</button>
                </form>

                <div class="card" id="retention">
                    <h2 class="h4">Data retention clean-up</h2>
                    <p><?= $lastRun ? 'Last run ' . e(fmt_datetime($lastRun['ran_at'])) . '.' : 'Not run yet.' ?> It runs automatically once a day and deletes or de-identifies data whose retention period is over (see the privacy notice).</p>
                    <form method="post" action="/admin/privacy/retention">
                        <?= csrf_field() ?>
                        <button class="btn btn--ghost btn--block" type="submit">Run clean-up now</button>
                    </form>
                </div>
            </aside>
        </div>
    </div>
</section>
