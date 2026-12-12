<?php
/**
 * Privacy notice, written to give people the information the Data Protection Act, 2012
 * (Act 843) requires (s.23, s.27(2), s.35) and built from config so it stays accurate for each
 * deployment. Have it reviewed by a lawyer before launch (see docs/COMPLIANCE.md).
 *
 * @var array<string, string|bool> $deployment config → privacy (hosting/email providers)
 * @var array<string, string> $requestTypes
 */
$title = 'Privacy notice';
$description = 'How Taifa Auto Works collects, uses, protects and deletes your personal data, and how to use your rights under Ghana’s Data Protection Act, 2012 (Act 843).';
$heading = 'Privacy notice';
$eyebrow = 'Your data';
$intro = 'What we collect, why, who sees it, how long we keep it, and how to see, correct or delete it.';
require __DIR__ . '/../partials/page-head.php';

$biz = $site['business'];
$legal = $site['legal'];
$ret = $site['retention'];
$addr = $biz['address'];
$hosting = trim($deployment['hosting_provider'] . ($deployment['hosting_country'] !== '' ? ' (' . $deployment['hosting_country'] . ')' : ''));
$emailProvider = trim($deployment['email_provider'] . ($deployment['email_country'] !== '' ? ' (' . $deployment['email_country'] . ')' : ''));
$abroad = array_filter([$deployment['hosting_country'], $deployment['email_country']], static fn ($c) => $c !== '' && stripos((string) $c, 'ghana') === false);
$period = static fn (int $n, string $unit): string => $n <= 0 ? 'until you ask us to delete it' : $n . ' ' . $unit . ($n === 1 ? '' : 's');
?>
<section class="section">
    <div class="container narrow prose">
        <p class="hint">Last updated <?= e(fmt_date($legal['privacy_notice_updated'], 'j F Y')) ?></p>

        <div class="callout callout--plain">
            <?= icon('shield') ?>
            <p><strong>In short:</strong> we collect only what we need to look after your car, we use it only for that, we never sell it,
                and you can see, correct or delete it at any time. Your account’s <a href="/account/settings#your-data">Settings page</a>
                lets you download or delete your data yourself.</p>
        </div>

        <h2 id="who">Who is responsible for your data</h2>
        <p><strong><?= e($legal['entity']) ?></strong> (<?= e($legal['legal_status']) ?>)<?= trading_as($site) === '' ? '' : e(trading_as($site)) . ',' ?> is the
            <em>data controller</em> for the personal data described here.</p>
        <ul>
            <li>Address: <?= e($addr['street']) ?>, <?= e($addr['city']) ?>, <?= e($addr['region']) ?>, <?= e($addr['country']) ?></li>
            <li>Privacy contact: <a href="mailto:<?= e($legal['privacy_email']) ?>"><?= e($legal['privacy_email']) ?></a> · Phone <?= e($biz['phone']) ?></li>
            <?php if ($legal['registration_number'] !== ''): ?><li>Business registration number: <?= e($legal['registration_number']) ?></li><?php endif; ?>
            <?php if ($legal['dpc_registration'] !== ''): ?><li>Registered with the Data Protection Commission of Ghana, registration number <?= e($legal['dpc_registration']) ?></li><?php endif; ?>
            <?php if ($legal['data_protection_supervisor'] !== ''): ?><li>Data Protection Supervisor: <?= e($legal['data_protection_supervisor']) ?></li><?php endif; ?>
        </ul>

        <h2 id="what">What we collect, why, and whether you have to give it</h2>
        <p>We collect personal data directly from you, through this website, by phone, WhatsApp or at the workshop. If you book by phone,
            our staff enter the same details for you.</p>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">Data</th><th scope="col">Why we use it</th><th scope="col">Legal basis</th><th scope="col">Required?</th></tr></thead>
                <tbody>
                    <tr>
                        <td><strong>Bookings:</strong> name, email, phone, car make, model and number plate; optionally year, mileage and notes about the fault; the reason for any cancellation or delay, and any question you ask us about a delay</td>
                        <td>To schedule and carry out the work, contact you about your car, and keep a record of the job and its warranty</td>
                        <td>Needed for the contract with you; business records the law requires us to keep</td>
                        <td>Name, email, phone, make, model and plate are needed to book online. Without them we can’t take the booking, but you can call us instead.</td>
                    </tr>
                    <tr>
                        <td><strong>Customer account:</strong> name, email, password (stored only as a secure hash), optional phone; saved cars and their service history</td>
                        <td>To sign you in, speed up booking and show what maintenance is due</td>
                        <td>The contract for your account</td>
                        <td>Optional: you can book without an account</td>
                    </tr>
                    <tr>
                        <td><strong>Messages and privacy requests:</strong> name, email, optional phone and what you write</td>
                        <td>To answer you</td>
                        <td>Your request; our legal duty to answer privacy requests</td>
                        <td>Name and email are needed so we can reply</td>
                    </tr>
                    <tr id="newsletter">
                        <td><strong>Newsletter:</strong> email address, when and where you signed up and confirmed</td>
                        <td>To send car-care tips and offers</td>
                        <td>Your consent, given by confirming the link we email you</td>
                        <td>Optional. Unsubscribe at any time with the link in every email.</td>
                    </tr>
                    <tr>
                        <td><strong>Security records:</strong> a session cookie, a shortened IP address in security logs, sign-in attempts</td>
                        <td>To keep you signed in, block abuse and investigate security incidents</td>
                        <td>Our legitimate interest in keeping the site and your data secure</td>
                        <td>Needed for the website to work safely</td>
                    </tr>
                    <tr>
                        <td><strong>Our staff:</strong> name, contact details, clock-in and clock-out times</td>
                        <td>To run the workshop and pay staff</td>
                        <td>Employment contract and legal obligations</td>
                        <td>Needed for employment</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p>We don’t ask for sensitive information (health, religion, ethnicity and similar). Please don’t include it in notes or messages.</p>

        <h2 id="recipients">Who sees your data</h2>
        <ul>
            <li><strong>Our staff</strong>, only as far as their job needs: service advisors and technicians see bookings; only managers see the full customer list and exports.</li>
            <li><strong>Our website host</strong><?= $hosting !== '' ? ': ' . e($hosting) : '' ?>, which stores the website and its database for us.</li>
            <li><strong>Our email provider</strong><?= $emailProvider !== '' ? ': ' . e($emailProvider) : '' ?>, which delivers our booking and service emails.</li>
            <li><strong>Authorities</strong>, such as the Ghana Revenue Authority, the police or a court, only when the law requires it.</li>
        </ul>
        <p>Providers that handle data for us do so under a written contract that requires them to keep it confidential and secure, and to use it only on our instructions.
            <strong>We never sell personal data</strong> or share it with advertisers.</p>

        <h2 id="where">Where your data is stored</h2>
        <?php if ($abroad !== []): ?>
            <p>Our website and email providers store data in <?= e(implode(' and ', array_unique($abroad))) ?>, outside Ghana. Ghana’s Data Protection Act still applies to it, and our contracts
                require those providers to protect it to the same standard. We keep a backup copy of business records in Ghana.</p>
        <?php elseif ($deployment['hosting_country'] !== ''): ?>
            <p>Our website and its database are hosted in <?= e($deployment['hosting_country']) ?>.</p>
        <?php else: ?>
            <p>Our website and its database are hosted by our hosting provider. If any of it is stored outside Ghana, Ghana’s Data Protection Act still applies to it and our contracts
                require the provider to protect it to the same standard.</p>
        <?php endif; ?>

        <h2 id="retention">How long we keep it</h2>
        <p>We keep data only as long as we need it, then delete it, or remove everything that identifies you. This happens automatically every day.</p>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">Data</th><th scope="col">Kept for</th></tr></thead>
                <tbody>
                    <tr><td>Completed jobs (booking records)</td><td><?= e($period($ret['completed_bookings_years'], 'year')) ?> after the job, as Ghana’s tax law requires business records to be kept; then your name, contact details and plate are removed</td></tr>
                    <tr><td>Cancelled bookings and no-shows</td><td><?= e($period($ret['other_bookings_months'], 'month')) ?> after the booking date</td></tr>
                    <tr><td>Customer accounts and saved cars</td><td>Until you delete the account, or <?= e($period($ret['inactive_accounts_years'], 'year')) ?> after your last sign-in and booking</td></tr>
                    <tr><td>Contact messages</td><td><?= e($period($ret['messages_months'], 'month')) ?></td></tr>
                    <tr><td>Newsletter sign-ups</td><td>Until you unsubscribe; unconfirmed sign-ups <?= e($period($ret['unconfirmed_subscribers_days'], 'day')) ?></td></tr>
                    <tr><td>Privacy requests and our replies</td><td><?= e($period($ret['privacy_requests_years'], 'year')) ?> after we close them</td></tr>
                    <tr><td>Security logs and audit records</td><td>Logs <?= e($period($ret['log_days'], 'day')) ?>; audit records <?= e($period($ret['audit_log_months'], 'month')) ?></td></tr>
                    <tr><td>Staff time records</td><td><?= e($period($ret['time_entries_years'], 'year')) ?></td></tr>
                </tbody>
            </table>
        </div>

        <h2 id="security">How we protect it</h2>
        <ul>
            <li>The whole site uses an encrypted connection (HTTPS).</li>
            <li>Passwords are stored only as Argon2id hashes; we can’t read them.</li>
            <li>Staff accounts are limited to what each role needs, and access to personal data, exports and deletions are recorded in an audit log.</li>
            <li>Sign-in attempts and forms are rate-limited, and the site sends strict security headers.</li>
            <li>Deleted records are overwritten so they can’t be recovered, and backups are kept securely.</li>
        </ul>
        <p>If personal data is ever accessed by someone who shouldn’t have it, we will tell the people affected and the Data Protection Commission as soon as
            reasonably practicable, and report the incident to the Cyber Security Authority (CERT-GH).</p>
        <p>Found a security problem on this website? Please tell us at <a href="mailto:<?= e($legal['security_email']) ?>"><?= e($legal['security_email']) ?></a>
            (see also <a href="/.well-known/security.txt">security.txt</a>).</p>

        <h2 id="cookies">Cookies and third-party content</h2>
        <p>We use one cookie, a <strong>strictly necessary session cookie</strong> that keeps you signed in and protects our forms from abuse. It is deleted when you close your browser.
            We don’t use advertising, analytics or tracking cookies, and our fonts and images are served from our own site.</p>
        <p>The map on our contact page comes from OpenStreetMap. It loads only if you click <em>Show map</em>, and OpenStreetMap then receives your IP address.</p>

        <h2 id="children">Children</h2>
        <p>Our services are for adults. If you are under 18, please ask a parent or guardian to book for you or to give you permission first.</p>

        <h2 id="decisions">Automated decisions</h2>
        <p>We don’t make decisions about you by automated means alone. The website works out which booking times are free, but people at the workshop confirm every booking.</p>

        <h2 id="rights">Your rights</h2>
        <p>Under Ghana’s Data Protection Act, 2012 (Act 843) you can:</p>
        <ul>
            <li><strong>See your data:</strong> ask whether we hold data about you, and get a copy with what we use it for and who receives it. We reply within 40 days and don’t charge for this.</li>
            <li><strong>Correct or delete it:</strong> if it is wrong, out of date, incomplete or no longer needed.</li>
            <li><strong>Object:</strong> ask us to stop using your data, or to stop using it in a certain way. We reply in writing within 21 days.</li>
            <li><strong>Stop marketing:</strong> unsubscribe from our newsletter at any time.</li>
            <li><strong>Complain</strong> to the Data Protection Commission of Ghana (<a href="https://dataprotection.org.gh" rel="noopener" target="_blank">dataprotection.org.gh</a>) if you are unhappy with how we handle your data. Please talk to us first so we can try to fix it.</li>
        </ul>
        <p>With an account, go to <a href="/account/settings#your-data">Settings → Your data</a> to download or delete your data straight away. Otherwise, use the form below or
            email <a href="mailto:<?= e($legal['privacy_email']) ?>"><?= e($legal['privacy_email']) ?></a>. To protect your data, we may ask you to confirm your identity before acting on a request.</p>

        <h2 id="request">Make a request</h2>
    </div>
    <div class="container narrow">
        <form class="card form" method="post" action="/privacy/request" novalidate>
            <?= csrf_field() ?><?= honeypot() ?>
            <div class="field-row">
                <div class="field">
                    <label for="pr-name">Your name</label>
                    <input id="pr-name" name="name" value="<?= e(old('name', current_user()['name'] ?? '')) ?>" autocomplete="name" maxlength="120" required<?= invalid_attr('name') ?>>
                    <?= field_error('name') ?>
                </div>
                <div class="field">
                    <label for="pr-email">Email you used with us</label>
                    <input id="pr-email" name="email" type="email" value="<?= e(old('email', current_user()['email'] ?? '')) ?>" autocomplete="email" maxlength="190" required<?= invalid_attr('email') ?>>
                    <?= field_error('email') ?>
                </div>
            </div>
            <div class="field">
                <label for="pr-type">What would you like us to do?</label>
                <select id="pr-type" name="type" required<?= invalid_attr('type') ?>>
                    <?php foreach ($requestTypes as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= old('type') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('type') ?>
            </div>
            <div class="field">
                <label for="pr-details">Details <span class="optional">(optional)</span></label>
                <textarea id="pr-details" name="details" rows="4" maxlength="2000" placeholder="e.g. which booking, what should be corrected"<?= invalid_attr('details') ?>><?= e(old('details')) ?></textarea>
                <?= field_error('details') ?>
            </div>
            <p class="hint">We use these details only to handle your request, and keep them for <?= e($period($ret['privacy_requests_years'], 'year')) ?> as a record that we did.</p>
            <button class="btn btn--primary" type="submit">Send request</button>
        </form>
    </div>
    <div class="container narrow prose">
        <h2 id="changes">Changes to this notice</h2>
        <p>If we change how we use personal data, we will update this page and its date. For important changes we will also tell account holders by email.</p>
    </div>
</section>
