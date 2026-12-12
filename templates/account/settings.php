<?php
/** @var array $user @var int $minPassword */
$title = 'Account settings';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container narrow">
        <p class="eyebrow">Account</p>
        <h1>Settings</h1>

        <form class="card form" method="post" action="/account/settings/profile" novalidate>
            <?= csrf_field() ?>
            <h2 class="h4">Profile</h2>
            <div class="field">
                <label for="name">Full name</label>
                <input id="name" name="name" value="<?= e(old('name', $user['name'])) ?>" autocomplete="name" maxlength="120" required<?= invalid_attr('name') ?>>
                <?= field_error('name') ?>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" value="<?= e($user['email']) ?>" disabled aria-describedby="email-hint">
                <p class="hint" id="email-hint">To change your email, contact the workshop.</p>
            </div>
            <div class="field">
                <label for="phone">Phone / WhatsApp</label>
                <input id="phone" name="phone" type="tel" value="<?= e(old('phone', $user['phone'] ?? '')) ?>" autocomplete="tel" maxlength="20"<?= invalid_attr('phone') ?>>
                <?= field_error('phone') ?>
            </div>
            <button class="btn btn--primary" type="submit">Save profile</button>
        </form>

        <form class="card form" id="password" method="post" action="/account/settings/password" novalidate>
            <?= csrf_field() ?>
            <h2 class="h4">Change password</h2>
            <div class="field">
                <label for="current_password">Current password</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required<?= invalid_attr('current_password') ?>>
                <?= field_error('current_password') ?>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="new_password">New password</label>
                    <input id="new_password" name="password" type="password" autocomplete="new-password" minlength="<?= e($minPassword) ?>" required<?= invalid_attr('password') ?>>
                    <?= field_error('password') ?>
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required<?= invalid_attr('password_confirmation') ?>>
                    <?= field_error('password_confirmation') ?>
                </div>
            </div>
            <p class="hint">At least <?= e($minPassword) ?> characters.</p>
            <button class="btn btn--primary" type="submit">Change password</button>
        </form>

        <div class="card" id="your-data">
            <h2 class="h4 icon-title"><?= icon('shield') ?> Your data</h2>
            <p>Download a copy of everything we hold about you: your profile, cars, bookings, messages and newsletter sign-up, with what we use it for and who receives it.</p>
            <a class="btn btn--ghost" href="/account/data/export"><?= icon('download') ?> Download my data (JSON)</a>
            <p class="hint">To correct your email address or anything else you can’t edit here, use the <a href="/privacy#request">privacy request form</a>.
                <a href="/privacy">Read our privacy notice</a>.</p>
        </div>

        <?php if ($user['role'] === 'customer'): ?>
            <form class="card form form--danger" id="delete" method="post" action="/account/delete" novalidate
                  data-confirm="Delete your account and personal data? This can't be undone.">
                <?= csrf_field() ?>
                <h2 class="h4 icon-title"><?= icon('trash') ?> Delete my account</h2>
                <p>This permanently deletes your account, your saved cars, your messages and your newsletter sign-up, and cancels upcoming bookings.
                    Records of completed jobs are kept for tax purposes, but your name, contact details and number plate are removed from them.</p>
                <div class="field">
                    <label for="delete_password">Enter your password to confirm</label>
                    <input id="delete_password" name="password" type="password" autocomplete="current-password" required<?= invalid_attr('delete_password') ?>>
                    <?= field_error('delete_password') ?>
                </div>
                <button class="btn btn--ghost-danger" type="submit">Delete my account and data</button>
            </form>
        <?php endif; ?>
    </div>
</section>
